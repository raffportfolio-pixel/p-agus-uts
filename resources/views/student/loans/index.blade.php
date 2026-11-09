@extends('layouts.app')

@section('title', $isHistoryPage ? 'Riwayat Peminjaman Mahasiswa' : 'Daftar Peminjaman Saya')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $isHistoryPage ? 'Riwayat Peminjaman Selesai & Dibatalkan' : 'Daftar Pengajuan & Peminjaman Saya' }}</h1>
        <p class="page-description">
            {{ $isHistoryPage
                ? 'Arsip transaksi peminjaman Anda yang telah selesai dikembalikan, ditolak, atau dibatalkan.'
                : 'Daftar seluruh transaksi pengajuan dan peminjaman alat atas nama akun Anda.' }}
        </p>
    </div>
    <div class="page-actions">
        @if($isHistoryPage)
            <a href="{{ route('student.loans.index') }}" class="btn btn-secondary">Lihat Semua Transaksi</a>
        @else
            <a href="{{ route('student.loans.history') }}" class="btn btn-secondary">Lihat Arsip Riwayat</a>
        @endif
        <a href="{{ route('student.loans.create') }}" class="btn btn-primary">
            + Ajukan Peminjaman
        </a>
    </div>
</div>

<!-- Tab Filter Status Cepat -->
@php
    $targetRoute = $isHistoryPage ? 'student.loans.history' : 'student.loans.index';
@endphp
<div class="status-tabs">
    <a href="{{ route($targetRoute, ['q' => $filters['q']]) }}" class="status-tab {{ ! $filters['status'] ? 'active' : '' }}">
        Semua Status
    </a>
    @if(! $isHistoryPage)
        <a href="{{ route($targetRoute, ['status' => 'menunggu', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'menunggu' ? 'active' : '' }}">
            Menunggu Persetujuan
        </a>
        <a href="{{ route($targetRoute, ['status' => 'disetujui', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'disetujui' ? 'active' : '' }}">
            Disetujui (Siap Diambil)
        </a>
        <a href="{{ route($targetRoute, ['status' => 'dipinjam', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dipinjam' ? 'active' : '' }}">
            Sedang Dipinjam
        </a>
    @endif
    <a href="{{ route($targetRoute, ['status' => 'dikembalikan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dikembalikan' ? 'active' : '' }}">
        Dikembalikan
    </a>
    <a href="{{ route($targetRoute, ['status' => 'ditolak', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'ditolak' ? 'active' : '' }}">
        Ditolak
    </a>
    <a href="{{ route($targetRoute, ['status' => 'dibatalkan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dibatalkan' ? 'active' : '' }}">
        Dibatalkan
    </a>
</div>

<!-- Bar Pencarian -->
<form method="GET" action="{{ route($targetRoute) }}" class="filter-bar">
    @if($filters['status'])
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
    @endif
    <div class="filter-group" style="flex: 2;">
        <label for="q" class="filter-label">Cari Kode Peminjaman / Keperluan / Kode Unit Alat</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Contoh: PMJ-202611-0001, Praktikum, CAM-SNY-001...">
    </div>
    <div style="display: flex; gap: 0.45rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'] || $filters['status'])
            <a href="{{ route($targetRoute) }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card">
    @if($loans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada transaksi peminjaman yang ditemukan</div>
            <p class="empty-state-desc">
                Belum ada data transaksi yang sesuai dengan filter saat ini. Anda dapat membuat pengajuan baru dari katalog alat.
            </p>
            <a href="{{ route('student.loans.create') }}" class="btn btn-primary">Ajukan Peminjaman Alat</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Tanggal Pengajuan</th>
                        <th>Keperluan Kegiatan</th>
                        <th>Daftar Unit Alat</th>
                        <th>Rencana Ambil &amp; Batas Kembali</th>
                        <th>Status Transaksi</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td>
                                <span class="code-badge light">{{ $loan->loan_code }}</span>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                    {{ $loan->requested_at?->format('d M Y, H:i') }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--text-primary);">{{ $loan->purpose }}</div>
                                <div style="font-size: 0.78rem; color: var(--text-secondary);">
                                    {{ $loan->course_or_organization ?: '-' }}
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                    @foreach($loan->items as $item)
                                        <span class="code-badge" title="{{ $item->equipment?->name }}">{{ $item->equipment?->inventory_code }}</span>
                                    @endforeach
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem;">
                                    Total {{ $loan->items->count() }} unit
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
                                    <div style="font-size: 0.75rem; color: var(--danger-solid); font-weight: 600; margin-top: 0.2rem;">
                                        Terlambat {{ $loan->currentLateDays() }} hari
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.4rem;">
                                    <a href="{{ route('student.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Lihat Detail</a>
                                    @if($loan->status === \App\Models\Loan::STATUS_PENDING)
                                        <form method="POST" action="{{ route('student.loans.cancel', $loan) }}" data-prevent-double-submit data-confirm="Apakah Anda yakin ingin membatalkan pengajuan {{ $loan->loan_code }}?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-danger-outline" data-loading-text="Membatalkan...">Batalkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@include('partials.pagination', ['paginator' => $loans])
@endsection

