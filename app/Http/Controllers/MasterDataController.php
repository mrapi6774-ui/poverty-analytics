<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Regency;
use App\Models\Indicator;
use App\Models\Sector;
use App\Models\MasterProgram;
use App\Models\MasterApbdAccount;
use App\Models\AdminActivityLog;

class MasterDataController extends Controller
{
    public function index()
    {
        $regencies   = Regency::orderByRaw("FIELD(type, 'national', 'province', 'regency')")
        ->orderBy('name')
        ->get();
        $indicators  = Indicator::with('sector')->orderBy('id')->get();
        $sectors     = Sector::orderBy('id')->get();
        $programs    = MasterProgram::with(['sector', 'parent'])
            ->orderBy('sector_id')
            ->orderBy('code')
            ->get();
        $parentProgs = MasterProgram::where('level', 1)->orderBy('code')->get();
        $accounts    = MasterApbdAccount::orderBy('id')->get();

        return view('pages.master-data', compact(
            'regencies',
            'indicators',
            'sectors',
            'programs',
            'parentProgs',
            'accounts'
        ));
    }

    // 1. MASTER WILAYAH
    public function storeRegency(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:regency,province,national',
            'code' => 'nullable|string|max:50',
        ]);

        $payload = [
            'name' => $request->name,
            'type' => $request->type,
        ];

        if (Schema::hasColumn('master_regencies', 'code')) {
            $payload['code'] = $request->code ?: strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $request->name), 0, 8));
        }

        Regency::create($payload);

        AdminActivityLog::record(
            'TAMBAH_UBAH',
            'Master Wilayah',
            "Simpan wilayah {$request->name} ({$request->type})"
        );

        return redirect()->route('master-data', ['active_tab' => 'regency'])
            ->with('success_master', 'Master Wilayah berhasil ditambahkan!');
    }

    public function destroyRegency($id)
    {
        $regency = Regency::findOrFail($id);
        $name    = $regency->name;

        try {
            $regency->delete();
        } catch (\Throwable $e) {
            return redirect()->route('master-data', ['active_tab' => 'regency'])
                ->with('error_master', "Wilayah {$name} tidak dapat dihapus karena masih digunakan data lain.");
        }

        AdminActivityLog::record(
            'HAPUS',
            'Master Wilayah',
            "Hapus wilayah {$name} (ID {$id})"
        );

        return redirect()->route('master-data', ['active_tab' => 'regency'])
            ->with('success_master', 'Master Wilayah berhasil dihapus!');
    }

    // 2. MASTER INDIKATOR MAKRO & SEKTORAL
    public function storeIndicator(Request $request)
    {
        $request->validate([
            'code'      => 'required|string|max:50',
            'name'      => 'required|string|max:255',
            'unit'      => 'required|string|max:50',
            'sector_id' => 'nullable|exists:master_sectors,id',
        ]);

        $payload = [
            'code' => $request->code,
            'name' => $request->name,
            'unit' => $request->unit,
        ];

        if (Schema::hasColumn('master_indicators', 'sector_id')) {
            $payload['sector_id'] = $request->sector_id ?: null;
        }

        Indicator::updateOrCreate(['code' => $request->code], $payload);

        AdminActivityLog::record(
            'TAMBAH_UBAH',
            'Master Indikator',
            "Simpan indikator {$request->code} - {$request->name}"
        );

        return redirect()->route('master-data', ['active_tab' => 'indicator'])
            ->with('success_master', 'Master Indikator berhasil disimpan!');
    }

    public function destroyIndicator($id)
    {
        $indicator = Indicator::findOrFail($id);
        $label     = "{$indicator->code} - {$indicator->name}";

        try {
            $indicator->delete();
        } catch (\Throwable $e) {
            return redirect()->route('master-data', ['active_tab' => 'indicator'])
                ->with('error_master', "Indikator {$label} tidak dapat dihapus karena masih digunakan data lain.");
        }

        AdminActivityLog::record(
            'HAPUS',
            'Master Indikator',
            "Hapus indikator {$label} (ID {$id})"
        );

        return redirect()->route('master-data', ['active_tab' => 'indicator'])
            ->with('success_master', 'Master Indikator berhasil dihapus!');
    }

    // 3. MASTER SEKTOR / URUSAN
    public function storeSector(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
        ]);

        $payload = ['name' => $request->name];

        if (Schema::hasColumn('master_sectors', 'code') && $request->filled('code')) {
            $payload['code'] = $request->code;
        }

        Sector::create($payload);

        AdminActivityLog::record(
            'TAMBAH_UBAH',
            'Master Sektor',
            "Simpan sektor {$request->name}"
        );

        return redirect()->route('master-data', ['active_tab' => 'sector'])
            ->with('success_master', 'Master Sektor / Urusan berhasil ditambahkan!');
    }

    public function destroySector($id)
    {
        $sector = Sector::findOrFail($id);
        $name   = $sector->name;

        try {
            $sector->delete();
        } catch (\Throwable $e) {
            return redirect()->route('master-data', ['active_tab' => 'sector'])
                ->with('error_master', "Sektor {$name} tidak dapat dihapus karena masih digunakan data lain.");
        }

        AdminActivityLog::record(
            'HAPUS',
            'Master Sektor',
            "Hapus sektor {$name} (ID {$id})"
        );

        return redirect()->route('master-data', ['active_tab' => 'sector'])
            ->with('success_master', 'Master Sektor / Urusan berhasil dihapus!');
    }

    // 4. MASTER PROGRAM (LEVEL 1) & SUB-KEGIATAN (LEVEL 2)
    public function storeProgram(Request $request)
    {
        $request->validate([
            'sector_id' => 'required|exists:master_sectors,id',
            'level'     => 'required|in:1,2',
            'parent_id' => 'nullable|exists:master_programs,id',
            'code'      => 'required|string|max:100',
            'name'      => 'required|string|max:500',
        ]);

        MasterProgram::updateOrCreate(
            ['code' => $request->code],
            [
                'sector_id' => $request->sector_id,
                'level'     => (int) $request->level,
                'parent_id' => $request->level == 2 ? $request->parent_id : null,
                'name'      => $request->name,
            ]
        );

        AdminActivityLog::record(
            'TAMBAH_UBAH',
            'Master Program',
            "Simpan program {$request->code} - {$request->name}"
        );

        return redirect()->route('master-data', ['active_tab' => 'program'])
            ->with('success_master', 'Master Program / Sub-Kegiatan berhasil disimpan!');
    }

    public function destroyProgram($id)
    {
        $program = MasterProgram::findOrFail($id);
        $label   = "{$program->code} - {$program->name}";

        try {
            $program->delete();
        } catch (\Throwable $e) {
            return redirect()->route('master-data', ['active_tab' => 'program'])
                ->with('error_master', "Program {$label} tidak dapat dihapus karena masih digunakan data lain.");
        }

        AdminActivityLog::record(
            'HAPUS',
            'Master Program',
            "Hapus program {$label} (ID {$id})"
        );

        return redirect()->route('master-data', ['active_tab' => 'program'])
            ->with('success_master', 'Master Program / Sub-Kegiatan berhasil dihapus!');
    }

    // 5. MASTER AKUN RINGKASAN APBD (4, 5.1, 6)
    public function storeAccount(Request $request)
    {
        $request->validate([
            'type'          => 'required|in:pendapatan,belanja_tidak_langsung,pembiayaan',
            'category_code' => 'required|string|max:20',
            'category_name' => 'required|string|max:255',
            'code'          => 'required|string|max:20',
            'name'          => 'required|string|max:255',
        ]);

        MasterApbdAccount::updateOrCreate(
            ['code' => $request->code, 'name' => $request->name],
            [
                'type'          => $request->type,
                'category_code' => $request->category_code,
                'category_name' => $request->category_name,
            ]
        );

        AdminActivityLog::record(
            'TAMBAH_UBAH',
            'Master Akun APBD',
            "Simpan akun {$request->code} - {$request->name}"
        );

        return redirect()->route('master-data', ['active_tab' => 'account'])
            ->with('success_master', 'Master Akun APBD berhasil disimpan!');
    }

    public function destroyAccount($id)
    {
        $account = MasterApbdAccount::findOrFail($id);
        $label   = "{$account->code} - {$account->name}";

        try {
            $account->delete();
        } catch (\Throwable $e) {
            return redirect()->route('master-data', ['active_tab' => 'account'])
                ->with('error_master', "Akun {$label} tidak dapat dihapus karena masih digunakan data lain.");
        }

        AdminActivityLog::record(
            'HAPUS',
            'Master Akun APBD',
            "Hapus akun {$label} (ID {$id})"
        );

        return redirect()->route('master-data', ['active_tab' => 'account'])
            ->with('success_master', 'Master Akun APBD berhasil dihapus!');
    }
}