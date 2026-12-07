@extends('layouts.app')

@section('title', 'Log Aktivitas Admin - Poverty Analytics')
@section('page-title', 'Log Aktivitas Administrator')

@section('content')
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form method="GET" action="{{ route('admin.logs') }}" class="d-flex flex-wrap gap-2">
            <select name="action" class="form-select form-select-sm" style="width: auto;">
                <option value="">-- Semua Aksi --</option>
                @foreach(['TAMBAH_UBAH', 'HAPUS', 'HAPUS_MASSAL', 'IMPOR_EXCEL', 'UBAH_PASSWORD'] as $act)
                    <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
                @endforeach
            </select>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari modul / keterangan..." style="width: 220px;">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            <a href="{{ route('admin.logs') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </form>

        @if($logs->total() > 0)
            <form action="{{ route('data-management.clear-logs') }}" method="POST"
                  onsubmit="return confirm('Bersihkan seluruh riwayat log aktivitas administrator?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                    <i class="bi bi-trash3 me-1"></i> Bersihkan Log
                </button>
            </form>
        @endif
    </div>

    @if(session('success_log'))
        <div class="alert alert-success alert-dismissible fade show m-3 mb-0 py-2 small" role="alert">
            {{ session('success_log') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3 text-nowrap">Waktu</th>
                        <th class="text-nowrap">Admin</th>
                        <th class="text-nowrap">Aksi</th>
                        <th class="text-nowrap">Modul</th>
                        <th>Keterangan Aktivitas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $badgeClass = match($log->action) {
                                'TAMBAH_UBAH'   => 'bg-primary',
                                'HAPUS'         => 'bg-danger',
                                'HAPUS_MASSAL'  => 'bg-danger',
                                'IMPOR_EXCEL'   => 'bg-success',
                                'UBAH_PASSWORD' => 'bg-warning text-dark',
                                default         => 'bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 text-muted text-nowrap">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                            <td class="fw-semibold text-nowrap">{{ $log->user_name }}</td>
                            <td class="text-nowrap"><span class="badge {{ $badgeClass }}">{{ $log->action }}</span></td>
                            <td class="fw-semibold text-dark text-nowrap">{{ $log->module }}</td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($logs->hasPages())
        <div class="card-footer bg-white">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection