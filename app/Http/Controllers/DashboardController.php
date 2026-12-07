<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sector;
use App\Models\Indicator;
use App\Models\Regency;
use App\Models\RegionalIndicatorData;
use App\Models\ApbdExpenditure;
use App\Models\ApbdAccountRecord;

class DashboardController extends Controller
{
    private function getAvailableYears(): array
    {
        return collect(range(2022, 2035))
            ->merge(RegionalIndicatorData::distinct()->pluck('year'))
            ->merge(ApbdExpenditure::distinct()->pluck('year'))
            ->unique()
            ->sort()
            ->values()
            ->toArray();
    }
    // 1. Halaman Trend Waktu (Time Series)
    public function timeSeries(Request $request)
{
    $selectedRegency   = $request->get('regency_id', 3); // Default: Kab. Bangka
    $selectedIndicator = $request->get('indicator_id', 1); // Default: P0

    $regencies  = Regency::where('type', 'regency')->get();
    $sectors    = Sector::with('indicators')->get();
    $years = $this->getAvailableYears();

    // 1. Data Trend Waktu Kabupaten Terpilih
    $rawKab = RegionalIndicatorData::where('regency_id', $selectedRegency)
        ->where('indicator_id', $selectedIndicator)
        ->whereBetween('year', [min($years), max($years)])
        ->pluck('value', 'year');
    $kabData = collect($years)->mapWithKeys(fn($y) => [$y => $rawKab->get($y)]);

    // 2. Data Trend Waktu Provinsi
    $provReg = Regency::where('type', 'province')->first();
    $rawProv = RegionalIndicatorData::where('regency_id', $provReg ? $provReg->id : null)
        ->where('indicator_id', $selectedIndicator)
        ->whereBetween('year', [min($years), max($years)])
        ->pluck('value', 'year');
    $provData = collect($years)->mapWithKeys(fn($y) => [$y => $rawProv->get($y)]);

    // 3. Data Trend Waktu Nasional
    $natReg = Regency::where('type', 'national')->first();
    $rawNat = RegionalIndicatorData::where('regency_id', $natReg ? $natReg->id : null)
        ->where('indicator_id', $selectedIndicator)
        ->whereBetween('year', [min($years), max($years)])
        ->pluck('value', 'year');
    $natData = collect($years)->mapWithKeys(fn($y) => [$y => $rawNat->get($y)]);
    
    // APBD Trend Waktu Kabupaten Terpilih
    // 4. Data Trend Total Anggaran APBD (Dipetakan sesuai urutan $years)
    $rawApbd = ApbdExpenditure::where('regency_id', $selectedRegency)
        ->whereBetween('year', [min($years), max($years)])
        ->selectRaw('year, SUM(total_expense) as total_budget')
        ->groupBy('year')
        ->pluck('total_budget', 'year');

    $apbdData = collect($years)->map(function ($y) use ($rawApbd) {
        return [
            'year'         => $y,
            'total_budget' => $rawApbd->has($y) ? (float) $rawApbd->get($y) : null,
        ];
    })->values();

    $indicatorObj  = Indicator::find($selectedIndicator);
    $selectedRegObj = Regency::find($selectedRegency);

    return view('pages.time-series', compact(
        'regencies', 'sectors', 'selectedRegency', 'selectedIndicator',
        'years', 'kabData', 'provData', 'natData', 'apbdData', 'indicatorObj', 'selectedRegObj'
    ));
}

