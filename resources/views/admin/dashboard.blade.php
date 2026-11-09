@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard Operasional Laboratorium</h1>
        <p class="page-description">
            Ringkasan real-time inventaris alat kampus, antrean verifikasi pengajuan, transaksi aktif, dan pemantauan keterlambatan.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">Laporan Peminjaman</a>
        <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Unit Alat</a>
    </div>
</div>

<!-- 4 Indikator Utama (Dengan Definisi Perhitungan yang Konsisten) -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-top">
            <span>1. Jumlah Unit Alat</span>
            <a href="{{ route('admin.equipment.index') }}" class="badge badge-neutral">Inventaris</a>
        </div>
        <div class="kpi-value">{{ $indicators['total_equipment'] }}</div>
        <div class="kpi-meta">
            <strong>Definisi:</strong> Seluruh unit terdaftar.<br>
            ({{ $indicators['available_equipment'] }} tersedia, {{ $indicators['maintenance_equipment'] }} perawatan, {{ $indicators['inactive_equipment'] }} nonaktif)
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>2. Pengajuan Menunggu</span>
            <a href="{{ route('admin.loans.index', ['status' => 'menunggu']) }}" class="badge badge-warning">Perlu Verifikasi</a>
        </div>
        <div class="kpi-value">{{ $indicators['pending_loans'] }}</div>
        <div class="kpi-meta">
            <strong>Definisi:</strong> Transaksi berstatus <code>menunggu</code> yang belum disetujui/ditolak dan belum mereservasi alat.
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-top">
            <span>3. Peminjaman Aktif</span>
            <a href="{{ route('admin.loans.index', ['status' => 'dipinjam']) }}" class="badge badge-info">Berlangsung</a>
        </div>
        <div class="kpi-value">{{ $indicators['active_loans'] }}</div>
        <div class="kpi-meta">
            <strong>Definisi:</strong> Transaksi yang mengikat unit (<code>disetujui</code>: {{ $indicators['approved_ready'] }} siap diambil, <code>dipinjam</code>: {{ $indicators['borrowed_now'] }} dibawa peminjam).
        </div>
    </div>

    <div class="kpi-card {{ $indicators['overdue_loans'] > 0 ? 'kpi-alert' : '' }}">
        <div class="kpi-top">
            <span>4. Peminjaman Terlambat</span>
            <a href="{{ route('admin.loans.index', ['status' => 'terlambat']) }}" class="badge {{ $indicators['overdue_loans'] > 0 ? 'badge-danger' : 'badge-success' }}">
                {{ $indicators['overdue_loans'] > 0 ? 'Tindak Lanjut' : '0 Terlambat' }}
            </a>
        </div>
        <div class="kpi-value" style="{{ $indicators['overdue_loans'] > 0 ? 'color: var(--danger-solid);' : '' }}">{{ $indicators['overdue_loans'] }}</div>
        <div class="kpi-meta">
            <strong>Definisi:</strong> Transaksi berstatus <code>dipinjam</code> dengan batas kembali &lt; hari ini ({{ now()->format('d/m/Y') }}) &amp; masih ada unit belum kembali.
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 1.5rem;">
    <!-- Antrean Pengajuan Menunggu Persetujuan -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pengajuan Menunggu Persetujuan</h2>
                <p class="card-subtitle">Tinjau dan setujui untuk mereservasi unit alat</p>
            </div>
            <a href="{{ route('admin.loans.index', ['status' => 'menunggu']) }}" class="btn btn-sm btn-secondary">Semua ({{ $indicators['pending_loans'] }})</a>
        </div>
        @if($pendingLoans->isEmpty())
            <div class="empty-state">
                <div class="empty-state-title">Tidak ada pengajuan yang menunggu</div>
                <p class="empty-state-desc">Seluruh pengajuan mahasiswa telah selesai diverifikasi.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Peminjam</th>
                            <th>Unit Diminta</th>
                            <th>Rencana Ambil</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingLoans as $loan)
                            <tr>
                                <td>
                                    <span class="code-badge light">{{ $loan->loan_code }}</span>
                                    <div style="font-weight: 600; margin-top: 0.2rem;">{{ $loan->user?->name }}</div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $loan->user?->nim_nip }}</div>
                                </td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                        @foreach($loan->items as $item)
                                            <span class="code-badge" style="font-size: 0.7rem;">{{ $item->equipment?->inventory_code }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td style="white-space: nowrap;">
                                    {{ $loan->planned_pickup_date?->format('d M Y') }}
                                </td>
                                <td>
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Proses</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Peminjaman Terlambat & Siap Diserahkan -->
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
                <p class="empty-state-desc">Seluruh peminjaman aktif masih berada dalam rentang tanggal batas pengembalian.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Peminjam</th>
                            <th>Batas Kembali</th>
                            <th>Keterlambatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($overdueLoans as $loan)
                            <tr>
                                <td>
                                    <span class="code-badge light">{{ $loan->loan_code }}</span>
                                    <div style="font-weight: 600; margin-top: 0.2rem;">{{ $loan->user?->name }}</div>
                                    <div style="font-size: 0.74rem; color: var(--text-muted);">{{ $loan->user?->phone }}</div>
                                </td>
                                <td style="white-space: nowrap; color: var(--danger-solid); font-weight: 600;">
                                    {{ $loan->due_date?->format('d M Y') }}
                                </td>
                                <td>
                                    <span class="badge badge-danger">+{{ $loan->currentLateDays() }} Hari</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-sm btn-primary">Catat Pengembalian</a>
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
                <p class="card-subtitle">Unit telah direservasi dan menunggu pengambilan fisik oleh mahasiswa</p>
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
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($readyForHandover as $loan)
                            <tr>
                                <td><span class="code-badge light">{{ $loan->loan_code }}</span></td>
                                <td>
                                    <strong>{{ $loan->user?->name }}</strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $loan->items->count() }} unit direservasi</div>
                                </td>
                                <td>{{ $loan->planned_pickup_date?->format('d M Y') }}</td>
                                <td>
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-primary">Catat Penyerahan</a>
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
                <p class="card-subtitle">Unit yang kembali dalam kondisi rusak otomatis masuk ke daftar ini</p>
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
                            <th>Tindakan Cepat</th>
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
                                    @if($unit->notes)
                                        <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ Str::limit($unit->notes, 70) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.equipment.complete-maintenance', $unit) }}" data-prevent-double-submit>
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success" data-loading-text="Memperbarui...">
                                            Selesai Perawatan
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

