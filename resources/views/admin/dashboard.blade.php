@extends('layouts.app')

@section('title', 'Beranda Admin')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Beranda Petugas Laboratorium</h1>
        <p class="page-description">
            Pantau dan proses permintaan pinjam, pengambilan alat, serta pengembalian yang jatuh tempo di satu tempat.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Alat Baru</a>
    </div>
</div>

<!-- 1 Baris Ringkasan Status (Menggantikan 4 Kotak Bertautan yang Ramai) -->
<div class="summary-strip" aria-label="Ringkasan peminjaman hari ini">
    <a href="{{ route('admin.loans.index', ['status' => 'menunggu']) }}" class="summary-item">
        <span class="summary-label">Perlu Disetujui</span>
        <span class="summary-number">{{ $indicators['pending_loans'] }}</span>
        <span class="summary-note">Permintaan baru mahasiswa</span>
    </a>

    <a href="{{ route('admin.loans.index', ['status' => 'disetujui']) }}" class="summary-item">
        <span class="summary-label">Siap Diambil</span>
        <span class="summary-number">{{ $indicators['approved_ready'] }}</span>
        <span class="summary-note">Menunggu mahasiswa ke loket</span>
    </a>

    <a href="{{ route('admin.returns.index') }}" class="summary-item">
        <span class="summary-label">Sedang Dipinjam</span>
        <span class="summary-number">{{ $indicators['borrowed_now'] }}</span>
        <span class="summary-note">Alat sedang dibawa peminjam</span>
    </a>

    <a href="{{ route('admin.returns.index', ['filter' => 'overdue']) }}" class="summary-item {{ $indicators['overdue_loans'] > 0 ? 'is-urgent' : '' }}">
        <span class="summary-label">Terlambat Kembali</span>
        <span class="summary-number">{{ $indicators['overdue_loans'] }}</span>
        <span class="summary-note">{{ $indicators['overdue_loans'] > 0 ? 'Segera catat pengembalian' : 'Tidak ada keterlambatan' }}</span>
    </a>
</div>

@php
    $hasAnyTask = $overdueLoans->isNotEmpty() || $pendingLoans->isNotEmpty() || $readyForHandover->isNotEmpty();
@endphp