    // 2. Halaman Analisis Antar Wilayah (Cross Section)
    public function crossSection(Request $request)
{
    $selectedIndicator = $request->get('indicator_id', 1);
    $selectedYear      = $request->get('year', 2026);

    $sectors    = Sector::with('indicators')->get();
    $years = $this->getAvailableYears();

    $indicatorObj = Indicator::find($selectedIndicator);
    $sortOrder    = ($indicatorObj && $indicatorObj->direction === 'positive') ? 'desc' : 'asc';

    // 1. Data 7 Kabupaten/Kota pada Tahun Terpilih (Grafik Batang 1)
    $crossSectionData = RegionalIndicatorData::with('regency')
        ->whereHas('regency', function($q) {
            $q->where('type', 'regency');
        })
        ->where('indicator_id', $selectedIndicator)
        ->where('year', $selectedYear)
        ->orderBy('value', $sortOrder)
        ->get();

    // 2. Data Angka Acuan Provinsi & Nasional pada Tahun Terpilih (Badge Info)
    $provData = RegionalIndicatorData::whereHas('regency', fn($q) => $q->where('type', 'province'))
        ->where('indicator_id', $selectedIndicator)
        ->where('year', $selectedYear)
        ->first();

    $natData = RegionalIndicatorData::whereHas('regency', fn($q) => $q->where('type', 'national'))
        ->where('indicator_id', $selectedIndicator)
        ->where('year', $selectedYear)
        ->first();

    $provValue = $provData ? (float) $provData->value : 0;
    $natValue  = $natData ? (float) $natData->value : 0;

    // 3. Data Kurva Tren Waktu Provinsi & Nasional (2025-2035) untuk Grafik 2
    $provReg = Regency::where('type', 'province')->first();
    $natReg  = Regency::where('type', 'national')->first();

    $provTrend = RegionalIndicatorData::where('regency_id', $provReg ? $provReg->id : null)
        ->where('indicator_id', $selectedIndicator)
        ->whereBetween('year', [min($years), max($years)])
        ->orderBy('year', 'asc')
        ->pluck('value', 'year');

    $natTrend = RegionalIndicatorData::where('regency_id', $natReg ? $natReg->id : null)
        ->where('indicator_id', $selectedIndicator)
        ->whereBetween('year', [min($years), max($years)])
        ->orderBy('year', 'asc')
        ->pluck('value', 'year');

    return view('pages.cross-section', compact(
        'sectors', 'years', 'selectedIndicator',
        'selectedYear', 'crossSectionData', 'indicatorObj',
        'provValue', 'natValue', 'provTrend', 'natTrend'
    ));
}

    // 3. Halaman Analisis APBD & Efektivitas
    public function apbdAnalysis(Request $request)
{
    $selectedRegency = $request->get('regency_id', 3); // Default: Kab. Bangka
    $selectedYear    = $request->get('year', 2026);

    $regencies = Regency::whereIn('type', ['regency', 'province'])->get();
    $sectors   = Sector::all();
    $years = $this->getAvailableYears();

    $selectedRegObj = Regency::find($selectedRegency);

    // 1. Data Tren Total APBD (2025–2035) untuk Wilayah Terpilih
    $apbdTrend = ApbdExpenditure::where('regency_id', $selectedRegency)
        ->selectRaw('year, SUM(total_expense) as total_budget')
        ->groupBy('year')
        ->orderBy('year', 'asc')
        ->pluck('total_budget', 'year');

    // 2. Data Komposisi Belanja per Sektor pada Tahun Terpilih
    $sectorComposition = ApbdExpenditure::with('sector')
        ->where('regency_id', $selectedRegency)
        ->where('year', $selectedYear)
        ->get();

    // 3. Perhitungan Analisis Efektivitas Sektor (Delta Indikator vs Delta Anggaran)
    // Ambil data P0 (Kemiskinan) tahun ini & tahun sebelumnya
    $p0Current = RegionalIndicatorData::where('regency_id', $selectedRegency)
        ->where('indicator_id', 1) // ID 1: Persentase Penduduk Miskin (P0)
        ->where('year', $selectedYear)
        ->value('value') ?? 0;

    $p0Prev = RegionalIndicatorData::where('regency_id', $selectedRegency)
        ->where('indicator_id', 1)
        ->where('year', $selectedYear - 1)
        ->value('value') ?? $p0Current;

    $deltaP0 = $p0Current - $p0Prev; // Perubahan angka kemiskinan

    // Hitung Rasio Efektivitas per Sektor
    $effectivenessData = [];
    foreach ($sectorComposition as $item) {
        $prevExpense = ApbdExpenditure::where('regency_id', $selectedRegency)
            ->where('sector_id', $item->sector_id)
            ->where('year', $selectedYear - 1)
            ->value('total_expense') ?? $item->total_expense;

        $deltaExpense = $item->total_expense - $prevExpense;

        // Status efektivitas: Jika kemiskinan turun (deltaP0 < 0) saat anggaran naik, maka Efektif
        $status = 'Netral';
        if ($deltaP0 < 0 && $deltaExpense > 0) {
            $status = 'Sangat Efektif';
        } elseif ($deltaP0 >= 0 && $deltaExpense > 0) {
            $status = 'Kurang Efektif';
        }

        $effectivenessData[] = [
            'sector_name'   => $item->sector->name,
            'current_exp'   => $item->total_expense,
            'delta_exp'     => $deltaExpense,
            'delta_p0'      => $deltaP0,
            'status'        => $status,
        ];
    }

    return view('pages.apbd-analysis', compact(
        'regencies', 'sectors', 'years', 'selectedRegency', 'selectedYear',
        'selectedRegObj', 'apbdTrend', 'sectorComposition', 'effectivenessData'
    ));
}

