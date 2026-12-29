@extends('layouts.app')

@section('title', 'Daftar Peminjaman Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Peminjaman Alat</h1>
        <p class="page-description">
            Setujui permintaan baru, serahkan alat saat mahasiswa datang, atau catat pengembalian alat.
        </p>
    </div>
</div>

<!-- Sub-navigasi yang menggabungkan Pengajuan & Pengembalian dalam satu menu -->
<nav class="subnav" aria-label="Tahap Peminjaman">
    <a href="{{ route('admin.loans.index') }}" class="subnav-link active" aria-current="page">
        Permintaan &amp; Penyerahan
    </a>
    <a href="{{ route('admin.returns.index') }}" class="subnav-link">
        Pengembalian Alat ({{ $counts['dipinjam'] }})
    </a>
</nav>

<div class="status-tabs" role="navigation" aria-label="Filter status peminjaman">
    <a href="{{ route('admin.loans.index', ['q' => $filters['q']]) }}" class="status-tab {{ ! $filters['status'] ? 'active' : '' }}">
        Semua ({{ $counts['all'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'menunggu', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'menunggu' ? 'active' : '' }}">
        Perlu Disetujui ({{ $counts['menunggu'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'disetujui', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'disetujui' ? 'active' : '' }}">
        Siap Diambil ({{ $counts['disetujui'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'dipinjam', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dipinjam' ? 'active' : '' }}">
        Sedang Dipinjam ({{ $counts['dipinjam'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'terlambat', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'terlambat' ? 'active' : '' }}">
        Terlambat ({{ $counts['terlambat'] }})
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'dikembalikan', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'dikembalikan' ? 'active' : '' }}">
        Sudah Kembali
    </a>
    <a href="{{ route('admin.loans.index', ['status' => 'ditolak', 'q' => $filters['q']]) }}" class="status-tab {{ $filters['status'] === 'ditolak' ? 'active' : '' }}">
        Ditolak
    </a>
</div>

<form method="GET" action="{{ route('admin.loans.index') }}" class="filter-bar">
    @if($filters['status'])
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
    @endif
    <div class="filter-group" style="flex: 2;">
        <label for="q" class="filter-label">Cari mahasiswa, nama alat, atau kode peminjaman</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Ketik nama peminjam, NIM, Sony, atau kode PMJ...">
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'] || $filters['status'])
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">Hapus Filter</a>
        @endif
    </div>
</form>

<div class="card">
    @if($loans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada peminjaman yang cocok</div>
            <p class="empty-state-desc">Ubah kata kunci pencarian atau pilih tab Semua untuk menampilkan seluruh data.</p>
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">Tampilkan Semua</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th>Alat &amp; Keperluan</th>
                        <th>Jadwal Pinjam</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">{{ $loan->user?->name }}</div>
                                <div style="font-size: 0.82rem; color: var(--text-secondary);">
                                    {{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->department }}
                                </div>
                                <div style="margin-top: 0.25rem;">
                                    <span class="code-badge light">{{ $loan->loan_code }}</span>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">
                                    {{ $loan->items->map(fn ($i) => $i->equipment?->name)->filter()->join(', ') }}
                                </div>
                                <div style="font-size: 0.83rem; color: var(--text-secondary); margin-top: 0.15rem;">
                                    Keperluan: {{ Str::limit($loan->purpose, 55) }}
                                </div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; margin-top: 0.3rem;">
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
                                        Lewat {{ $loan->currentLateDays() }} hari
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($loan->status === \App\Models\Loan::STATUS_PENDING)
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Tinjau</a>
                                @elseif($loan->status === \App\Models\Loan::STATUS_APPROVED)
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Serahkan Alat</a>
                                @elseif($loan->status === \App\Models\Loan::STATUS_BORROWED)
                                    <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                                        <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-sm btn-primary">Terima Kembali</a>
                                        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
                                    </div>
                                @else
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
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
