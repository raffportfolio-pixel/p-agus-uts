@extends('layouts.app')

@section('title', 'Masuk Sistem')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card">
        <div style="margin-bottom: 1.5rem;">
            <h1 class="page-title">Masuk ke SIPAK Cloud</h1>
            <p class="page-description">
                Gunakan email kampus Anda untuk meminjam atau mengelola alat laboratorium.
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

            <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; min-height: 44px; font-size: 0.88rem; color: var(--text-secondary);">
                    <input type="checkbox" name="remember" value="1" style="width: 18px; height: 18px; accent-color: var(--accent);" {{ old('remember') ? 'checked' : '' }}>
                    <span>Ingat saya</span>
                </label>
                <a href="{{ route('register') }}" style="font-size: 0.88rem; font-weight: 600;">Daftar akun mahasiswa</a>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-text="Memeriksa Akun...">
                Masuk
            </button>
        </form>

        <div class="demo-credentials-box">
            <div style="font-weight: 700; color: var(--text-primary); margin-bottom: 0.55rem;">
                Akun Contoh Pengujian Lokal:
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.55rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap;">
                    <span><strong>Admin Lab:</strong> <code>admin@kampus.ac.id</code></span>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('email').value='admin@kampus.ac.id';document.getElementById('password').value='password123';">Isi Akun Admin</button>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; flex-wrap: wrap;">
                    <span><strong>Mahasiswa:</strong> <code>mahasiswa@kampus.ac.id</code></span>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('email').value='mahasiswa@kampus.ac.id';document.getElementById('password').value='password123';">Isi Akun Mahasiswa</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