    // 4. Halaman Analisis Korelasi & Kuadran Prioritas (Scatter Plot)
    public function scatterPlot(Request $request)
    {
        $selectedIndX = $request->get('indicator_x', 2); // Default: Indikator 2
        $selectedIndY = $request->get('indicator_y', 1); // Default: Persentase Penduduk Miskin (P0)
        $selectedYear = $request->get('year', 2026);

        $sectors    = Sector::with('indicators')->get();
        $indicators = Indicator::all();
        $years = $this->getAvailableYears();

        $indXObj = Indicator::find($selectedIndX);
        $indYObj = Indicator::find($selectedIndY);

        // Ambil data 7 Kabupaten/Kota untuk Variabel X & Y
        $regencies = Regency::where('type', 'regency')->get();

        $rawRows = [];
        foreach ($regencies as $reg) {
            $valX = (float) (RegionalIndicatorData::where('regency_id', $reg->id)
                ->where('indicator_id', $selectedIndX)
                ->where('year', $selectedYear)
                ->value('value') ?? 0);

            $valY = (float) (RegionalIndicatorData::where('regency_id', $reg->id)
                ->where('indicator_id', $selectedIndY)
                ->where('year', $selectedYear)
                ->value('value') ?? 0);

            $rawRows[] = [
                'regency_name' => $reg->name,
                'val_x'        => $valX,
                'val_y'        => $valY,
            ];
        }

        $n = count($rawRows);
        $avgX = $n > 0 ? collect($rawRows)->avg('val_x') : 0;
        $avgY = $n > 0 ? collect($rawRows)->avg('val_y') : 0;

        // Hitung Koefisien Korelasi Pearson (r)
        $num = 0;
        $denX = 0;
        $denY = 0;
        foreach ($rawRows as $r) {
            $dx = $r['val_x'] - $avgX;
            $dy = $r['val_y'] - $avgY;
            $num  += ($dx * $dy);
            $denX += ($dx * $dx);
            $denY += ($dy * $dy);
        }

        $denominator = sqrt($denX * $denY);
        $correlationR = $denominator > 0 ? ($num / $denominator) : 0;

        // Klasifikasi Kekuatan & Arah Korelasi
        $absR = abs($correlationR);
        if ($denominator == 0) {
            $corrLabel = 'Data Konstan (Belum Ada Variasi)';
            $corrBadge = 'secondary';
        } elseif ($absR >= 0.70) {
            $corrLabel = ($correlationR > 0 ? 'Korelasi Positif Kuat' : 'Korelasi Negatif Kuat');
            $corrBadge = $correlationR > 0 ? 'primary' : 'success';
        } elseif ($absR >= 0.40) {
            $corrLabel = ($correlationR > 0 ? 'Korelasi Positif Sedang' : 'Korelasi Negatif Sedang');
            $corrBadge = 'info';
        } elseif ($absR >= 0.20) {
            $corrLabel = ($correlationR > 0 ? 'Korelasi Positif Lemah' : 'Korelasi Negatif Lemah');
            $corrBadge = 'warning';
        } else {
            $corrLabel = 'Sangat Lemah / Tidak Berkorelasi';
            $corrBadge = 'secondary';
        }

        // Pemetaan Kuadran Wilayah (I, II, III, IV)
        $scatterPoints = [];
        $tableData     = [];

        foreach ($rawRows as $row) {
            $isHighX = $row['val_x'] >= $avgX;
            $isHighY = $row['val_y'] >= $avgY;

            if ($isHighX && $isHighY) {
                $quadrant = 'Kuadran I';
                $qBadge   = 'danger';
            } elseif (!$isHighX && $isHighY) {
                $quadrant = 'Kuadran II';
                $qBadge   = 'warning';
            } elseif (!$isHighX && !$isHighY) {
                $quadrant = 'Kuadran III';
                $qBadge   = 'success';
            } else {
                $quadrant = 'Kuadran IV';
                $qBadge   = 'info';
            }

            $scatterPoints[] = [
                'x'        => $row['val_x'],
                'y'        => $row['val_y'],
                'label'    => $row['regency_name'],
                'quadrant' => $quadrant,
            ];

            $tableData[] = [
                'regency_name' => $row['regency_name'],
                'val_x'        => $row['val_x'],
                'val_y'        => $row['val_y'],
                'quadrant'     => $quadrant,
                'q_badge'      => $qBadge,
            ];
        }

        return view('pages.scatter-plot', compact(
            'sectors', 'indicators', 'years',
            'selectedIndX', 'selectedIndY', 'selectedYear',
            'indXObj', 'indYObj', 'scatterPoints', 'tableData',
            'avgX', 'avgY', 'correlationR', 'corrLabel', 'corrBadge'
        ));
    }

