@extends('layouts.app')

@section('title', 'Analisis Perbandingan Antar Wilayah')
@section('page-title', '📊 Analisis Antar Wilayah (Cross-Section)')

@section('content')
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body bg-white rounded">
        <form method="GET" action="{{ route('cross-section') }}" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pilih Indikator Analisis:</label>
                <select name="indicator_id" class="form-select">
                    @foreach($sectors as $sec)
                        <optgroup label="{{ $sec->name }}">
                            @foreach($sec->indicators as $ind)
                                <option value="{{ $ind->id }}" {{ $selectedIndicator == $ind->id ? 'selected' : '' }}>
                                    {{ $ind->name }} ({{ $ind->unit }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Tahun Analisis:</label>
                <select name="year" class="form-select">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 fw-bold">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span>Posisi Relatif {{ $indicatorObj->name ?? 'Indikator' }} ({{ $selectedYear }})</span>
                <span class="badge bg-info text-dark">{{ $indicatorObj->unit ?? '' }}</span>
            </div>
            <div class="card-body">
                <div style="height: 380px;">
                    <canvas
                        id="crossSectionChart"
                        data-rows='@json($crossSectionData)'
                        data-prov="{{ (float) ($provValue ?? 0) }}"
                        data-nat="{{ (float) ($natValue ?? 0) }}"
                    ></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold py-3">🏆 Tabel Peringkat Wilayah ({{ $selectedYear }})</div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 80px;">Rank</th>
                            <th>Kabupaten / Kota</th>
                            <th class="text-end">Capaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($crossSectionData as $index => $row)
                            <tr>
                                <td class="text-center"><span class="badge bg-secondary rounded-circle">{{ $index + 1 }}</span></td>
                                <td>{{ $row->regency->name }}</td>
                                <td class="text-end fw-bold text-primary">{{ number_format($row->value, 2, ',', '.') }} {{ $indicatorObj->unit ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const canvas           = document.getElementById('crossSectionChart');
    const crossSectionData = JSON.parse(canvas.dataset.rows || '[]');
    const regencyNames     = crossSectionData.map(item => item.regency.name);
    const crossValues      = crossSectionData.map(item => Number(item.value));

    const provVal = Number(canvas.dataset.prov || 0);
    const natVal  = Number(canvas.dataset.nat || 0);

    const fmt = (n) => n.toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const maxVal       = Math.max(...crossValues, provVal, natVal, 1);
    const rightPadding = Math.max(60, Math.max(fmt(provVal).length, fmt(natVal).length) * 8 + 16);

    const benchmarkOverlay = {
        id: 'benchmarkOverlay',
        afterDatasetsDraw(chart) {
            const { ctx, chartArea: { left, right }, scales: { y } } = chart;
            const meta = chart.getDatasetMeta(0);

            ctx.save();

            ctx.font = '600 11px sans-serif';
            ctx.fillStyle = '#475569';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            meta.data.forEach((bar, i) => {
                ctx.fillText(fmt(crossValues[i]), bar.x, bar.y - 4);
            });

            const lines = [
                { val: natVal,  color: '#b91c1c' },
                { val: provVal, color: '#65a30d' },
            ];

            lines.forEach(({ val, color }) => {
                if (!Number.isFinite(val) || val <= 0) return;
                const yPos = y.getPixelForValue(val);

                ctx.beginPath();
                ctx.strokeStyle = color;
                ctx.lineWidth = 3;
                ctx.moveTo(left, yPos);
                ctx.lineTo(right, yPos);
                ctx.stroke();

                ctx.font = '700 11px sans-serif';
                ctx.fillStyle = color;
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                ctx.fillText(fmt(val), right + 8, yPos);
            });

            ctx.restore();
        }
    };

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: regencyNames,
            datasets: [
                {
                    label: 'Kab/Kota',
                    data: crossValues,
                    backgroundColor: '#94a3b8',
                    borderColor: '#475569',
                    borderWidth: 1,
                    maxBarThickness: 56
                },
                {
                    type: 'line',
                    label: `Nasional (${fmt(natVal)})`,
                    data: [],
                    borderColor: '#b91c1c',
                    backgroundColor: '#b91c1c',
                    borderWidth: 3
                },
                {
                    type: 'line',
                    label: `Prov. Kep. Bangka Belitung (${fmt(provVal)})`,
                    data: [],
                    borderColor: '#65a30d',
                    backgroundColor: '#65a30d',
                    borderWidth: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 22, right: rightPadding }
            },
            scales: {
                x: {
                    ticks: { maxRotation: 0, autoSkip: false }
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: maxVal * 1.15
                }
            },
            plugins: {
                legend: { display: true, position: 'top' },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${fmt(Number(ctx.raw))}`
                    }
                }
            }
        },
        plugins: [benchmarkOverlay]
    });
</script>
@endsection