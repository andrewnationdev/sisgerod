<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages;
use Closure;
use Carbon\Carbon;
use App\Models\Ticket;
use App\Models\TripSection;
use App\Models\Trip;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Form\Model;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;
    protected static ?string $modelLabel = 'Passagem';
    protected static ?string $pluralModelLabel = 'Passagens';
    protected static ?string $navigationLabel = 'Emissão de Passagens';
    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações do Passageiro e Trecho')
                    ->schema([
                        Forms\Components\Select::make('trip_id')
                            ->label('Viagem')
                            ->relationship('trip', 'id')
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $first = $record->sections()->first()?->city_name;
                                $last = $record->sections()->get()->last()?->city_name;

                                return ($first === $last) ? $first : "{$first} X {$last}";
                            })
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($set) {
                                $set('trip_section_id', null);
                                $set('amount_paid', 0);
                            }),

                        Forms\Components\Select::make('trip_section_id')
                            ->label('Trecho/Sessão')
                            ->options(
                                fn(Get $get) =>
                                TripSection::where('trip_id', $get('trip_id'))
                                    ->get()
                                    ->mapWithKeys(function ($section) {
                                        $time = date('H:i', strtotime($section->arrival_time));
                                        return [$section->id => "{$time} - {$section->city_name}"];
                                    })
                            )
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $section = TripSection::find($get('trip_section_id'));
                                if ($section) {
                                    $set('amount_paid', $section->price);
                                }
                            }),

                        Forms\Components\DatePicker::make('trip_date')
                            ->label('Data da Viagem')
                            ->minDate(today())
                            ->live()
                            ->rules([
                                fn($get) => function (string $attribute, $value, Closure $fail) use ($get) {
                                    $tripId = $get('trip_id');
                                    if (!$tripId)
                                        return;

                                    $trip = Trip::find($tripId);
                                    if (!$trip)
                                        return;

                                    $selectedDate = Carbon::parse($value);

                                    $dayOfWeekString = (string) $selectedDate->dayOfWeek;

                                    if (!in_array($dayOfWeekString, $trip->days_of_week)) {
                                        $fail("A linha não opera na data selecionada.");
                                    }
                                },
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('passenger_name')
                            ->label('Nome do Passageiro')
                            ->required(),

                        Forms\Components\TextInput::make('passenger_cpf')
                            ->label('CPF')
                            ->required()
                            ->mask('999.999.999-99')
                            ->placeholder('000.000.000-00')
                            ->maxLength(14),

                        Forms\Components\TextInput::make('amount_paid')
                            ->label('Valor Pago')
                            ->numeric()
                            ->prefix('R$')
                            ->readOnly(),
                    ])->columns(2),
                Forms\Components\Section::make('Seleção de Poltrona')->schema([
                    Forms\Components\ViewField::make('seat_number')
                        ->view('filament.forms.components.bus-map')
                        ->live()
                        ->dehydrated(true)
                        ->visible(function ($get) {
                            return !empty($get('trip_id')) && !empty($get('trip_date'));
                        })
                        ->viewData(function (Forms\Get $get) {
                            $tripId = $get('trip_id');
                            $tripDate = $get('trip_date');

                            $totalSeats = 42;
                            $occupiedList = [];

                            if ($tripId && $tripDate) {
                                $trip = Trip::find($tripId);
                                if ($trip) {
                                    $totalSeats = (int) $trip->seat_configuration;
                                }

                                $formattedDate = Carbon::parse($tripDate)->format('Y-m-d');

                                $occupiedList = Ticket::where('trip_id', $tripId)
                                    ->whereDate('trip_date', $formattedDate)
                                    ->pluck('seat_number')
                                    ->map(fn($seat) => (int) $seat)
                                    ->toArray();
                            }

                            return [
                                'totalSeats' => $totalSeats,
                                'occupiedList' => $occupiedList,
                            ];
                        }),

                    Forms\Components\Section::make("Impressão de Bilhete")->schema([
                        Forms\Components\ViewField::make('')
                            ->view('filament.forms.components.ticket-preview')
                            ->viewData(function (Forms\Get $get) {
                                return [
                                    'state' => $get(''),
                                ];
                            })
                            ->visible(function ($get) {
                                return !empty($get('trip_id')) && !empty($get('passenger_name')) && !empty($get('passenger_cpf')) && !empty($get('seat_number')) && !empty($get('trip_date'));
                            }),
                    ])
                ])

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Nº')
                    ->sortable()
                    ->badge(),

                Tables\Columns\TextColumn::make('seat_number')
                    ->label('Poltrona')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('passenger_name')
                    ->label('Passageiro')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('passenger_cpf')
                    ->label('CPF')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('tripSection.city_name')
                    ->label('Trecho')
                    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('amount_paid')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Emitido em')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('trip_date')
                    ->label('Embarque')
                    ->date('d/m/Y')
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('trip_id')
                    ->label('Viagem')
                    ->relationship('trip', 'id'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}