@extends('layouts.app')

@section('title', 'Ubah Kata Sandi Admin - Analisis Data Perencanaan')
@section('page-title', '🔐 Pengaturan Keamanan Akun Admin')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-key-fill text-primary me-2"></i>Ubah Kata Sandi Administrator</span>
                <a href="{{ route('data-management') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body p-4">
                @if(session('success_password'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success_password') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="mb-3 p-3 bg-light rounded border">
                    <div class="small text-muted">Akun Aktif Saat Ini:</div>
                    <div class="fw-bold text-dark">{{ Auth::user()->name }} <span class="text-muted fw-normal">({{ Auth::user()->email }})</span></div>
                </div>

                <form method="POST" action="{{ route('admin.password.update') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi Baru (Minimal 8 Karakter)</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Ulangi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="bi bi-shield-lock-fill me-1"></i> Simpan Kata Sandi Baru
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection