<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AdminActivityLog;
use App\Models\Regency;
use App\Models\Indicator;
use App\Models\Sector;
use App\Models\RegionalIndicatorData;
use App\Models\ApbdExpenditure;
use App\Models\MasterProgram;
use App\Models\ProgramExpenditure;
use App\Models\MasterApbdAccount;
use App\Models\ApbdAccountRecord;

class DataManagementController extends Controller
{
    private const YEAR_RULE = 'required|integer|min:2015|max:2050';

    public function index(Request $request)
    {
        $regencies = Regency::orderByRaw("FIELD(type, 'national', 'province', 'regency')")
            ->orderBy('id')
            ->get();
        $apbdRegencies = Regency::where('type', 'regency')->get();

        $indicators   = Indicator::all();
        $sectors      = Sector::all();
        $subPrograms  = MasterProgram::with(['sector', 'parent'])
            ->where('level', 2)
            ->orderBy('sector_id')
            ->orderBy('code')
            ->get();
        $apbdAccounts = MasterApbdAccount::orderBy('id')->get();
        $years = collect(range(2022, 2035))
            ->merge(RegionalIndicatorData::distinct()->pluck('year'))
            ->merge(ApbdExpenditure::distinct()->pluck('year'))
            ->merge(ApbdAccountRecord::distinct()->pluck('year'))
            ->merge(ProgramExpenditure::distinct()->pluck('year'))
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        // 1. Query Filter Data Indikator
        $indicatorQuery = RegionalIndicatorData::with(['regency', 'indicator']);

        if ($request->filled('search_regency')) {
            $indicatorQuery->where('regency_id', $request->search_regency);
        }
        if ($request->filled('search_indicator')) {
            $indicatorQuery->where('indicator_id', $request->search_indicator);
        }
        if ($request->filled('search_year')) {
            $indicatorQuery->where('year', $request->search_year);
        }

        $indicatorDataList = $indicatorQuery->orderBy('year', 'desc')
            ->orderBy('regency_id', 'asc')
            ->paginate(10, ['*'], 'indicator_page')
            ->withQueryString();

        // 2. Query Filter Data APBD (Hanya Kabupaten/Kota)
        $apbdQuery = ApbdExpenditure::with(['regency', 'sector'])
            ->whereHas('regency', fn($q) => $q->where('type', 'regency'));

        if ($request->filled('search_apbd_regency')) {
            $apbdQuery->where('regency_id', $request->search_apbd_regency);
        }
        if ($request->filled('search_sector')) {
            $apbdQuery->where('sector_id', $request->search_sector);
        }
        if ($request->filled('search_apbd_year')) {
            $apbdQuery->where('year', $request->search_apbd_year);
        }

        $apbdDataList = $apbdQuery->orderBy('year', 'desc')
            ->orderBy('regency_id', 'asc')
            ->paginate(10, ['*'], 'apbd_page')
            ->withQueryString();

        // 3. Query Data Rincian Program / Sub-Kegiatan (Belanja Langsung 5.2)
        $programQuery = ProgramExpenditure::with(['regency', 'program.sector'])
            ->whereHas('regency', fn($q) => $q->where('type', 'regency'));

        if ($request->filled('search_program_regency')) {
            $programQuery->where('regency_id', $request->search_program_regency);
        }
        if ($request->filled('search_program_sector')) {
            $programQuery->whereHas('program', fn($q) => $q->where('sector_id', $request->search_program_sector));
        }
        if ($request->filled('search_program_year')) {
            $programQuery->where('year', $request->search_program_year);
        }
        if ($request->filled('search_program_keyword')) {
            $kw = trim($request->search_program_keyword);
            $programQuery->whereHas('program', function ($q) use ($kw) {
                $q->where('code', 'like', "%{$kw}%")
                  ->orWhere('name', 'like', "%{$kw}%");
            });
        }

        $programDataList = $programQuery->orderBy('year', 'desc')
            ->orderBy('regency_id', 'asc')
            ->paginate(10, ['*'], 'program_page')
            ->withQueryString();

        // 4. Query Data Akun APBD (Pendapatan 4, Belanja Tidak Langsung 5.1, Pembiayaan 6)
        $accountQuery = ApbdAccountRecord::with(['regency', 'account'])
            ->whereHas('regency', fn($q) => $q->where('type', 'regency'));

        if ($request->filled('search_account_regency')) {
            $accountQuery->where('regency_id', $request->search_account_regency);
        }
        if ($request->filled('search_account_type')) {
            $accountQuery->whereHas('account', fn($q) => $q->where('type', $request->search_account_type));
        }
        if ($request->filled('search_account_year')) {
            $accountQuery->where('year', $request->search_account_year);
        }

        $accountRecordList = $accountQuery->orderBy('year', 'desc')
            ->orderBy('regency_id', 'asc')
            ->paginate(10, ['*'], 'account_page')
            ->withQueryString();

        return view('pages.data-management', compact(
            'regencies', 'apbdRegencies', 'indicators', 'sectors', 'subPrograms', 'apbdAccounts', 'years',
            'indicatorDataList', 'apbdDataList', 'programDataList', 'accountRecordList'
        ));
    }

