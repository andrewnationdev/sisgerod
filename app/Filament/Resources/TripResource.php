<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TripResource\Pages;
use App\Filament\Resources\TripResource\RelationManagers;
use App\Models\Trip;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Forms\Get;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TripResource extends Resource
{
    protected static ?string $model = Trip::class;

    protected static ?string $modelLabel = 'Linha';
    protected static ?string $pluralModelLabel = 'Linhas';
    protected static ?string $navigationLabel = 'Linhas e Mercados';
    protected static ?string $navigationIcon = 'heroicon-o-truck';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Configuração da Viagem')
                    ->schema([
                        Forms\Components\Select::make('bus_id')
                            ->relationship('bus', 'fleet_number')
                            ->label('Ônibus')
                            ->required(),

                        Forms\Components\Select::make('seat_configuration')
                            ->label('Configuração de Assentos')
                            ->options([
                                '26' => '26 poltronas leito total',
                                '42' => '42 poltronas',
                                '44' => '44 poltronas',
                                '46' => '46 poltronas'
                            ])
                            ->required()
                            ->rules([
                                fn(Forms\Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    $busId = $get('bus_id');

                                    if (!$busId) {
                                        return;
                                    }

                                    $bus = \App\Models\Bus::find($busId);

                                    if ($bus && (int) $value > $bus->total_seats) {
                                        $fail("A configuração de assentos ({$value}) não pode ser maior que a capacidade do ônibus selecionado ({$bus->total_seats} poltronas).");
                                    }
                                },
                            ]),

                        Forms\Components\Select::make('driver_id')
                            ->relationship('driver', 'name')
                            ->label('Motorista')
                            ->required()
                            ->searchable(),
                    ])->columns(2),

                Forms\Components\Section::make('Esquema Operacional')
                    ->description('Tipo de viagem')
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label('Modalidade da Viagem e dias de operação')
                            ->options([
                                'ordinario' => 'Horário Ordinário',
                                'extra' => 'Horário Extra',
                            ])
                            ->required()
                            ->native(false),

                        Forms\Components\CheckboxList::make('days_of_week')
                            ->label('Dias de Operação')
                            ->options([
                                '1' => 'Segunda',
                                '2' => 'Terça',
                                '3' => 'Quarta',
                                '4' => 'Quinta',
                                '5' => 'Sexta',
                                '6' => 'Sábado',
                                '0' => 'Domingo',
                            ])
                            ->columns(4)
                            ->required()
                            ->gridDirection('row')
                            ->extraInputAttributes(function (Get $get) {
                                $tripId = $get('trip_id');
                                $allowedDays = '[1,2,3,4,5,6,0]';

                                if ($tripId) {
                                    $trip = \App\Models\Trip::find($tripId);
                                    if ($trip && !empty($trip->days_of_week)) {
                                        $days = is_array($trip->days_of_week)
                                            ? $trip->days_of_week
                                            : json_decode($trip->days_of_week, true);
                                        $allowedDays = '[' . implode(',', $days) . ']';
                                    }
                                }

                                return [
                                    'x-on:flatpickr-ready.window' => "
                                    fp = document.querySelector('[data-id=\"trip_date\"] input')?._flatpickr;
                                    if (fp) fp.set('disable', [d => !{$allowedDays}.includes(d.getDay())]);
                                ",
                                ];
                            }),
                    ])->columns(2),

                Forms\Components\Section::make('Itinerário e Preços')
                    ->description('Adicione as cidades, horários e preços por trecho.')
                    ->schema([
                        Forms\Components\Repeater::make('sections')
                            ->label('Seções')
                            ->relationship()
                            ->schema([
                                Forms\Components\TextInput::make('city_name')
                                    ->label('Cidade/Seção')
                                    ->required(),
                                Forms\Components\TimePicker::make('arrival_time')
                                    ->label('Hórário de Embarque')
                                    ->seconds(false)
                                    ->displayFormat('H:i')
                                    ->default("00:00")
                                    ->required(),
                                Forms\Components\TextInput::make('price')
                                    ->label('Preço (R$)')
                                    ->numeric()
                                    ->default("0.01")
                                    ->inputMode('decimal')
                                    ->step(0.01)
                                    ->prefix('R$')
                                    ->required(),
                            ])
                            ->columns(3)
                            ->createItemButtonLabel('Adicionar Seção')
                            ->grid(1),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bus.fleet_number')
                    ->label('Prefixo')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('itinerary')
                    ->label('Itinerário')
                    ->searchable()
                    ->getStateUsing(function ($record) {
                        $first = $record->sections->first()?->city_name;
                        $last = $record->sections->last()?->city_name;

                        return $first === $last ? $first : "{$first} X {$last}";
                    }),

                Tables\Columns\TextColumn::make('departure')
                    ->label('Partida')
                    ->searchable()
                    ->getStateUsing(function ($record) {
                        return $record->sections->first()?->arrival_time;
                    })
                    ->time('H:i'),

                Tables\Columns\TextColumn::make('category')
                    ->label('Modalidade')
                    ->badge()
                    ->searchable()
                    ->color(fn(string $state): string => match ($state) {
                        'ordinario' => 'gray',
                        'extra' => 'warning',
                    })
                    ->formatStateUsing(fn(string $state) => ucfirst($state)),

                Tables\Columns\TextColumn::make('days_of_week')
                    ->label('Dias')
                    ->badge()
                    ->separator(',')
                    ->formatStateUsing(fn(string $state) => match ($state) {
                        '1' => 'Seg',
                        '2' => 'Ter',
                        '3' => 'Qua',
                        '4' => 'Qui',
                        '5' => 'Sex',
                        '6' => 'Sáb',
                        '0' => 'Dom',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('driver.name')
                    ->searchable()
                    ->label('Motorista'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrips::route('/'),
            'create' => Pages\CreateTrip::route('/create'),
            'edit' => Pages\EditTrip::route('/{record}/edit'),
        ];
    }
}
