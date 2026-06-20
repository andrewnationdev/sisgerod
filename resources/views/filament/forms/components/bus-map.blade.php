@php
    $totalSeats = $totalSeats ?? 42;
    $occupiedList = $occupiedList ?? [];
@endphp

<style>
    .bus-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 20px;
        border-radius: 16px;
    }

    .bus-front {
        width: 100%;
        max-width: 260px;
        height: 50px;
        margin-bottom: 20px;
        background-color: #e5e7eb;
        border-bottom: 4px solid #9ca3af;
        border-radius: 30px 30px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-around;
        color: #6b7280;
        font-size: 10px;
        font-weight: bold;
        letter-spacing: 2px;
    }

    .steering-wheel {
        width: 30px;
        height: 30px;
        background-color: #9ca3af;
        border-radius: 50%;
        border: 2px dashed #ffffff;
    }

    .bus-grid {
        display: grid;
        grid-template-columns: repeat(2, 45px) 25px repeat(2, 45px);
        gap: 12px 8px;
        padding: 15px;
        background-color: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 12px;
    }

    .seat {
        width: 45px;
        height: 45px;
        background-color: #22c55e;
        border: none;
        border-bottom: 4px solid #15803d;
        border-radius: 8px;
        color: white;
        font-size: 12px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.1s ease;
    }

    /* Estado Selecionado (Azul) */
    .seat.selected {
        background-color: #2563eb !important;
        border-bottom-color: #1d4ed8 !important;
        transform: translateY(2px);
        border-bottom-width: 0;
    }

    /* Estado Ocupado (Vermelho) - Futuro */
    .seat.occupied {
        background-color: #ef4444;
        border-bottom-color: #991b1b;
        cursor: not-allowed;
        opacity: 0.6;
    }

    .aisle {
        width: 25px;
        display: flex;
        justify-content: center;
    }

    .aisle-line {
        width: 1px;
        height: 100%;
        background-color: #f3f4f6;
    }

    .bus-legend {
        display: flex;
        gap: 15px;
        margin-top: 20px;
        font-size: 11px;
        color: #4b5563;
        font-weight: bold;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .dot {
        width: 12px;
        height: 12px;
        border-radius: 3px;
    }
</style>

<div class="bus-container" x-data="{ 
        selectedSeat: @entangle($getStatePath()),
        occupiedSeats: {{ json_encode($occupiedList) }}
     }" x-init="$nextTick(() => { 
         if (selectedSeat) {
             const seatEl = document.querySelector(`[data-seat='${selectedSeat}']`);
             if (seatEl) seatEl.classList.add('selected');
         }
     })" data-occupied=" {{ json_encode($occupiedList) }}"
    x-effect="occupiedSeats = JSON.parse($el.getAttribute('data-occupied'))">
    <div class="bus-front">
        <div class="steering-wheel"></div>
        <span>FRENTE DO ÔNIBUS</span>
    </div>

    <div class="bus-grid">
        @for ($i = 1; $i <= $totalSeats; $i++)
            @php
                $isOccupied = in_array($i, $occupiedList);
            @endphp

            <button @click="
                        if (!occupiedSeats.includes({{ $i }}) || selectedSeat == {{ $i }}) {
                            selectedSeat = (selectedSeat == {{ $i }}) ? null : {{ $i }};
                            $dispatch('select-seat-event', { seatNumber: {{ $i }} });
                        }
                    " type="button" class="seat" :class="{ 
                                            'selected': selectedSeat == {{ $i }},
                                            'occupied': occupiedSeats.includes({{ $i }}) && selectedSeat != {{ $i }} 
                                        }" :disabled="occupiedSeats.includes({{ $i }}) && selectedSeat != {{ $i }}">
                {{ str_pad($i, 2, '0', STR_PAD_LEFT) }}
            </button>

            @if ($i % 2 == 0 && $i % 4 != 0)
                <div class="aisle">
                    <div class="aisle-line"></div>
                </div>
            @endif
        @endfor
    </div>

    <div class="bus-legend">
        <div class="legend-item">
            <div class="dot" style="background-color: #22c55e;"></div> LIVRE
        </div>
        <div class="legend-item">
            <div class="dot" style="background-color: #2563eb;"></div> SELECIONADO
        </div>
        <div class="legend-item">
            <div class="dot" style="background-color: #ef4444;"></div> OCUPADO
        </div>
    </div>
</div>