@extends('layouts.app')

@section('title', $isHistoryPage ? 'Riwayat Pinjaman Saya' : 'Pinjaman Saya')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pinjaman Saya</h1>
        <p class="page-description">
            Pantau status permintaan pinjam yang sedang berjalan maupun riwayat pinjaman yang sudah selesai.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('student.loans.create') }}" class="btn btn-primary">+ Pinjam Alat Baru</a>
    </div>
</div>

<!-- Menggabungkan Pinjaman Saya & Riwayat dalam satu halaman ber-tab -->
<nav class="subnav" aria-label="Kategori Pinjaman Saya">
    <a href="{{ route('student.loans.index') }}" class="subnav-link {{ ! $isHistoryPage ? 'active' : '' }}" @if(! $isHistoryPage) aria-current="page" @endif>
        Semua &amp; Sedang Berjalan
    </a>
    <a href="{{ route('student.loans.history') }}" class="subnav-link {{ $isHistoryPage ? 'active' : '' }}" @if($isHistoryPage) aria-current="page" @endif>
        Riwayat Selesai
    </a>
</nav>

@php
    $targetRoute = $isHistoryPage ? 'student.loans.history' : 'student.loans.index';
@endphp

<div class="status-tabs" role="navigation" aria-label="Filter status pinjaman">
    <a href="{{ route($targetRoute, ['q' => $filters['q']]) }}" class="status-tab {{ ! $filters['status'] ? 'active' : '' }}">
        Semua Status
    </a>
    @if(! $isHistoryPage)
        <a href="{{ route($targetRoute, ['status' => 'menunggu', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'menunggu' ? 'active' : '' }}">
            Menunggu Persetujuan
        </a>
        <a href="{{ route($targetRoute, ['status' => 'disetujui', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'disetujui' ? 'active' : '' }}">
            Siap Diambil
        </a>
        <a href="{{ route($targetRoute, ['status' => 'dipinjam', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dipinjam' ? 'active' : '' }}">
            Sedang Dipinjam
        </a>
    @endif
    <a href="{{ route($targetRoute, ['status' => 'dikembalikan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dikembalikan' ? 'active' : '' }}">
        Sudah Kembali
    </a>
    <a href="{{ route($targetRoute, ['status' => 'ditolak', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'ditolak' ? 'active' : '' }}">
        Ditolak
    </a>
    <a href="{{ route($targetRoute, ['status' => 'dibatalkan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dibatalkan' ? 'active' : '' }}">
        Dibatalkan
    </a>
</div>

<form method="GET" action="{{ route($targetRoute) }}" class="filter-bar">
    @if($filters['status'])
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
    @endif
    <div class="filter-group" style="flex: 2;">
        <label for="q" class="filter-label">Cari keperluan kegiatan, nama alat, atau kode pinjaman</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Ketik Praktikum, Kamera Sony, atau PMJ...">
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'] || $filters['status'])
            <a href="{{ route($targetRoute) }}" class="btn btn-secondary">Hapus Filter</a>
        @endif
    </div>
</form>

<div class="card">
    @if($loans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Belum ada data pinjaman pada daftar ini</div>
            <p class="empty-state-desc">
                Anda dapat mengajukan peminjaman baru dengan memilih alat laboratorium yang tersedia.
            </p>
            <a href="{{ route('student.loans.create') }}" class="btn btn-primary">+ Pinjam Alat Baru</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kegiatan &amp; Kode</th>
                        <th>Alat yang Dipinjam</th>
                        <th>Jadwal Pinjam</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">{{ $loan->purpose }}</div>
                                <div style="font-size: 0.82rem; color: var(--text-secondary);">
                                    {{ $loan->course_or_organization ?: '-' }}
                                </div>
                                <div style="margin-top: 0.25rem;">
                                    <span class="code-badge light">{{ $loan->loan_code }}</span>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">
                                    {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                                </div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.25rem;">
                                    @foreach($loan->items as $item)
                                        <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.86rem;">
                                <div>Ambil: <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></div>
                                <div style="color: {{ $loan->isOverdue() ? 'var(--danger-text)' : 'var(--text-secondary)' }};">
                                    Kembali: <strong>{{ $loan->due_date?->format('d M Y') }}</strong>
                                </div>
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
                                @if($loan->isOverdue())
                                    <div style="font-size: 0.8rem; color: var(--danger-text); font-weight: 700; margin-top: 0.25rem;">
                                        Terlambat {{ $loan->currentLateDays() }} hari
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    <a href="{{ route('student.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
                                    @if($loan->status === \App\Models\Loan::STATUS_PENDING)
                                        <form method="POST" action="{{ route('student.loans.cancel', $loan) }}" data-prevent-double-submit data-confirm="Batalkan permintaan {{ $loan->loan_code }}?">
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
