@php
    use App\Models\Trip;
    use App\Models\TripSection;
    use App\Models\Bus;
    use Carbon\Carbon;

    function calculateBaseTariff(?float $totalAmount, float $boardFee, float $toll): string
    {
        if (empty($totalAmount)) {
            return 'R$ 55,00';
        }

        $result = $totalAmount - ($boardFee + $toll);

        return 'R$ ' . number_format($result, 2, ',', '.');
    }

    $tariff = $state['amount_paid'];

    $passengerName = $state['passenger_name'] ?? 'ANDREW NATION';
    $passengerCpf = $state['passenger_cpf'] ?? '110.966.059-61';
    $seatNumber = $state['seat_number'] ?? '12';
    $amountPaid = !empty($tariff) ? 'R$ ' . number_format($tariff, 2, ',', '.') : 'R$ 55,00';
    $boardingFee = 7.58;
    $tollPrice = 13.98;
    $baseTariff = calculateBaseTariff($tariff, $boardingFee, $tollPrice);
    $tripDate = !empty($state['trip_date']) ? Carbon::parse($state['trip_date'])->format('d/m/Y') : '29/05/2026';
    $bpeNumber = random_int(111111111, 999999999);

    $line = 'SÃO PAULO, SP - TIETÊ X FEIRA DE SANTANA - BA';
    $origin = 'GUARULHOS - SP';
    $destination = 'FEIRA DE SANTANA - BA';
    $time = '19:50';
    $tripType = 'ORDINÁRIO';
    $serviceNumber = !empty($state['trip_id']) ? str_pad($state['trip_id'], 6, '0', STR_PAD_LEFT) : '091026';
    $serviceType = '';

    function getTypeOfService($bus_id)
    {
        $bus = Bus::find($bus_id);

        if ($bus) {
            $totalSeats = $bus->total_seats;

            return match (true) {
                $totalSeats <= 30 => 'LEITO-CAMA',
                $totalSeats <= 42 => 'SEMI-LEITO',
                $totalSeats <= 44 => 'EXECUTIVO',
                default => 'CONVENCIONAL',
            };

        } else
            return "CONVENCIONAL";
    }

    if (!empty($state['trip_id'])) {
        $trip = Trip::find($state['trip_id']);

        if ($trip) {
            $tripType = $trip->type ?? $trip->category ?? 'HORÁRIO ORDINÁRIO';

            $bus = $trip->bus_id;

            $serviceType = getTypeOfService($bus);

            $firstSection = $trip->sections()->first();
            $lastSection = $trip->sections()->get()->last();
            if ($firstSection && $lastSection) {
                $line = strtoupper("{$firstSection->city_name} X {$lastSection->city_name}");
            }


        }
    }

    if (!empty($state['trip_section_id'])) {
        $section = TripSection::find($state['trip_section_id']);
        if ($section) {
            $time = date('H:i', strtotime($section->arrival_time));

            if (stripos($section->city_name, ' x ') !== false) {
                $parts = preg_split('/\s+x\s+/i', $section->city_name);
                $origin = strtoupper(trim($parts[0]));
                $destination = strtoupper(trim($parts[1]));
            } else {
                $destination = strtoupper($section->city_name);
            }
        }
    }

    $qrContent = json_encode([
        'empresa' => 'EXPRESSO DO SUL LTDA',
        'cnpj' => '12.345.678/0001-99',
        'linha' => $line,
        'origem' => $origin,
        'destino' => $destination,
        'data' => $tripDate,
        'hora' => $time,
        'poltrona' => $seatNumber,
        'servico' => $serviceNumber,
        'tipo_viagem' => $tripType,
        'valor' => $amountPaid,
        'passageiro' => $passengerName,
        'cpf' => $passengerCpf,
        'bpe' => $bpeNumber
    ]);
@endphp

<div style="display: flex; flex-direction: column; align-items: center; width: 100%;">

    <div id="print-area"
        style="width: 320px; background-color: #ffffff; color: #000000; padding: 15px; font-family: monospace; font-size: 11px; text-transform: uppercase; border: 1px solid #dddddd; box-sizing: border-box;">

        <div style="text-align: center; margin-bottom: 15px;">
            <h1 style="font-size: 14px; font-weight: bold; margin: 0 0 5px 0;">EXPRESSO DO SUL LTDA</h1>
            <p style="margin: 2px 0;">CNPJ: 12.345.678/0001-99</p>
            <p style="margin: 2px 0;">Ponta Grossa - PR</p>
        </div>

        <div
            style="border-top: 1px dashed #000000; border-bottom: 1px dashed #000000; padding: 8px 0; margin-bottom: 10px; line-height: 1.4;">
            <p style="margin: 3px 0;"><strong>Linha:</strong> {{ $line }}</p>
            <p style="margin: 3px 0;"><strong>Origem:</strong> {{ $origin }}</p>
            <p style="margin: 3px 0;"><strong>Destino:</strong> {{ $destination }}</p>

            <div style="display: flex; justify-content: space-between;">
                <span><strong>Data:</strong> {{ $tripDate }}</span>
                <span><strong>Hora:</strong> {{ $time }}</span>
            </div>

            <p style="margin: 3px 0;"><strong>Poltrona:</strong> {{ $seatNumber }}</p>
            <p style="margin: 3px 0;"><strong>Tipo Viagem:</strong> {{ $tripType }}</p>
            <p style="margin: 3px 0;"><strong>Serviço:</strong> {{ $serviceNumber }}</p>
            <p style="margin: 3px 0;"><strong>Tipo:</strong> {{ $serviceType }}</p>
        </div>

        <div style="margin-bottom: 15px; line-height: 1.4;">
            <div style="display: flex; justify-content: space-between;"><span>Tarifa
                    Base</span><span>{{ $baseTariff }}</span></div>
            <div style="display: flex; justify-content: space-between;">
                <span>Pedágio</span><span>{{ $tollPrice }}</span>
            </div>
            <div style="display: flex; justify-content: space-between;"><span>Taxa
                    Emb.</span><span>{{ $boardingFee }}</span></div>
            <div
                style="display: flex; justify-content: space-between; font-weight: bold; border-top: 1px solid #000000; margin-top: 5px; padding-top: 5px;">
                <span>Total R$</span><span>{{ $amountPaid }}</span>
            </div>
        </div>

        <div style="text-align: center; line-height: 1.4;">
            <p style="font-weight: bold; margin: 3px 0;">Passageiro: {{ $passengerName }}</p>
            <p style="margin: 3px 0;">CPF/RG: {{ $passengerCpf }}</p>

            <div
                style="margin: 35px auto; border: 1px solid #000000; padding: 5px; width: 100px; height: 100px; display: flex; align-items: center; justify-content: center; background-color: #ffffff;">
                <div class="print-qrcode">
                    {!! QrCode::size(120)->generate($qrContent) !!}
                </div>
            </div>

            <p style="margin: 5px 0 0 0; font-size: 10px;">Bpe nº {{ $bpeNumber }}</p>
        </div>
    </div>

    <button type="button" onclick="window.print()" class="btn-print-ticket"
        style="margin-top: 15px; padding: 8px 16px; background-color: #2563eb; color: #ffffff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: background-color 0.2s;">
        Imprimir Passagem
    </button>
</div>

<style>
    .btn-print-ticket:hover {
        background-color: #1d4ed8 !important;
    }

    @media print {
        body * {
            visibility: hidden;
        }

        #print-area,
        #print-area * {
            visibility: visible;
        }

        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 280px;
            border: none;
        }

        .btn-print-ticket {
            display: none !important;
        }
    }
</style>