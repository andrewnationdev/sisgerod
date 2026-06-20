<?php

namespace App\Filament\Widgets;

use App\Models\Bus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total de Ônibus', Bus::count())
                ->description('Veículos na frota')
                ->descriptionIcon('heroicon-m-truck')
                ->color('success'),

            Stat::make('Motoristas Ativos', Driver::where('is_active', true)->count())
                ->description('Prontos para viagem')
                ->descriptionIcon('heroicon-m-user-group'),

            Stat::make('Viagens', Trip::count())
                ->description('Itinerários programados')
                ->descriptionIcon('heroicon-o-truck')
                ->color('warning'),

            Stat::make('Bilhetes Emitidos', Ticket::whereBetween('created_at', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth()
            ])->count())
                ->description('Bilhetes emitidos no mês corrente')
                ->descriptionIcon('heroicon-o-ticket')
                ->color('info'),

            Stat::make('Faturamento', 'R$ ' . number_format(
                Ticket::whereBetween('created_at', [
                    Carbon::now()->startOfMonth(),
                    Carbon::now()->endOfMonth()
                ])->sum('amount_paid'),
                2,
                ',',
                '.'
            ))
                ->description('Faturamento bruto estimado do mês corrente')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
        ];
    }
}