    // Simpan / Update Data Indikator
    public function storeIndicatorData(Request $request)
    {
        $request->validate([
            'regency_id'   => 'required|exists:master_regencies,id',
            'indicator_id' => 'required|exists:master_indicators,id',
            'year'         => self::YEAR_RULE,
            'value'        => 'required|numeric',
        ]);

        RegionalIndicatorData::updateOrCreate(
            [
                'regency_id'   => $request->regency_id,
                'indicator_id' => $request->indicator_id,
                'year'         => $request->year,
            ],
            [
                'value' => $request->value,
            ]
        );
        AdminActivityLog::record('TAMBAH_UBAH', 'Indikator Makro', "Simpan indikator ID {$request->indicator_id} wilayah ID {$request->regency_id} tahun {$request->year} (nilai: {$request->value})");

        return redirect()->route('data-management', ['active_tab' => 'indicator'])
            ->with('success_indicator', 'Data Indikator berhasil disimpan/diperbarui!');
    }

    // Hapus Data Indikator
    public function destroyIndicatorData($id)
    {
        $data = RegionalIndicatorData::findOrFail($id);
        $data->delete();

        AdminActivityLog::record('HAPUS', 'Indikator Makro', "Hapus data indikator ID {$data->indicator_id} wilayah ID {$data->regency_id} tahun {$data->year}");

        return redirect()->route('data-management', ['active_tab' => 'indicator'])
            ->with('success_indicator', 'Data Indikator berhasil dihapus!');
    }

    // Simpan / Update Data Anggaran APBD
    public function storeApbdData(Request $request)
    {
        $request->validate([
            'regency_id'    => 'required|exists:master_regencies,id',
            'sector_id'     => 'required|exists:master_sectors,id',
            'year'          => self::YEAR_RULE,
            'total_expense' => 'required|numeric|min:0',
        ]);

        ApbdExpenditure::updateOrCreate(
            [
                'regency_id' => $request->regency_id,
                'sector_id'  => $request->sector_id,
                'year'       => $request->year,
            ],
            [
                'total_expense' => $request->total_expense,
            ]
        );

        AdminActivityLog::record('TAMBAH_UBAH', 'Belanja Sektor APBD', "Simpan anggaran sektor ID {$request->sector_id} wilayah ID {$request->regency_id} tahun {$request->year}");

        return redirect()->route('data-management', ['active_tab' => 'apbd'])
            ->with('success_apbd', 'Data Anggaran APBD berhasil disimpan/diperbarui!');
    }

    // Hapus Data APBD
    public function destroyApbdData($id)
    {
        $data = ApbdExpenditure::findOrFail($id);
        $data->delete();
        AdminActivityLog::record('HAPUS', 'Belanja Sektor APBD', "Hapus anggaran sektor ID {$data->sector_id} wilayah ID {$data->regency_id} tahun {$data->year}");

        return redirect()->route('data-management', ['active_tab' => 'apbd'])
            ->with('success_apbd', 'Data APBD berhasil dihapus!');
    }

