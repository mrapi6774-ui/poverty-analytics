<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Regency;
use App\Models\Indicator;

class HistoricalIndicator2022Seeder extends Seeder
{
    public function run(): void
    {
        $regencies  = Regency::all();
        $indicators = Indicator::all();
        $years      = [2022, 2023, 2024];

        $baselines2025 = [
            'P0'            => 4.50,
            'GK'            => 850000.00,
            'P1'            => 0.65,
            'P2'            => 0.15,
            'JML_MISKIN'    => 68.50,
            'HLS'           => 13.20,
            'RLS'           => 8.80,
            'APM'           => 88.50,
            'APK'           => 94.20,
            'AMH'           => 98.70,
            'RASIO_GURU'    => 14.50,
            'AHH'           => 71.40,
            'AKB'           => 10.50,
            'STUNT'         => 16.20,
            'NAKES_BIRTH'   => 95.10,
            'RASIO_NAKES'   => 12.40,
            'SAN_LAYAK'     => 85.30,
            'AIR_LAYAK'     => 89.10,
            'RTLH'          => 81.00,
            'JALAN_MANTAP'  => 78.40,
            'ELEKTRIFIKASI' => 99.40,
            'TPT'           => 4.80,
            'TPAK'          => 67.20,
            'LPE'           => 4.60,
            'PDRB_KAPITA'   => 52.30,
            'GINI'          => 0.27,
        ];

        foreach ($regencies as $regIndex => $reg) {
            foreach ($indicators as $ind) {
                $base2025 = $baselines2025[$ind->code] ?? 50.00;
                $regOffset = ($regIndex - 1) * ($ind->code === 'GK' ? 12000 : 0.12);

                foreach ($years as $year) {
                    $yearsBefore2025 = 2025 - $year; // 3 untuk 2022, 2 untuk 2023, 1 untuk 2024
                    $step = $ind->code === 'GK'
                        ? ($yearsBefore2025 * 32000)
                        : ($yearsBefore2025 * 0.22);

                    // Mundur ke tahun sebelum 2025 (kebalikan dari arah progresif)
                    $val = ($ind->direction === 'positive')
                        ? ($base2025 - $step + $regOffset)
                        : ($base2025 + $step + $regOffset);

                    DB::table('regional_indicator_data')->updateOrInsert(
                        [
                            'regency_id'   => $reg->id,
                            'indicator_id' => $ind->id,
                            'year'         => $year,
                        ],
                        [
                            'value'      => max(0, round($val, 2)),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        }
    }
}