    // Halaman Laporan Eksekutif & Cetak PDF
    public function reportPDF(Request $request)
    {
        $selectedRegency = $request->get('regency_id', 3); // Default Kab. Bangka
        $selectedYear    = $request->get('year', 2026);

        $regencies = Regency::orderByRaw("FIELD(type, 'national', 'province', 'regency')")
            ->orderBy('id')
            ->get();
        $years = $this->getAvailableYears();
        $selectedRegObj = Regency::find($selectedRegency);

        // 1. Data Indikator Utama Wilayah (semua yang terisi tampil, urut per sektor)
        $indicatorSummary = RegionalIndicatorData::with('indicator')
            ->where('regency_id', $selectedRegency)
            ->where('year', $selectedYear)
            ->get()
            ->sortBy(fn($row) => [
                $row->indicator->sector_id ?? 999,
                $row->indicator_id,
            ])
            ->values();

        // 2. Data Ringkasan Belanja Langsung (5.2) per Urusan
        $apbdSummary = ApbdExpenditure::with('sector')
            ->where('regency_id', $selectedRegency)
            ->where('year', $selectedYear)
            ->get();

        // 3. Data Postur APBD (Pendapatan 4, Belanja 5.1, Pembiayaan 6)
        $accountRecords = ApbdAccountRecord::with('account')
            ->where('regency_id', $selectedRegency)
            ->where('year', $selectedYear)
            ->get();

        $totalPendapatan = $accountRecords
            ->filter(fn($r) => $r->account && $r->account->type === 'pendapatan')
            ->sum('amount');

        $totalBelanja51 = $accountRecords
            ->filter(fn($r) => $r->account && $r->account->type === 'belanja_tidak_langsung')
            ->sum('amount');

        $totalBelanja52 = $apbdSummary->sum('total_expense');
        $totalBelanja   = $totalBelanja51 + $totalBelanja52;
        $surplusDefisit = $totalPendapatan - $totalBelanja;

        $penerimaanPembiayaan = $accountRecords
            ->filter(fn($r) => $r->account && $r->account->category_code === '6.1')
            ->sum('amount');

        $pengeluaranPembiayaan = $accountRecords
            ->filter(fn($r) => $r->account && $r->account->category_code === '6.2')
            ->sum('amount');

        $pembiayaanNeto = $penerimaanPembiayaan - $pengeluaranPembiayaan;
        $silpa          = $surplusDefisit + $pembiayaanNeto;

        $posturApbd = [
            'pendapatan'             => $totalPendapatan,
            'belanja_51'             => $totalBelanja51,
            'belanja_52'             => $totalBelanja52,
            'total_belanja'          => $totalBelanja,
            'surplus_defisit'        => $surplusDefisit,
            'penerimaan_pembiayaan'  => $penerimaanPembiayaan,
            'pengeluaran_pembiayaan' => $pengeluaranPembiayaan,
            'pembiayaan_neto'        => $pembiayaanNeto,
            'silpa'                  => $silpa,
        ];

        // 4. Tren 5 Tahun Terakhir P0 Kemiskinan
        $p0IndicatorId = Indicator::where('code', 'P0')->value('id') ?? 1;

        $p0Trend = RegionalIndicatorData::where('regency_id', $selectedRegency)
            ->where('indicator_id', $p0IndicatorId)
            ->whereBetween('year', [$selectedYear - 4, $selectedYear])
            ->orderBy('year', 'asc')
            ->pluck('value', 'year');

        return view('pages.report-pdf', compact(
            'regencies', 'years', 'selectedRegency', 'selectedYear',
            'selectedRegObj', 'indicatorSummary', 'apbdSummary', 'posturApbd', 'p0Trend'
        ));
    }
}