<!-- Fokus Utama: Daftar Tugas Prioritas (1 Daftar Berurutan, Nama Alat Jelas, 1 Tombol Aksi) -->
<section class="card" style="margin-bottom: 1.5rem;" aria-labelledby="heading-tugas">
    <div class="card-header">
        <div>
            <h2 id="heading-tugas" class="card-title">Tugas yang Perlu Diproses</h2>
            <p class="card-subtitle">Diurutkan dari yang paling mendesak: keterlambatan, permintaan baru, lalu penyerahan alat.</p>
        </div>
        <a href="{{ route('admin.loans.index') }}" class="btn btn-sm btn-secondary">Semua Peminjaman</a>
    </div>

    @if(! $hasAnyTask)
        <div class="empty-state">
            <div class="empty-state-title">Semua tugas hari ini sudah beres</div>
            <p class="empty-state-desc">Tidak ada pengembalian terlambat, permintaan baru, atau antrean pengambilan alat saat ini.</p>
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">Lihat Riwayat Peminjaman</a>
        </div>
    @else
        <div class="task-list">
            @foreach($overdueLoans as $loan)
                <div class="task-row">
                    <div class="task-main">
                        <div class="task-top">
                            <span class="badge badge-danger">Terlambat {{ $loan->currentLateDays() }} hari</span>
                            <span class="task-title">{{ $loan->user?->name }}</span>
                            <span class="code-badge light">{{ $loan->loan_code }}</span>
                        </div>
                        <div class="task-equip">
                            <strong>Alat:</strong>
                            {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                        </div>
                        <div class="task-meta">
                            <span style="color: var(--danger-text); font-weight: 600;">Batas kembali: {{ $loan->due_date?->format('d M Y') }}</span>
                            <span>&bull;</span>
                            <span>{{ $loan->items->count() }} unit</span>
                        </div>
                    </div>
                    <div class="task-action">
                        <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-primary">Terima Kembali</a>
                    </div>
                </div>
            @endforeach

            @foreach($pendingLoans as $loan)
                <div class="task-row">
                    <div class="task-main">
                        <div class="task-top">
                            <span class="badge badge-warning">Perlu Disetujui</span>
                            <span class="task-title">{{ $loan->user?->name }}</span>
                            <span class="code-badge light">{{ $loan->loan_code }}</span>
                        </div>
                        <div class="task-equip">
                            <strong>Meminta:</strong>
                            {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                        </div>
                        <div class="task-meta">
                            <span>Keperluan: {{ $loan->purpose }}</span>
                            <span>&bull;</span>
                            <span>Rencana ambil: <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></span>
                        </div>
                    </div>
                    <div class="task-action">
                        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-primary">Tinjau &amp; Setujui</a>
                    </div>
                </div>
            @endforeach

            @foreach($readyForHandover as $loan)
                <div class="task-row">
                    <div class="task-main">
                        <div class="task-top">
                            <span class="badge badge-info">Siap Diambil</span>
                            <span class="task-title">{{ $loan->user?->name }}</span>
                            <span class="code-badge light">{{ $loan->loan_code }}</span>
                        </div>
                        <div class="task-equip">
                            <strong>Disiapkan:</strong>
                            {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                        </div>
                        <div class="task-meta">
                            <span>Jadwal ambil: <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></span>
                            <span>&bull;</span>
                            <span>{{ $loan->items->count() }} unit dipesan</span>
                        </div>
                    </div>
                    <div class="task-action">
                        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-secondary">Serahkan Alat</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

<!-- Bagian Bawah Asimetris (RHYTHM 2): Alat Diservis & Ringkasan Gudang -->
<div class="grid-asymmetric">
    <section class="card" aria-labelledby="heading-servis">
        <div class="card-header">
            <div>
                <h2 id="heading-servis" class="card-title">Alat Sedang Diservis ({{ $indicators['maintenance_equipment'] }})</h2>
                <p class="card-subtitle">Alat yang dikembalikan rusak otomatis masuk ke daftar ini.</p>
            </div>
            <a href="{{ route('admin.equipment.index', ['status' => 'perawatan']) }}" class="btn btn-sm btn-secondary">Lihat Inventaris</a>
        </div>

        @if($maintenanceUnits->isEmpty())
            <div class="empty-state" style="padding: 2rem 1.25rem;">
                <div class="empty-state-title">Tidak ada alat yang sedang diservis</div>
                <p class="empty-state-desc" style="margin-bottom: 0;">Seluruh unit aktif siap digunakan oleh mahasiswa.</p>
            </div>
        @else
            <div class="compact-list">
                @foreach($maintenanceUnits as $unit)
                    <div class="compact-list-item">
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; color: var(--text-primary);">{{ $unit->name }}</div>
                            <div style="display: flex; align-items: center; gap: 0.45rem; margin-top: 0.25rem; flex-wrap: wrap;">
                                <span class="code-badge">{{ $unit->inventory_code }}</span>
                                @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                            </div>
                        </div>
                        <form method="POST" action="{{ route('admin.equipment.complete-maintenance', $unit) }}" data-prevent-double-submit>
                            @csrf
                            <button type="submit" class="btn btn-sm btn-secondary" data-loading-text="Menyimpan...">
                                Selesai Servis
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card" aria-labelledby="heading-gudang">
        <div class="card-header">
            <div>
                <h2 id="heading-gudang" class="card-title">Kondisi Inventaris</h2>
                <p class="card-subtitle">Total {{ $indicators['total_equipment'] }} unit terdaftar di laboratorium.</p>
            </div>
        </div>
        <div class="compact-list">
            <div class="compact-list-item">
                <span>Siap Dipinjam</span>
                <strong style="color: var(--success-text);">{{ $indicators['available_equipment'] }} unit</strong>
            </div>
            <div class="compact-list-item">
                <span>Sedang Dipinjam / Dipesan</span>
                <strong>{{ max(0, $indicators['total_equipment'] - $indicators['available_equipment'] - $indicators['maintenance_equipment'] - $indicators['inactive_equipment']) }} unit</strong>
            </div>
            <div class="compact-list-item">
                <span>Sedang Diservis</span>
                <strong>{{ $indicators['maintenance_equipment'] }} unit</strong>
            </div>
            <div class="compact-list-item">
                <span>Nonaktif / Diarsipkan</span>
                <strong>{{ $indicators['inactive_equipment'] }} unit</strong>
            </div>
        </div>
        <div class="card-footer" style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <a href="{{ route('admin.equipment.index') }}" class="btn btn-sm btn-secondary">Kelola Alat</a>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-secondary">Buka Laporan</a>
        </div>
    </section>
</div>
@endsection
