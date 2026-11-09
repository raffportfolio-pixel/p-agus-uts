@extends('layouts.app')

@section('title', 'Registrasi Mahasiswa')

@section('content')
<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 560px;">
        <div style="margin-bottom: 1.35rem;">
            <div style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.78rem; font-weight: 600; color: var(--accent); background: var(--accent-soft); padding: 0.25rem 0.65rem; border-radius: 999px; margin-bottom: 0.65rem;">
                Pendaftaran Akun Peminjam (Mahasiswa)
            </div>
            <h1 style="margin: 0; font-size: 1.35rem; font-weight: 700; color: var(--text-primary);">Registrasi Akun Mahasiswa</h1>
            <p style="margin: 0.3rem 0 0; font-size: 0.86rem; color: var(--text-secondary);">
                Registrasi publik otomatis terdaftar sebagai <strong>Mahasiswa</strong>. Akun petugas/admin hanya dapat dibuat secara terkontrol oleh administrator server.
            </p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" data-prevent-double-submit>
            @csrf

            <div class="grid-2">
                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Contoh: Andi Pratama" required>
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="nim_nip" class="form-label">NIM (Nomor Induk Mahasiswa) <span class="required">*</span></label>
                    <input type="text" id="nim_nip" name="nim_nip" value="{{ old('nim_nip') }}" class="form-control @error('nim_nip') is-invalid @enderror" placeholder="Contoh: 230511099" required>
                    @error('nim_nip')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="email" class="form-label">Email Kampus <span class="required">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama.mhs@kampus.ac.id" required>
                @error('email')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="department" class="form-label">Program Studi / Jurusan <span class="required">*</span></label>
                    <input type="text" id="department" name="department" value="{{ old('department') }}" class="form-control @error('department') is-invalid @enderror" placeholder="Contoh: Teknik Informatika" required>
                    @error('department')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">No. WhatsApp / Telepon Aktif <span class="required">*</span></label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="0812xxxxxxxx" required>
                    @error('phone')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi <span class="required">*</span></label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required>
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi <span class="required">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-text="Mendaftarkan Akun...">
                Buat Akun Mahasiswa
            </button>

            <div style="text-align: center; margin-top: 1rem; font-size: 0.85rem; color: var(--text-secondary);">
                Sudah memiliki akun? <a href="{{ route('login') }}" style="font-weight: 600;">Masuk di sini</a>
            </div>
        </form>
    </div>
</div>
@endsection

