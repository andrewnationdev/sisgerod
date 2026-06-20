<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DriverResource\Pages;
use App\Filament\Resources\DriverResource\RelationManagers;
use App\Models\Driver;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $modelLabel = 'Motorista';
    protected static ?string $pluralModelLabel = 'Motoristas';
    protected static ?string $navigationLabel = 'Motoristas';
    protected static ?string $navigationIcon = 'heroicon-o-identification';
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informações do Motorista')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nome Completo')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('license_number')
                            ->label('Número da CNH')
                            ->maxLength(11)
                            ->required()
                            ->mask('99999999999')
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('cpf')
                            ->label('CPF')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->mask('999.999.999-99')
                            ->placeholder('000.000.000-00')
                            ->maxLength(14),

                        Forms\Components\TextInput::make('phone')
                            ->label('Telefone de Contato')
                            ->required()
                            ->mask('(99) 99999-9999')
                            ->maxLength(15)
                            ->tel(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Ativo')
                            ->default(true),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('license_number')
                    ->searchable()
                    ->label('CNH'),

                Tables\Columns\TextColumn::make('cpf')
                    ->label('CPF')
                    ->searchable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Disponibilidade')
                    ->boolean(),
            ])
            ->filters([
                // Adicione filtros aqui se quiser listar apenas ativos, por exemplo.
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
        ];
    }
}
