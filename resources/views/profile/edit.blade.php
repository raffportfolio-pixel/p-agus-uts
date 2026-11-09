@extends('layouts.app')

@section('title', 'Profil Pengguna')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Profil Pengguna</h1>
        <p class="page-description">Kelola identitas akademik, kontak aktif, serta keamanan kata sandi akun Anda.</p>
    </div>
    <div class="page-actions">
        <span class="role-pill {{ $user->role }}">Peran: {{ $user->isAdmin() ? 'Admin / Petugas Lab' : 'Mahasiswa Peminjam' }}</span>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Data Identitas &amp; Kontak</h2>
                <p class="card-subtitle">Informasi ini dicantumkan pada dokumen pengajuan dan bukti peminjaman alat.</p>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}" data-prevent-double-submit>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap <span class="required">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="nim_nip" class="form-label">{{ $user->isAdmin() ? 'NIP / ID Petugas' : 'NIM Mahasiswa' }} <span class="required">*</span></label>
                        <input type="text" id="nim_nip" name="nim_nip" value="{{ old('nim_nip', $user->nim_nip) }}" class="form-control @error('nim_nip') is-invalid @enderror" required>
                        @error('nim_nip')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Nomor Telepon / WhatsApp <span class="required">*</span></label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>
                        @error('phone')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Institusi <span class="required">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="department" class="form-label">{{ $user->isAdmin() ? 'Unit Kerja / Laboratorium' : 'Program Studi / Jurusan' }} <span class="required">*</span></label>
                    <input type="text" id="department" name="department" value="{{ old('department', $user->department) }}" class="form-control @error('department') is-invalid @enderror" required>
                    @error('department')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan Profil...">
                    Simpan Perubahan Profil
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Ubah Kata Sandi</h2>
                <p class="card-subtitle">Gunakan kombinasi minimal 8 karakter untuk menjaga keamanan akun.</p>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('profile.password') }}" data-prevent-double-submit>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="current_password" class="form-label">Kata Sandi Saat Ini <span class="required">*</span></label>
                    <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                    @error('current_password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi Baru <span class="required">*</span></label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required>
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi Baru <span class="required">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-secondary" data-loading-text="Memperbarui Kata Sandi...">
                    Perbarui Kata Sandi
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

