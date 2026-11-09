@extends('layouts.app')

@section('title', 'Masuk Sistem')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div style="margin-bottom: 1.5rem;">
            <div style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; font-weight: 600; color: var(--accent); background: var(--accent-soft); padding: 0.25rem 0.65rem; border-radius: 999px; margin-bottom: 0.75rem;">
                Portal Layanan Inventaris Kampus
            </div>
            <h1 style="margin: 0; font-size: 1.4rem; font-weight: 700; color: var(--text-primary);">Masuk ke SIPAK Cloud</h1>
            <p style="margin: 0.35rem 0 0; font-size: 0.88rem; color: var(--text-secondary);">
                Gunakan akun email institusi Anda untuk mengakses layanan peminjaman alat laboratorium.
            </p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" data-prevent-double-submit>
            @csrf

            <div class="form-group">
                <label for="email" class="form-label">Email Kampus <span class="required">*</span></label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="nama@kampus.ac.id"
                    required
                    autofocus
                >
                @error('email')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi <span class="required">*</span></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="Masukkan kata sandi"
                    required
                >
                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group" style="display: flex; align-items: center; justify-content: space-between;">
                <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.85rem; color: var(--text-secondary); cursor: pointer;">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    Ingat sesi saya
                </label>
                <a href="{{ route('register') }}" style="font-size: 0.85rem; font-weight: 600;">Belum punya akun? Daftar Mahasiswa</a>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-text="Memverifikasi Akun...">
                Masuk ke Sistem
            </button>
        </form>

        <div class="demo-credentials-box">
            <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 0.4rem;">
                Akun Demo Pengujian Lokal (Klik untuk isi cepat):
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <span><strong>Admin Lab:</strong> <code>admin@kampus.ac.id</code> / <code>password123</code></span>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('email').value='admin@kampus.ac.id';document.getElementById('password').value='password123';">Isi Admin</button>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem;">
                    <span><strong>Mahasiswa:</strong> <code>mahasiswa@kampus.ac.id</code> / <code>password123</code></span>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('email').value='mahasiswa@kampus.ac.id';document.getElementById('password').value='password123';">Isi Mahasiswa</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