    // Simpan / Update Rincian Anggaran Sub-Kegiatan Program
    public function storeProgramData(Request $request)
    {
        $request->validate([
            'regency_id'          => 'required|exists:master_regencies,id',
            'program_id'          => 'required|exists:master_programs,id',
            'year'                => self::YEAR_RULE,
            'pegawai_expense'     => 'required|numeric|min:0',
            'barang_jasa_expense' => 'required|numeric|min:0',
            'modal_expense'       => 'required|numeric|min:0',
        ]);

        $total = $request->pegawai_expense + $request->barang_jasa_expense + $request->modal_expense;

        ProgramExpenditure::updateOrCreate(
            [
                'regency_id' => $request->regency_id,
                'program_id' => $request->program_id,
                'year'       => $request->year,
            ],
            [
                'pegawai_expense'     => $request->pegawai_expense,
                'barang_jasa_expense' => $request->barang_jasa_expense,
                'modal_expense'       => $request->modal_expense,
                'total_expense'       => $total,
            ]
        );

        $program = MasterProgram::find($request->program_id);
        if ($program) {
            $sectorTotal = ProgramExpenditure::where('regency_id', $request->regency_id)
                ->where('year', $request->year)
                ->whereHas('program', fn($q) => $q->where('sector_id', $program->sector_id))
                ->sum('total_expense');

            ApbdExpenditure::updateOrCreate(
                [
                    'regency_id' => $request->regency_id,
                    'sector_id'  => $program->sector_id,
                    'year'       => $request->year,
                ],
                [
                    'direct_expense' => $sectorTotal,
                    'total_expense'  => $sectorTotal,
                ]
            );
        }
        AdminActivityLog::record('TAMBAH_UBAH', 'Rincian Program 5.2', "Simpan sub-kegiatan ID {$request->program_id} wilayah ID {$request->regency_id} tahun {$request->year} (Total: {$total})");

        return redirect()->route('data-management', ['active_tab' => 'program'])
            ->with('success_program', 'Rincian Anggaran Program berhasil disimpan & disinkronkan!');
    }

    // Hapus Data Rincian Program
    public function destroyProgramData($id)
    {
        $data = ProgramExpenditure::with('program')->findOrFail($id);
        $regencyId = $data->regency_id;
        $year      = $data->year;
        $sectorId  = $data->program->sector_id ?? null;

        $data->delete();

        if ($sectorId) {
            $sectorTotal = ProgramExpenditure::where('regency_id', $regencyId)
                ->where('year', $year)
                ->whereHas('program', fn($q) => $q->where('sector_id', $sectorId))
                ->sum('total_expense');

            ApbdExpenditure::where('regency_id', $regencyId)
                ->where('sector_id', $sectorId)
                ->where('year', $year)
                ->update([
                    'direct_expense' => $sectorTotal,
                    'total_expense'  => $sectorTotal,
                ]);
        }
        AdminActivityLog::record('HAPUS', 'Rincian Program 5.2', "Hapus sub-kegiatan ID {$data->program_id} wilayah ID {$regencyId} tahun {$year}");

        return redirect()->route('data-management', ['active_tab' => 'program'])
            ->with('success_program', 'Data Rincian Program berhasil dihapus!');
    }

    // Simpan / Update Akun Pendapatan (4), Belanja Tidak Langsung (5.1), & Pembiayaan (6)
    public function storeAccountRecord(Request $request)
    {
        $request->validate([
            'regency_id' => 'required|exists:master_regencies,id',
            'account_id' => 'required|exists:master_apbd_accounts,id',
            'year'       => self::YEAR_RULE,
            'amount'     => 'required|numeric|min:0',
        ]);

        ApbdAccountRecord::updateOrCreate(
            [
                'regency_id' => $request->regency_id,
                'account_id' => $request->account_id,
                'year'       => $request->year,
            ],
            [
                'amount' => $request->amount,
            ]
        );
        AdminActivityLog::record('TAMBAH_UBAH', 'Ringkasan APBD (4/5.1/6)', "Simpan akun ID {$request->account_id} wilayah ID {$request->regency_id} tahun {$request->year} (Nominal: {$request->amount})");

        return redirect()->route('data-management', ['active_tab' => 'account'])
            ->with('success_account', 'Data Akun Ringkasan APBD berhasil disimpan/diperbarui!');
    }

