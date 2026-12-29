@extends('layouts.app')

@section('title', 'Pengembalian Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Peminjaman Alat</h1>
        <p class="page-description">
            Catat alat yang dikembalikan oleh mahasiswa dan periksa kondisi fisiknya.
        </p>
    </div>
</div>

<nav class="subnav" aria-label="Tahap Peminjaman">
    <a href="{{ route('admin.loans.index') }}" class="subnav-link">
        Permintaan &amp; Penyerahan
    </a>
    <a href="{{ route('admin.returns.index') }}" class="subnav-link active" aria-current="page">
        Pengembalian Alat
    </a>
</nav>

<div class="status-tabs" role="navigation" aria-label="Filter keterlambatan">
    <a href="{{ route('admin.returns.index', ['filter' => 'borrowed', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['filter'] === 'borrowed' ? 'active' : '' }}">
        Semua Sedang Dipinjam
    </a>
    <a href="{{ route('admin.returns.index', ['filter' => 'overdue', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['filter'] === 'overdue' ? 'active' : '' }}">
        Terlambat Kembali
    </a>
</div>

<form method="GET" action="{{ route('admin.returns.index') }}" class="filter-bar">
    <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
    <div class="filter-group" style="flex: 2;">
        <label for="q" class="filter-label">Cari mahasiswa, nama alat, atau kode peminjaman</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Ketik nama mahasiswa, NIM, nama alat, atau kode PMJ...">
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'])
            <a href="{{ route('admin.returns.index', ['filter' => $filters['filter']]) }}" class="btn btn-secondary">Hapus Filter</a>
        @endif
    </div>
</form>

<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Alat yang Masih Dibawa Peminjam</h2>
            <p class="card-subtitle">Klik Terima Kembali saat mahasiswa menyerahkan alat di loket (bisa sebagian atau sekaligus).</p>
        </div>
    </div>

    @if($activeBorrowedLoans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada alat yang menunggu pengembalian</div>
            <p class="empty-state-desc">Semua alat yang dipinjam sudah kembali atau tidak ada yang cocok dengan pencarian Anda.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mahasiswa Peminjam</th>
                        <th>Alat yang Dipinjam</th>
                        <th>Batas Kembali</th>
                        <th>Status Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($activeBorrowedLoans as $loan)
                        @php
                            $totalItems = $loan->items->count();
                            $returnedItems = $loan->items->filter(fn ($i) => $i->returnRecord !== null)->count();
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight: 700;">{{ $loan->user?->name }}</div>
                                <div style="font-size: 0.82rem; color: var(--text-secondary);">NIM {{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->phone }}</div>
                                <div style="margin-top: 0.25rem;"><span class="code-badge light">{{ $loan->loan_code }}</span></div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">
                                    {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                                </div>
                                <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.15rem;">
                                    Sudah kembali {{ $returnedItems }} dari {{ $totalItems }} unit
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div style="color: {{ $loan->isOverdue() ? 'var(--danger-text)' : 'var(--text-primary)' }}; font-weight: 700;">
                                    {{ $loan->due_date?->format('d M Y') }}
                                </div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);">
                                    Diambil: {{ $loan->actual_handover_at?->format('d M Y') }}
                                </div>
                            </td>
                            <td>
                                @if($loan->isOverdue())
                                    <span class="badge badge-danger">Terlambat {{ $loan->currentLateDays() }} hari</span>
                                @else
                                    <span class="badge badge-success">Masih Sesuai Jadwal</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-sm btn-primary">
                                    Terima Kembali
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@include('partials.pagination', ['paginator' => $activeBorrowedLoans])

<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">
        <div>
            <h2 class="card-title"> Pengembalian Terbaru</h2>
            <p class="card-subtitle">10 unit alat terakhir yang sudah diterima kembali di loket.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu Kembali</th>
                    <th>Nama &amp; Kode Alat</th>
                    <th>Peminjam</th>
                    <th>Kondisi Kembali</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentReturns as $ret)
                    <tr>
                        <td style="white-space: nowrap;">{{ $ret->returned_at?->format('d M Y, H:i') }}</td>
                        <td>
                            <div style="font-weight: 600;">{{ $ret->loanItem?->equipment?->name }}</div>
                            <span class="code-badge">{{ $ret->loanItem?->equipment?->inventory_code }}</span>
                        </td>
                        <td>
                            <div>{{ $ret->loanItem?->loan?->user?->name }}</div>
                            <a href="{{ route('admin.returns.show', $ret->loanItem?->loan_id) }}" class="code-badge light">{{ $ret->loanItem?->loan?->loan_code }}</a>
                        </td>
                        <td>
                            @include('partials.status-badge', ['type' => 'condition', 'value' => $ret->condition_on_return])
                            @if($ret->late_days > 0)
                                <span class="badge badge-danger" style="margin-left: 0.25rem;">Terlambat {{ $ret->late_days }} hari</span>
                            @endif
                        </td>
                        <td>{{ $ret->processor?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 1.75rem; color: var(--text-muted);">Belum ada catatan pengembalian alat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
