<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BusResource\Pages;
use App\Filament\Resources\BusResource\RelationManagers;
use App\Models\Bus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BusResource extends Resource
{
    protected static ?string $model = Bus::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Ônibus';

    protected static ?string $modelLabel = 'Ônibus';

    protected static ?string $pluralModelLabel = 'Frotas de Ônibus';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identificação do Veículo')
                    ->description('Dados básicos de registo na frota.')
                    ->schema([
                        Forms\Components\TextInput::make('fleet_number')
                            ->label('Prefixo (Nº da Frota)')
                            ->required()
                            ->placeholder('Ex: 1001'),

                        Forms\Components\TextInput::make('plate')
                            ->label('Placa')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('ABC-1234')
                            ->maxLength(8),
                    ])->columns(2),

                Forms\Components\Section::make('Especificações e Status')
                    ->schema([
                        Forms\Components\TextInput::make('model')
                            ->label('Modelo / Carroçaria')
                            ->required()
                            ->placeholder('Ex: Marcopolo Paradiso G8'),

                        Forms\Components\TextInput::make('total_seats')
                            ->label('Capacidade de Assentos')
                            ->numeric()
                            ->required()
                            ->minValue(1),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Veículo Ativo')
                            ->default(true)
                            ->inline(false),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('fleet_number')
                    ->label('Prefixo')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('plate')
                    ->label('Placa')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('model')
                    ->searchable()
                    ->sortable()
                    ->label('Modelo'),

                Tables\Columns\TextColumn::make('total_seats')
                    ->label('Assentos'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->sortable()
                    ->boolean(),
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
            'index' => Pages\ListBuses::route('/'),
            'create' => Pages\CreateBus::route('/create'),
            'edit' => Pages\EditBus::route('/{record}/edit'),
        ];
    }
}
