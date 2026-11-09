@extends('layouts.app')

@section('title', 'Laporan Peminjaman Alat Kampus')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Peminjaman Alat Kampus</h1>
        <p class="page-description">
            Rekapitulasi transaksi peminjaman, keterlambatan, dan kondisi pengembalian unit berdasarkan rentang tanggal serta status.
        </p>
    </div>
    <div class="page-actions">
        <button type="button" onclick="window.print()" class="btn btn-secondary">
            Cetak Laporan
        </button>
        <a href="{{ route('admin.reports.csv', $filters) }}" class="btn btn-primary">
            Unduh CSV (Excel)
        </a>
    </div>
</div>

<!-- Filter Rentang Tanggal & Status -->
<form method="GET" action="{{ route('admin.reports.index') }}" class="filter-bar">
    <div class="filter-group">
        <label for="date_field" class="filter-label">Dasar Tanggal</label>
        <select id="date_field" name="date_field" class="form-control">
            <option value="requested_at" {{ $filters['date_field'] === 'requested_at' ? 'selected' : '' }}>Tanggal Pengajuan</option>
            <option value="planned_pickup_date" {{ $filters['date_field'] === 'planned_pickup_date' ? 'selected' : '' }}>Rencana Tanggal Ambil</option>
            <option value="due_date" {{ $filters['date_field'] === 'due_date' ? 'selected' : '' }}>Batas Tanggal Kembali</option>
        </select>
    </div>

    <div class="filter-group">
        <label for="start_date" class="filter-label">Dari Tanggal</label>
        <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}" class="form-control">
    </div>

    <div class="filter-group">
        <label for="end_date" class="filter-label">Sampai Tanggal</label>
        <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}" class="form-control">
    </div>

    <div class="filter-group">
        <label for="status" class="filter-label">Status Transaksi</label>
        <select id="status" name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="menunggu" {{ $filters['status'] === 'menunggu' ? 'selected' : '' }}>Menunggu Persetujuan</option>
            <option value="disetujui" {{ $filters['status'] === 'disetujui' ? 'selected' : '' }}>Disetujui (Direservasi)</option>
            <option value="dipinjam" {{ $filters['status'] === 'dipinjam' ? 'selected' : '' }}>Sedang Dipinjam</option>
            <option value="terlambat" {{ $filters['status'] === 'terlambat' ? 'selected' : '' }}>Terlambat (Overdue / Riwayat Terlambat)</option>
            <option value="dikembalikan" {{ $filters['status'] === 'dikembalikan' ? 'selected' : '' }}>Dikembalikan</option>
            <option value="ditolak" {{ $filters['status'] === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            <option value="dibatalkan" {{ $filters['status'] === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
        </select>
    </div>

    <div style="display: flex; gap: 0.45rem;">
        <button type="submit" class="btn btn-primary">Terapkan Filter</button>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">Reset</a>
    </div>
</form>

<!-- Ringkasan Statistik Periode Terpilih -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span>Total Transaksi</span>
            <span class="badge badge-neutral">Periode</span>
        </div>
        <div class="kpi-value">{{ $summary['total_loans'] }}</div>
        <div class="kpi-meta">Mencakup total {{ $summary['total_units'] }} unit alat yang diajukan</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Selesai Dikembalikan</span>
            <span class="badge badge-success">Tuntas</span>
        </div>
        <div class="kpi-value">{{ $summary['returned_loans'] }}</div>
        <div class="kpi-meta">Transaksi dengan seluruh unit telah kembali</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Transaksi Terlambat</span>
            <span class="badge {{ $summary['overdue_loans'] > 0 ? 'badge-danger' : 'badge-neutral' }}">Keterlambatan</span>
        </div>
        <div class="kpi-value">{{ $summary['overdue_loans'] }}</div>
        <div class="kpi-meta">Melewati batas kembali (aktif maupun riwayat)</div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Unit Kembali Rusak</span>
            <span class="badge {{ $summary['damaged_returns'] > 0 ? 'badge-warning' : 'badge-neutral' }}">Perawatan</span>
        </div>
        <div class="kpi-value">{{ $summary['damaged_returns'] }}</div>
        <div class="kpi-meta">Unit dikembalikan rusak ringan/berat</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Tabel Rincian Laporan Peminjaman</h2>
            <p class="card-subtitle">
                Periode: <strong>{{ $filters['start_date'] ?: 'Awal' }}</strong> s/d <strong>{{ $filters['end_date'] ?: 'Akhir' }}</strong>
            </p>
        </div>
    </div>

    @if($loans->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada data transaksi pada rentang tanggal dan status ini</div>
            <p class="empty-state-desc">Silakan perluas rentang tanggal atau pilih Semua Status untuk melihat laporan.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Tanggal</th>
                        <th>Peminjam &amp; Prodi</th>
                        <th>Keperluan</th>
                        <th>Rincian Unit &amp; Kondisi Kembali</th>
                        <th>Jadwal &amp; Keterlambatan</th>
                        <th>Status</th>
                        <th class="no-print">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td>
                                <span class="code-badge light">{{ $loan->loan_code }}</span>
                                <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.2rem;">
                                    {{ $loan->requested_at?->format('d/m/Y H:i') }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $loan->user?->name }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-secondary);">
                                    {{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->department }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500;">{{ $loan->purpose }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $loan->course_or_organization }}</div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                    @foreach($loan->items as $item)
                                        <div style="font-size: 0.78rem; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                            <span class="code-badge" style="font-size: 0.68rem;">{{ $item->equipment?->inventory_code }}</span>
                                            <span>{{ Str::limit($item->equipment?->name, 26) }}</span>
                                            @if($item->returnRecord)
                                                <span style="color: var(--text-muted);">(&rarr; {{ $item->returnRecord->conditionLabel() }})</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div style="font-size: 0.8rem;">Ambil: {{ $loan->planned_pickup_date?->format('d/m/Y') }}</div>
                                <div style="font-size: 0.8rem;">Batas: {{ $loan->due_date?->format('d/m/Y') }}</div>
                                @if($loan->currentLateDays() > 0)
                                    <span class="badge badge-danger" style="margin-top: 0.2rem;">Terlambat {{ $loan->currentLateDays() }} Hari</span>
                                @endif
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
                            </td>
                            <td class="no-print">
                                <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Buka</a>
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

