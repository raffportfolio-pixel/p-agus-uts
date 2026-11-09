@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Operasional Laboratorium</h1>
        <p class="page-description">
            Ringkasan inventaris alat kampus, antrean verifikasi pengajuan, transaksi aktif, dan pemantauan keterlambatan.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">Laporan Peminjaman</a>
        <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Unit Alat</a>
    </div>
</div>

<!-- 4 Indikator Utama (Sejajar & Konsisten) -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span>Jumlah Unit Alat</span>
            <a href="{{ route('admin.equipment.index') }}" style="font-size: 0.76rem; font-weight: 600;">Kelola &rarr;</a>
        </div>
        <div class="kpi-value">{{ $indicators['total_equipment'] }}</div>
        <div class="kpi-meta">
            {{ $indicators['available_equipment'] }} tersedia &bull; {{ $indicators['maintenance_equipment'] }} perawatan &bull; {{ $indicators['inactive_equipment'] }} nonaktif
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Pengajuan Menunggu</span>
            <a href="{{ route('admin.loans.index', ['status' => 'menunggu']) }}" style="font-size: 0.76rem; font-weight: 600;">Verifikasi &rarr;</a>
        </div>
        <div class="kpi-value">{{ $indicators['pending_loans'] }}</div>
        <div class="kpi-meta">
            Transaksi berstatus menunggu persetujuan
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>Peminjaman Aktif</span>
            <a href="{{ route('admin.loans.index', ['status' => 'dipinjam']) }}" style="font-size: 0.76rem; font-weight: 600;">Detail &rarr;</a>
        </div>
        <div class="kpi-value">{{ $indicators['active_loans'] }}</div>
        <div class="kpi-meta">
            {{ $indicators['approved_ready'] }} disetujui (siap ambil) &bull; {{ $indicators['borrowed_now'] }} sedang dipinjam
        </div>
    </div>

    <div class="kpi-card {{ $indicators['overdue_loans'] > 0 ? 'kpi-alert' : '' }}">
        <div class="kpi-top">
            <span>Peminjaman Terlambat</span>
            <a href="{{ route('admin.loans.index', ['status' => 'terlambat']) }}" style="font-size: 0.76rem; font-weight: 600; color: {{ $indicators['overdue_loans'] > 0 ? 'var(--danger-solid)' : 'var(--accent)' }};">Tindak Lanjut &rarr;</a>
        </div>
        <div class="kpi-value" style="{{ $indicators['overdue_loans'] > 0 ? 'color: var(--danger-solid);' : '' }}">{{ $indicators['overdue_loans'] }}</div>
        <div class="kpi-meta">
            Melewati batas kembali &amp; unit belum kembali
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 1.25rem;">
    <!-- Antrean Pengajuan Menunggu Persetujuan -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengajuan Menunggu Persetujuan</h2>
                <p class="card-subtitle">Tinjau pengajuan untuk mereservasi unit alat</p>
            </div>
            <a href="{{ route('admin.loans.index', ['status' => 'menunggu']) }}" class="btn btn-sm btn-secondary">Semua ({{ $indicators['pending_loans'] }})</a>
        </div>
        @if($pendingLoans->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Tidak ada pengajuan menunggu</div>
                <p class="empty-state-desc">Seluruh pengajuan mahasiswa telah diverifikasi.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Peminjam</th>
                            <th>Unit Diminta</th>
                            <th>Rencana Ambil</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingLoans as $loan)
                            <tr>
                                <td>
                                    <span class="code-badge">{{ $loan->loan_code }}</span>
                                    <div style="font-weight: 600; margin-top: 0.2rem;">{{ $loan->user?->name }}</div>
                                </td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                        @foreach($loan->items as $item)
                                            <span class="code-badge light">{{ $item->equipment?->inventory_code }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    {{ $loan->planned_pickup_date?->format('d M Y') }}
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Proses</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Peminjaman Terlambat -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Peminjaman Terlambat (Overdue)</h2>
                <p class="card-subtitle">Transaksi melewati batas tanggal pengembalian</p>
            </div>
            <a href="{{ route('admin.returns.index', ['filter' => 'overdue']) }}" class="btn btn-sm btn-secondary">Kelola Pengembalian</a>
        </div>
        @if($overdueLoans->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Tidak ada peminjaman yang terlambat</div>
                <p class="empty-state-desc">Seluruh peminjaman aktif masih berada dalam batas waktu.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Peminjam</th>
                            <th>Batas Kembali</th>
                            <th>Keterlambatan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overdueLoans as $loan)
                            <tr>
                                <td>
                                    <span class="code-badge">{{ $loan->loan_code }}</span>
                                    <div style="font-weight: 600; margin-top: 0.2rem;">{{ $loan->user?->name }}</div>
                                </td>
                                <td style="white-space: nowrap; color: var(--danger-solid); font-weight: 600;">
                                    {{ $loan->due_date?->format('d M Y') }}
                                </td>
                                <td>
                                    <span class="badge badge-danger">+{{ $loan->currentLateDays() }} Hari</span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-sm btn-primary">Catat Kembali</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="grid-2">
    <!-- Transaksi Disetujui Siap Diserahkan -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Siap Diserahkan (Status: Disetujui)</h2>
                <p class="card-subtitle">Unit telah direservasi dan menunggu pengambilan fisik</p>
            </div>
            <a href="{{ route('admin.loans.index', ['status' => 'disetujui']) }}" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>
        @if($readyForHandover->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Tidak ada antrean penyerahan alat</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Mahasiswa</th>
                            <th>Jadwal Ambil</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($readyForHandover as $loan)
                            <tr>
                                <td><span class="code-badge">{{ $loan->loan_code }}</span></td>
                                <td>
                                    <strong>{{ $loan->user?->name }}</strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $loan->items->count() }} unit direservasi</div>
                                </td>
                                <td>{{ $loan->planned_pickup_date?->format('d M Y') }}</td>
                                <td style="text-align: right;">
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-secondary">Catat Serah</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Unit Dalam Perawatan -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Unit Alat Dalam Perawatan</h2>
                <p class="card-subtitle">Unit yang kembali dalam kondisi rusak otomatis masuk daftar ini</p>
            </div>
            <a href="{{ route('admin.equipment.index', ['status' => 'perawatan']) }}" class="btn btn-sm btn-secondary">Semua</a>
        </div>
        @if($maintenanceUnits->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Tidak ada unit dalam perawatan</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode Unit</th>
                            <th>Nama Alat &amp; Kondisi</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($maintenanceUnits as $unit)
                            <tr>
                                <td><span class="code-badge">{{ $unit->inventory_code }}</span></td>
                                <td>
                                    <div style="font-weight: 600;">{{ $unit->name }}</div>
                                    <div style="margin-top: 0.2rem;">
                                        @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <form method="POST" action="{{ route('admin.equipment.complete-maintenance', $unit) }}" data-prevent-double-submit>
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-secondary" data-loading-text="Memperbarui...">
                                            Selesai Rawat
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
