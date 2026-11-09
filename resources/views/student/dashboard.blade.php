@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Mahasiswa</h1>
        <p class="page-description">
            {{ auth()->user()->name }} &bull; NIM {{ auth()->user()->nim_nip }} &bull; {{ auth()->user()->department }}
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Katalog Alat</a>
        <a href="{{ route('student.loans.create') }}" class="btn btn-primary">+ Ajukan Peminjaman</a>
    </div>
</div>

<!-- Ringkasan Status Mahasiswa (4 Kartu Sejajar & Bersih) -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span>Pengajuan Menunggu</span>
        </div>
        <div class="kpi-value">{{ $stats['pending'] }}</div>
        <div class="kpi-meta">Menunggu verifikasi petugas lab</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Peminjaman Aktif</span>
        </div>
        <div class="kpi-value">{{ $stats['active'] }}</div>
        <div class="kpi-meta">Siap diambil atau sedang dipinjam</div>
    </div>

    <div class="kpi-card {{ $stats['overdue'] > 0 ? 'kpi-alert' : '' }}">
        <div class="kpi-top">
            <span>Peminjaman Terlambat</span>
        </div>
        <div class="kpi-value" style="{{ $stats['overdue'] > 0 ? 'color: var(--danger-solid);' : '' }}">{{ $stats['overdue'] }}</div>
        <div class="kpi-meta">Melewati batas tanggal kembali</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Selesai Dikembalikan</span>
        </div>
        <div class="kpi-value">{{ $stats['completed'] }}</div>
        <div class="kpi-meta">Total riwayat transaksi selesai</div>
    </div>
</div>

<div class="grid-sidebar">
    <!-- Tabel Pengajuan & Peminjaman Aktif -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengajuan &amp; Peminjaman Berjalan</h2>
                <p class="card-subtitle">Transaksi yang sedang menunggu persetujuan, siap diambil, atau sedang Anda pinjam</p>
            </div>
            <a href="{{ route('student.loans.index') }}" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>

        @if($activeLoans->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Belum ada pengajuan atau peminjaman aktif</div>
                <p class="empty-state-desc">Pilih unit alat dari katalog laboratorium untuk membuat pengajuan baru.</p>
                <a href="{{ route('student.loans.create') }}" class="btn btn-primary">Ajukan Peminjaman Alat</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Keperluan &amp; Unit</th>
                            <th>Jadwal Pinjam</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeLoans as $loan)
                            <tr>
                                <td>
                                    <span class="code-badge">{{ $loan->loan_code }}</span>
                                    <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        {{ $loan->requested_at?->format('d M Y') }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-primary);">{{ $loan->purpose }}</div>
                                    <div style="display: flex; gap: 0.3rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                        @foreach($loan->items as $item)
                                            <span class="code-badge light">{{ $item->equipment?->inventory_code }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="white-space: nowrap; font-size: 0.82rem;">
                                    <div>Ambil: <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></div>
                                    <div style="color: {{ $loan->isOverdue() ? 'var(--danger-solid)' : 'var(--text-secondary)' }};">
                                        Batas: <strong>{{ $loan->due_date?->format('d M Y') }}</strong>
                                    </div>
                                </td>
                                <td>
                                    @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
                                    @if($loan->isOverdue())
                                        <div style="font-size: 0.73rem; color: var(--danger-solid); font-weight: 600; margin-top: 0.2rem;">
                                            Terlambat {{ $loan->currentLateDays() }} hari
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('student.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Unit Tersedia Cepat (Daftar Bersih dengan Pembatas Halus) -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Unit Siap Dipinjam</h2>
                <p class="card-subtitle">Pintasan unit berstatus tersedia</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn btn-sm btn-secondary">Katalog</a>
        </div>
        <div class="compact-list">
            @foreach($availableUnits->take(5) as $unit)
                <div class="compact-list-item">
                    <div style="min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                            <span class="code-badge">{{ $unit->inventory_code }}</span>
                            <span style="font-size: 0.74rem; color: var(--text-muted);">{{ $unit->category?->name }}</span>
                        </div>
                        <div style="font-size: 0.85rem; font-weight: 600; margin-top: 0.25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <a href="{{ route('catalog.show', $unit) }}" style="color: var(--text-primary);">{{ $unit->name }}</a>
                        </div>
                    </div>
                    <a href="{{ route('student.loans.create', ['equipment_id' => $unit->id]) }}" class="btn btn-sm btn-secondary">Pilih</a>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
