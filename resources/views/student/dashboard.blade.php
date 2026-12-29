@extends('layouts.app')

@section('title', 'Beranda Mahasiswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Halo, {{ auth()->user()->name }}</h1>
        <p class="page-description">
            NIM {{ auth()->user()->nim_nip }} &bull; {{ auth()->user()->department }}
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Lihat Katalog Alat</a>
        <a href="{{ route('student.loans.create') }}" class="btn btn-primary">+ Pinjam Alat Baru</a>
    </div>
</div>

<div class="summary-strip" aria-label="Ringkasan pinjaman saya">
    <a href="{{ route('student.loans.index', ['status' => 'menunggu']) }}" class="summary-item">
        <span class="summary-label">Menunggu Persetujuan</span>
        <span class="summary-number">{{ $stats['pending'] }}</span>
        <span class="summary-note">Sedang ditinjau petugas lab</span>
    </a>

    <a href="{{ route('student.loans.index') }}" class="summary-item">
        <span class="summary-label">Sedang Berjalan</span>
        <span class="summary-number">{{ $stats['active'] }}</span>
        <span class="summary-note">Siap diambil atau sedang dipakai</span>
    </a>

    <a href="{{ route('student.loans.index', ['status' => 'dipinjam']) }}" class="summary-item {{ $stats['overdue'] > 0 ? 'is-urgent' : '' }}">
        <span class="summary-label">Terlambat Kembali</span>
        <span class="summary-number">{{ $stats['overdue'] }}</span>
        <span class="summary-note">{{ $stats['overdue'] > 0 ? 'Segera kembalikan ke loket' : 'Tidak ada keterlambatan' }}</span>
    </a>

    <a href="{{ route('student.loans.history') }}" class="summary-item">
        <span class="summary-label">Selesai Dikembalikan</span>
        <span class="summary-number">{{ $stats['completed'] }}</span>
        <span class="summary-note">Riwayat pinjaman tuntas</span>
    </a>
</div>

<div class="grid-asymmetric">
    <!-- Daftar Pinjaman Aktif dengan Petunjuk Langkah Berikutnya -->
    <section class="card" aria-labelledby="heading-pinjaman-aktif">
        <div class="card-header">
            <div>
                <h2 id="heading-pinjaman-aktif" class="card-title">Pinjaman Saya Saat Ini</h2>
                <p class="card-subtitle">Status permintaan dan langkah yang perlu Anda lakukan.</p>
            </div>
            <a href="{{ route('student.loans.index') }}" class="btn btn-sm btn-secondary">Semua Pinjaman</a>
        </div>

        @if($activeLoans->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Belum ada pinjaman yang sedang berjalan</div>
                <p class="empty-state-desc">Pilih alat dari katalog laboratorium jika Anda membutuhkan perlengkapan praktikum atau kegiatan.</p>
                <a href="{{ route('student.loans.create') }}" class="btn btn-primary">+ Pinjam Alat Sekarang</a>
            </div>
        @else
            <div class="task-list">
                @foreach($activeLoans as $loan)
                    <div class="task-row">
                        <div class="task-main">
                            <div class="task-top">
                                @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
                                <span class="task-title">{{ $loan->purpose }}</span>
                                <span class="code-badge light">{{ $loan->loan_code }}</span>
                            </div>
                            <div class="task-equip">
                                <strong>Alat:</strong>
                                {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                            </div>
                            <div class="task-meta">
                                @if($loan->status === 'menunggu')
                                    <span>Menunggu persetujuan petugas lab &bull; Rencana ambil {{ $loan->planned_pickup_date?->format('d M Y') }}</span>
                                @elseif($loan->status === 'disetujui')
                                    <span style="color: var(--accent); font-weight: 600;">Silakan ambil alat di loket pada {{ $loan->planned_pickup_date?->format('d M Y') }}</span>
                                @elseif($loan->isOverdue())
                                    <span style="color: var(--danger-text); font-weight: 700;">Terlambat {{ $loan->currentLateDays() }} hari (batas kembali {{ $loan->due_date?->format('d M Y') }})</span>
                                @else
                                    <span>Kembalikan sebelum <strong>{{ $loan->due_date?->format('d M Y') }}</strong></span>
                                @endif
                            </div>
                        </div>
                        <div class="task-action">
                            <a href="{{ route('student.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Pintasan Alat Tersedia -->
    <section class="card" aria-labelledby="heading-siap-pinjam">
        <div class="card-header">
            <div>
                <h2 id="heading-siap-pinjam" class="card-title">Alat Siap Dipinjam</h2>
                <p class="card-subtitle">Tersedia di laboratorium hari ini.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn btn-sm btn-secondary">Katalog</a>
        </div>

        @if($availableUnits->isEmpty())
            <div class="empty-state" style="padding: 2rem 1.25rem;">
                <div class="empty-state-title">Belum ada unit tersedia saat ini</div>
                <p class="empty-state-desc" style="margin-bottom: 0;">Cek katalog untuk melihat jadwal pengembalian alat.</p>
            </div>
        @else
            <div class="compact-list">
                @foreach($availableUnits->take(5) as $unit)
                    <div class="compact-list-item">
                        <div style="min-width: 0;">
                            <a href="{{ route('catalog.show', $unit) }}" style="font-weight: 700; color: var(--text-primary); display: block;">
                                {{ $unit->name }}
                            </a>
                            <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.2rem; flex-wrap: wrap;">
                                <span class="code-badge">{{ $unit->inventory_code }}</span>
                                <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $unit->category?->name }}</span>
                            </div>
                        </div>
                        <a href="{{ route('student.loans.create', ['equipment_id' => $unit->id]) }}" class="btn btn-sm btn-secondary">Pinjam</a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
