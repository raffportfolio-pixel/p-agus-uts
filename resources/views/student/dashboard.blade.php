@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Mahasiswa</h1>
        <p class="page-description">
            Selamat datang, <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->nim_nip }} &bull; {{ auth()->user()->department }}). Pantau status pengajuan dan jadwal pengembalian alat Anda.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Lihat Katalog Alat</a>
        <a href="{{ route('student.loans.create') }}" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Ajukan Peminjaman Baru
        </a>
    </div>
</div>

<!-- Ringkasan Status Mahasiswa -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span>Pengajuan Menunggu</span>
            <span class="badge badge-warning">Verifikasi</span>
        </div>
        <div class="kpi-value">{{ $stats['pending'] }}</div>
        <div class="kpi-meta">Menunggu persetujuan petugas laboratorium</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Peminjaman Aktif</span>
            <span class="badge badge-info">Berjalan</span>
        </div>
        <div class="kpi-value">{{ $stats['active'] }}</div>
        <div class="kpi-meta">Transaksi disetujui (siap diambil) atau sedang dipinjam</div>
    </div>

    <div class="kpi-card {{ $stats['overdue'] > 0 ? 'kpi-alert' : '' }}">
        <div class="kpi-top">
            <span>Peminjaman Terlambat</span>
            <span class="badge {{ $stats['overdue'] > 0 ? 'badge-danger' : 'badge-neutral' }}">{{ $stats['overdue'] > 0 ? 'Perlu Dikembalikan' : 'Aman' }}</span>
        </div>
        <div class="kpi-value" style="{{ $stats['overdue'] > 0 ? 'color: var(--danger-solid);' : '' }}">{{ $stats['overdue'] }}</div>
        <div class="kpi-meta">Melewati batas tanggal pengembalian</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Selesai Dikembalikan</span>
            <span class="badge badge-success">Riwayat</span>
        </div>
        <div class="kpi-value">{{ $stats['completed'] }}</div>
        <div class="kpi-meta">Transaksi yang telah selesai seluruhnya</div>
    </div>
</div>

<div class="grid-sidebar">
    <!-- Tabel Pengajuan & Peminjaman Aktif -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengajuan &amp; Peminjaman Berjalan</h2>
                <p class="card-subtitle">Daftar transaksi yang sedang menunggu persetujuan, siap diambil, atau sedang Anda pinjam</p>
            </div>
            <a href="{{ route('student.loans.index') }}" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>

        @if($activeLoans->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Belum ada pengajuan atau peminjaman aktif</div>
                <p class="empty-state-desc">Anda dapat memilih satu atau beberapa unit alat dari katalog untuk diajukan peminjamannya.</p>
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
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeLoans as $loan)
                            <tr>
                                <td>
                                    <span class="code-badge light">{{ $loan->loan_code }}</span>
                                    <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        Diajukan {{ $loan->requested_at?->format('d M Y') }}
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: var(--text-primary);">{{ $loan->purpose }}</div>
                                    <div style="display: flex; gap: 0.3rem; flex-wrap: wrap; margin-top: 0.3rem;">
                                        @foreach($loan->items as $item)
                                            <span class="code-badge" style="font-size: 0.7rem;">{{ $item->equipment?->inventory_code }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <div>Ambil: <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></div>
                                    <div style="color: {{ $loan->isOverdue() ? 'var(--danger-solid)' : 'var(--text-secondary)' }};">
                                        Batas: <strong>{{ $loan->due_date?->format('d M Y') }}</strong>
                                    </div>
                                </td>
                                <td>
                                    @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
                                    @if($loan->isOverdue())
                                        <div style="font-size: 0.74rem; color: var(--danger-solid); font-weight: 600; margin-top: 0.2rem;">
                                            Terlambat {{ $loan->currentLateDays() }} hari
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('student.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Unit Tersedia Cepat -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Unit Siap Dipinjam</h2>
                <p class="card-subtitle">Pilih cepat dari katalog laboratorium</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn btn-sm btn-secondary">Katalog</a>
        </div>
        <div class="card-body" style="display: flex; flex-direction: column; gap: 0.65rem;">
            @foreach($availableUnits as $unit)
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; padding: 0.65rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm);">
                    <div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <span class="code-badge">{{ $unit->inventory_code }}</span>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">{{ $unit->category?->name }}</span>
                        </div>
                        <div style="font-size: 0.86rem; font-weight: 600; margin-top: 0.25rem;">
                            <a href="{{ route('catalog.show', $unit) }}" style="color: var(--text-primary);">{{ $unit->name }}</a>
                        </div>
                    </div>
                    <a href="{{ route('student.loans.create', ['equipment_id' => $unit->id]) }}" class="btn btn-sm btn-primary">Pinjam</a>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

