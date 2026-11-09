@extends('layouts.app')

@section('title', 'Pengelolaan Pengajuan & Penyerahan Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pengelolaan Pengajuan &amp; Penyerahan Alat</h1>
        <p class="page-description">
            Verifikasi pengajuan mahasiswa, setujui atau tolak dengan alasan, serta catat penyerahan fisik unit alat yang telah disetujui.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.returns.index') }}" class="btn btn-secondary">Ke Halaman Pengembalian &rarr;</a>
    </div>
</div>

<!-- Tab Status Cepat -->
<div class="status-tabs">
    <a href="{{ route('admin.loans.index', ['q' => $filters['q']]) }}" class="status-tab {{ ! $filters['status'] ? 'active' : '' }}">
        Semua ({{ $counts['all'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'menunggu', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'menunggu' ? 'active' : '' }}">
        Menunggu ({{ $counts['menunggu'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'disetujui', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'disetujui' ? 'active' : '' }}">
        Disetujui / Siap Serah ({{ $counts['disetujui'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'dipinjam', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dipinjam' ? 'active' : '' }}">
        Sedang Dipinjam ({{ $counts['dipinjam'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'terlambat', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'terlambat' ? 'active' : '' }}">
        Terlambat ({{ $counts['terlambat'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'dikembalikan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dikembalikan' ? 'active' : '' }}">
        Dikembalikan
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'ditolak', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'ditolak' ? 'active' : '' }}">
        Ditolak
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'dibatalkan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dibatalkan' ? 'active' : '' }}">
        Dibatalkan
    </a>
</div>

<form method="GET" action="{{ route('admin.loans.index') }}" class="filter-bar">
    @if($filters['status'])
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
    @endif
    <div class="filter-group" style="flex: 2;">
        <label for="q" class="filter-label">Cari Kode Peminjaman / Nama Mahasiswa / NIM / Kode Unit</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Contoh: PMJ-202611-0001, Rizky, 230511014, CAM-SNY-001...">
    </div>
    <div style="display: flex; gap: 0.45rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'] || $filters['status'])
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card">
    @if($loans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada transaksi pengajuan yang ditemukan</div>
            <p class="empty-state-desc">Tidak ada data transaksi yang cocok dengan filter status atau pencarian Anda.</p>
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">Tampilkan Semua Transaksi</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Waktu</th>
                        <th>Mahasiswa Peminjam</th>
                        <th>Keperluan &amp; Unit</th>
                        <th>Jadwal Ambil &amp; Batas</th>
                        <th>Status Transaksi</th>
                        <th>Tindakan Spesifik</th>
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
                                <div style="font-weight: 600;">{{ $loan->user?->name }}</div>
                                <div style="font-size: 0.77rem; color: var(--text-secondary);">
                                    NIM: {{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->department }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500;">{{ Str::limit($loan->purpose, 52) }}</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.3rem;">
                                    @foreach($loan->items as $item)
                                        <span class="code-badge" style="font-size: 0.72rem;">{{ $item->equipment?->inventory_code }}</span>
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
                                @if($loan->status === \App\Models\Loan::STATUS_PENDING)
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Verifikasi Pengajuan</a>
                                @elseif($loan->status === \App\Models\Loan::STATUS_APPROVED)
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Catat Penyerahan</a>
                                @elseif($loan->status === \App\Models\Loan::STATUS_BORROWED)
                                    <div style="display: flex; gap: 0.35rem;">
                                        <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-sm btn-primary">Catat Pengembalian</a>
                                        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
                                    </div>
                                @else
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Lihat Detail</a>
                                @endif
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

