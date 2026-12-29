@extends('layouts.app')

@section('title', 'Laporan Peminjaman')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Peminjaman</h1>
        <p class="page-description">
            Rekap peminjaman, keterlambatan, dan kondisi alat yang dikembalikan sesuai rentang tanggal.
        </p>
    </div>
    <div class="page-actions">
        <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak</button>
        <a href="{{ route('admin.reports.csv', $filters) }}" class="btn btn-primary">Unduh CSV (Excel)</a>
    </div>
</div>

<form method="GET" action="{{ route('admin.reports.index') }}" class="filter-bar">
    <div class="filter-group">
        <label for="date_field" class="filter-label">Berdasarkan Tanggal</label>
        <select id="date_field" name="date_field" class="form-control">
            <option value="requested_at" {{ $filters['date_field'] === 'requested_at' ? 'selected' : '' }}>Tanggal Pengajuan</option>
            <option value="planned_pickup_date" {{ $filters['date_field'] === 'planned_pickup_date' ? 'selected' : '' }}>Tanggal Ambil</option>
            <option value="due_date" {{ $filters['date_field'] === 'due_date' ? 'selected' : '' }}>Batas Kembali</option>
        </select>
    </div>

    <div class="filter-group">
        <label for="start_date" class="filter-label">Mulai Tanggal</label>
        <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}" class="form-control">
    </div>

    <div class="filter-group">
        <label for="end_date" class="filter-label">Sampai Tanggal</label>
        <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}" class="form-control">
    </div>

    <div class="filter-group">
        <label for="status" class="filter-label">Status</label>
        <select id="status" name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="menunggu" {{ $filters['status'] === 'menunggu' ? 'selected' : '' }}>Menunggu Persetujuan</option>
            <option value="disetujui" {{ $filters['status'] === 'disetujui' ? 'selected' : '' }}>Siap Diambil</option>
            <option value="dipinjam" {{ $filters['status'] === 'dipinjam' ? 'selected' : '' }}>Sedang Dipinjam</option>
            <option value="terlambat" {{ $filters['status'] === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
            <option value="dikembalikan" {{ $filters['status'] === 'dikembalikan' ? 'selected' : '' }}>Sudah Kembali</option>
            <option value="ditolak" {{ $filters['status'] === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            <option value="dibatalkan" {{ $filters['status'] === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
        </select>
    </div>

    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primary">Tampilkan</button>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">Reset</a>
    </div>
</form>

<div class="summary-strip" aria-label="Ringkasan angka laporan">
    <div class="summary-item">
        <span class="summary-label">Total Transaksi</span>
        <span class="summary-number">{{ $summary['total_loans'] }}</span>
        <span class="summary-note">{{ $summary['total_units'] }} unit alat diajukan</span>
    </div>

    <div class="summary-item">
        <span class="summary-label">Selesai Kembali</span>
        <span class="summary-number">{{ $summary['returned_loans'] }}</span>
        <span class="summary-note">Seluruh unit telah kembali</span>
    </div>

    <div class="summary-item {{ $summary['overdue_loans'] > 0 ? 'is-urgent' : '' }}">
        <span class="summary-label">Pernah / Sedang Terlambat</span>
        <span class="summary-number">{{ $summary['overdue_loans'] }}</span>
        <span class="summary-note">Melewati batas tanggal</span>
    </div>

    <div class="summary-item">
        <span class="summary-label">Unit Kembali Rusak</span>
        <span class="summary-number">{{ $summary['damaged_returns'] }}</span>
        <span class="summary-note">Masuk daftar servis</span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Rincian Peminjaman</h2>
            <p class="card-subtitle">
                Periode: <strong>{{ $filters['start_date'] ?: 'Awal' }}</strong> sampai <strong>{{ $filters['end_date'] ?: 'Akhir' }}</strong>
            </p>
        </div>
    </div>

    @if($loans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada data pada periode ini</div>
            <p class="empty-state-desc">Perluas rentang tanggal atau pilih Semua Status untuk melihat rekap peminjaman.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Tanggal</th>
                        <th>Peminjam</th>
                        <th>Keperluan &amp; Alat</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td>
                                <span class="code-badge">{{ $loan->loan_code }}</span>
                                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.2rem;">
                                    {{ $loan->requested_at?->format('d/m/Y') }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700;">{{ $loan->user?->name }}</div>
                                <div style="font-size: 0.8rem; color: var(--text-secondary);">
                                    {{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->department }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $loan->purpose }}</div>
                                <div style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 0.2rem;">
                                    @foreach($loan->items as $item)
                                        <div>
                                            {{ $item->equipment?->name }} ({{ $item->equipment?->inventory_code }})
                                            @if($item->returnRecord)
                                                - {{ $item->returnRecord->conditionLabel() }}
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td style="white-space: nowrap; font-size: 0.84rem;">
                                <div>Ambil: {{ $loan->planned_pickup_date?->format('d/m/Y') }}</div>
                                <div>Batas: {{ $loan->due_date?->format('d/m/Y') }}</div>
                                @if($loan->currentLateDays() > 0)
                                    <span class="badge badge-danger" style="margin-top: 0.2rem;">Terlambat {{ $loan->currentLateDays() }} hari</span>
                                @endif
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
                            </td>
                            <td class="no-print">
                                <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Detail</a>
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
