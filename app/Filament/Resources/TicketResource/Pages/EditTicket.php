<?php

namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use Filament\Actions;
use App\Models\Seat;
use Illuminate\Validation\ValidationException;
use Filament\Resources\Pages\EditRecord;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    protected function getListeners(): array
    {
        return array_merge(parent::getListeners(), [
            'select-seat-event' => 'selectSeat',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    public function selectSeat(int $seatNumber)
    {
        $ticket = $this->getRecord();

        // Garante formato correto da data
        $tripDate = $ticket->trip_date instanceof \Carbon\Carbon
            ? $ticket->trip_date->format('Y-m-d')
            : \Carbon\Carbon::parse($ticket->trip_date)->format('Y-m-d');

        $isTaken = \App\Models\Seat::where('trip_id', $ticket->trip_id)
            ->whereDate('trip_date', $tripDate)
            ->where('seat_number', $seatNumber)
            ->where('passenger_cpf', '!=', $ticket->passenger_cpf)
            ->exists();

        if ($isTaken) {
            \Filament\Notifications\Notification::make()
                ->title('Poltrona indisponível')
                ->danger()
                ->body('Esta poltrona já foi reservada por outro passageiro.')
                ->send();
            return;
        }

        \App\Models\Seat::where('trip_id', $ticket->trip_id)
            ->whereDate('trip_date', $tripDate)
            ->where('passenger_cpf', $ticket->passenger_cpf)
            ->delete();

        if ($ticket->seat_number !== $seatNumber) {
            try {
                \App\Models\Seat::create([
                    'trip_id' => $ticket->trip_id,
                    'trip_section_id' => $ticket->trip_section_id,
                    'seat_number' => $seatNumber,
                    'trip_date' => $tripDate,
                    'passenger_name' => $ticket->passenger_name,
                    'passenger_cpf' => $ticket->passenger_cpf,
                    'amount_paid' => $ticket->amount_paid,
                ]);
            } catch (\Exception $e) {
                \Filament\Notifications\Notification::make()
                    ->title('Erro ao salvar assento')
                    ->danger()
                    ->body($e->getMessage()) // mostra o erro real
                    ->send();
                return;
            }

            $ticket->update(['seat_number' => $seatNumber]);
        } else {
            \App\Models\Seat::where('trip_id', $ticket->trip_id)
                ->whereDate('trip_date', $tripDate)
                ->where('passenger_cpf', $ticket->passenger_cpf)
                ->delete();

            $ticket->update(['seat_number' => null]);

            $ticket->update(['seat_number' => null]);
        }

        $this->fillForm();
    }
}