    // Hapus Data Akun Ringkasan APBD
    public function destroyAccountRecord($id)
    {
        $data = ApbdAccountRecord::findOrFail($id);
        $data->delete();
        AdminActivityLog::record('HAPUS', 'Ringkasan APBD (4/5.1/6)', "Hapus akun ID {$data->account_id} wilayah ID {$data->regency_id} tahun {$data->year}");

        return redirect()->route('data-management', ['active_tab' => 'account'])
            ->with('success_account', 'Data Akun Ringkasan APBD berhasil dihapus!');
    }

    // Hapus Massal Data per Wilayah & Tahun (Reset Salah Impor)
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'regency_id' => 'required|exists:master_regencies,id',
            'year'       => self::YEAR_RULE,
            'target'     => 'required|in:indicator,apbd,program,account,all',
        ]);

        $regency = Regency::findOrFail($request->regency_id);
        $year    = (int) $request->year;
        $target  = $request->target;
        $deletedCount = 0;

        DB::transaction(function () use ($regency, $year, $target, &$deletedCount) {
            if (in_array($target, ['indicator', 'all'])) {
                $deletedCount += RegionalIndicatorData::where('regency_id', $regency->id)
                    ->where('year', $year)
                    ->delete();
            }

            if (in_array($target, ['program', 'all'])) {
                $deletedProgramRows = ProgramExpenditure::where('regency_id', $regency->id)
                    ->where('year', $year)
                    ->delete();
                $deletedCount += $deletedProgramRows;

                // Reset agregat belanja langsung per urusan jika rincian program dihapus terpisah
                if ($target === 'program' && $deletedProgramRows > 0) {
                    ApbdExpenditure::where('regency_id', $regency->id)
                        ->where('year', $year)
                        ->update([
                            'direct_expense' => 0,
                            'total_expense'  => 0,
                        ]);
                }
            }

            if (in_array($target, ['apbd', 'all'])) {
                $deletedCount += ApbdExpenditure::where('regency_id', $regency->id)
                    ->where('year', $year)
                    ->delete();
            }

            if (in_array($target, ['account', 'all'])) {
                $deletedCount += ApbdAccountRecord::where('regency_id', $regency->id)
                    ->where('year', $year)
                    ->delete();
            }
        });

        $targetLabels = [
            'indicator' => 'Indikator Makro',
            'apbd'      => 'Total APBD per Urusan',
            'program'   => 'Rincian Program (5.2)',
            'account'   => 'Ringkasan Akun APBD (4/5.1/6)',
            'all'       => 'Seluruh Modul Data',
        ];

        $label = $targetLabels[$target] ?? $target;

        AdminActivityLog::record(
            'HAPUS_MASSAL',
            $label,
            "Hapus massal {$label} untuk {$regency->name} tahun {$year} ({$deletedCount} baris dihapus)"
        );

        return redirect()->route('data-management')
            ->with('success_bulk', "Berhasil menghapus {$deletedCount} baris data ({$label}) untuk {$regency->name} tahun {$year}.");
    }

    // Bersihkan Seluruh Riwayat Log Aktivitas Admin
    public function clearLogs()
    {
        $count = AdminActivityLog::count();
        AdminActivityLog::truncate();

        AdminActivityLog::record(
            'HAPUS_MASSAL',
            'Log Aktivitas',
            "Membersihkan seluruh riwayat log aktivitas ({$count} baris dihapus)"
        );

        return redirect()->route('admin.logs')
            ->with('success_log', "Riwayat log aktivitas berhasil dibersihkan ({$count} baris dihapus).");
    }
}