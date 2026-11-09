@extends('layouts.app')

@section('title', 'Pengelolaan Pengembalian Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pengelolaan Pengembalian Alat</h1>
        <p class="page-description">
            Proses pengembalian sebagian maupun seluruh unit alat yang sedang dipinjam, periksa kondisi fisik unit, dan pantau keterlambatan.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.loans.index', ['status' => 'disetujui']) }}" class="btn btn-secondary">Antrean Penyerahan Alat</a>
    </div>
</div>

<!-- Filter Cepat -->
<div class="status-tabs">
    <a href="{{ route('admin.returns.index', ['filter' => 'borrowed', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['filter'] === 'borrowed' ? 'active' : '' }}">
        Semua Sedang Dipinjam
    </a>
    <a href="{{ route('admin.returns.index', ['filter' => 'overdue', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['filter'] === 'overdue' ? 'active' : '' }}">
        Khusus Terlambat (Overdue)
    </a>
</div>

<form method="GET" action="{{ route('admin.returns.index') }}" class="filter-bar">
    <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
    <div class="filter-group" style="flex: 2;">
        <label for="q" class="filter-label">Cari Kode Peminjaman / Nama Mahasiswa / NIM / Kode Unit</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Contoh: PMJ-202611-0003, Dimas, CAM-SNY-003...">
    </div>
    <div style="display: flex; gap: 0.45rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'])
            <a href="{{ route('admin.returns.index', ['filter' => $filters['filter']]) }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

<!-- Daftar Transaksi yang Sedang Dipinjam -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Transaksi Aktif yang Perlu Pengembalian</h2>
            <p class="card-subtitle">Mendukung pencatatan pengembalian bertahap (sebagian unit) maupun seluruh unit sekaligus</p>
        </div>
    </div>

    @if($activeBorrowedLoans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada transaksi peminjaman aktif pada daftar ini</div>
            <p class="empty-state-desc">Seluruh unit yang dipinjam telah dikembalikan atau tidak ada yang cocok dengan kata kunci pencarian.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Transaksi</th>
                        <th>Mahasiswa Peminjam</th>
                        <th>Progres Unit Kembali</th>
                        <th>Tanggal Serah &amp; Batas Kembali</th>
                        <th>Status Keterlambatan</th>
                        <th>Tindakan</th>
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
                                <span class="code-badge light">{{ $loan->loan_code }}</span>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem;">{{ Str::limit($loan->purpose, 38) }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $loan->user?->name }}</div>
                                <div style="font-size: 0.76rem; color: var(--text-secondary);">NIM: {{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->phone }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $returnedItems }} / {{ $totalItems }} unit kembali</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; margin-top: 0.25rem;">
                                    @foreach($loan->items as $item)
                                        <span class="code-badge {{ $item->returnRecord ? 'light' : '' }}" style="font-size: 0.7rem;" title="{{ $item->returnRecord ? 'Sudah kembali' : 'Masih dipinjam' }}">
                                            {{ $item->equipment?->inventory_code }} {{ $item->returnRecord ? '✓' : '' }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div>Diserahkan: {{ $loan->actual_handover_at?->format('d M Y') }}</div>
                                <div style="color: {{ $loan->isOverdue() ? 'var(--danger-solid)' : 'var(--text-primary)' }}; font-weight: 600;">
                                    Batas: {{ $loan->due_date?->format('d M Y') }}
                                </div>
                            </td>
                            <td>
                                @if($loan->isOverdue())
                                    <span class="badge badge-danger">Terlambat {{ $loan->currentLateDays() }} Hari</span>
                                @else
                                    <span class="badge badge-success">Dalam Batas Waktu</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-sm btn-primary">
                                    Catat Pengembalian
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

<!-- Log Catatan Pengembalian Unit Terbaru -->
<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Log Pemeriksaan Unit yang Baru Dikembalikan</h2>
            <p class="card-subtitle">10 catatan pengembalian per unit terakhir di tabel returns</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu Kembali</th>
                    <th>Kode Unit &amp; Nama Alat</th>
                    <th>Transaksi &amp; Peminjam</th>
                    <th>Kondisi Saat Kembali</th>
                    <th>Keterlambatan</th>
                    <th>Petugas Pemeriksa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentReturns as $ret)
                    <tr>
                        <td style="white-space: nowrap;">{{ $ret->returned_at?->format('d M Y, H:i') }}</td>
                        <td>
                            <span class="code-badge">{{ $ret->loanItem?->equipment?->inventory_code }}</span>
                            <span style="font-weight: 600; margin-left: 0.35rem;">{{ $ret->loanItem?->equipment?->name }}</span>
                        </td>
                        <td>
                            <a href="{{ route('admin.returns.show', $ret->loanItem?->loan_id) }}" class="code-badge light">{{ $ret->loanItem?->loan?->loan_code }}</a>
                            <span style="font-size: 0.8rem; color: var(--text-secondary); margin-left: 0.3rem;">{{ $ret->loanItem?->loan?->user?->name }}</span>
                        </td>
                        <td>
                            @include('partials.status-badge', ['type' => 'condition', 'value' => $ret->condition_on_return])
                            @if($ret->return_notes)
                                <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ $ret->return_notes }}</div>
                            @endif
                        </td>
                        <td>
                            @if($ret->late_days > 0)
                                <span class="badge badge-danger">+{{ $ret->late_days }} Hari</span>
                            @else
                                <span class="badge badge-neutral">Tepat Waktu (0 Hari)</span>
                            @endif
                        </td>
                        <td>{{ $ret->processor?->name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">Belum ada log pengembalian unit.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

