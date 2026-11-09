@extends('layouts.app')

@section('title', 'Detail Peminjaman ' . $loan->loan_code)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('student.loans.index') }}">Peminjaman Saya</a>
    <span>/</span>
    <span>{{ $loan->loan_code }}</span>
</div>

<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
            <span class="code-badge">{{ $loan->loan_code }}</span>
            @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
            @if($loan->isOverdue())
                <span class="badge badge-danger">Keterlambatan Aktif: {{ $loan->currentLateDays() }} Hari</span>
            @endif
        </div>
        <h1 class="page-title">{{ $loan->purpose }}</h1>
        <p class="page-description">
            Diajukan pada {{ $loan->requested_at?->format('d M Y, H:i') }} WIB &bull; {{ $loan->course_or_organization }}
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('student.loans.index') }}" class="btn btn-secondary">&larr; Kembali ke Daftar</a>
    </div>
</div>

@if($loan->status === \App\Models\Loan::STATUS_REJECTED && $loan->rejection_reason)
    <div class="alert alert-danger">
        <div>
            <strong>Alasan Penolakan Pengajuan:</strong><br>
            {{ $loan->rejection_reason }}
        </div>
    </div>
@endif

@if($loan->status === \App\Models\Loan::STATUS_CANCELLED && $loan->cancellation_reason)
    <div class="alert alert-warning">
        <div>
            <strong>Catatan Pembatalan:</strong><br>
            {{ $loan->cancellation_reason }}
        </div>
    </div>
@endif

@if($loan->admin_notes)
    <div class="alert alert-info">
        <div>
            <strong>Catatan Petugas Laboratorium:</strong><br>
            {{ $loan->admin_notes }}
        </div>
    </div>
@endif

<div class="grid-sidebar">
    <!-- Daftar Unit Alat dalam Transaksi -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Unit Alat yang Dipinjam ({{ $loan->items->count() }} Unit)</h2>
                <p class="card-subtitle">Status penyerahan dan catatan pengembalian per unit inventaris</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Unit</th>
                        <th>Nama Alat &amp; Kategori</th>
                        <th>Kondisi Saat Diserahkan</th>
                        <th>Status &amp; Kondisi Pengembalian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loan->items as $item)
                        <tr>
                            <td>
                                <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                            </td>
                            <td>
                                <div style="font-weight: 600;">
                                    <a href="{{ route('catalog.show', $item->equipment) }}">{{ $item->equipment?->name }}</a>
                                </div>
                                <div style="font-size: 0.76rem; color: var(--text-muted);">
                                    {{ $item->equipment?->category?->name }} &bull; {{ $item->equipment?->location }}
                                </div>
                            </td>
                            <td>
                                @if($item->condition_on_handover)
                                    @include('partials.status-badge', ['type' => 'condition', 'value' => $item->condition_on_handover])
                                    @if($item->handover_notes)
                                        <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                            {{ $item->handover_notes }}
                                        </div>
                                    @endif
                                @else
                                    <span style="color: var(--text-muted); font-size: 0.82rem;">Belum diserahkan</span>
                                @endif
                            </td>
                            <td>
                                @if($item->returnRecord)
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span class="badge badge-success">Sudah Kembali</span>
                                        @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord->condition_on_return])
                                    </div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                        Pada {{ $item->returnRecord->returned_at?->format('d M Y, H:i') }}
                                        @if($item->returnRecord->late_days > 0)
                                            &bull; <strong style="color: var(--danger-solid);">Terlambat {{ $item->returnRecord->late_days }} hari</strong>
                                        @endif
                                    </div>
                                    @if($item->returnRecord->return_notes)
                                        <div style="font-size: 0.76rem; color: var(--text-secondary); margin-top: 0.2rem;">
                                            Catatan: {{ $item->returnRecord->return_notes }}
                                        </div>
                                    @endif
                                @elseif($loan->status === \App\Models\Loan::STATUS_BORROWED)
                                    <span class="badge badge-warning">Masih Dipinjam</span>
                                @else
                                    <span style="color: var(--text-muted); font-size: 0.82rem;">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sidebar Rincian Transaksi & Pembatalan -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Rincian Waktu &amp; Petugas</h2>
            </div>
            <div class="card-body">
                <table class="data-table" style="border: 1px solid var(--border-color);">
                    <tbody>
                        <tr>
                            <th>Peminjam</th>
                            <td>{{ $loan->user?->name }} ({{ $loan->user?->nim_nip }})</td>
                        </tr>
                        <tr>
                            <th>Dosen / PIC</th>
                            <td>{{ $loan->lecturer_or_pic ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Rencana Ambil</th>
                            <td><strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></td>
                        </tr>
                        <tr>
                            <th>Batas Pengembalian</th>
                            <td>
                                <strong style="color: {{ $loan->isOverdue() ? 'var(--danger-solid)' : 'inherit' }};">
                                    {{ $loan->due_date?->format('d M Y') }}
                                </strong>
                            </td>
                        </tr>
                        <tr>
                            <th>Waktu Diserahkan</th>
                            <td>{{ $loan->actual_handover_at ? $loan->actual_handover_at->format('d M Y, H:i') : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Waktu Selesai Kembali</th>
                            <td>{{ $loan->completed_return_at ? $loan->completed_return_at->format('d M Y, H:i') : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Petugas Verifikasi</th>
                            <td>{{ $loan->approver?->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Petugas Penyerahan</th>
                            <td>{{ $loan->handoverOfficer?->name ?: '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        @if($loan->status === \App\Models\Loan::STATUS_PENDING)
            <div class="card" style="border-color: var(--danger-border);">
                <div class="card-header">
                    <h2 class="card-title" style="color: var(--danger-text);">Batalkan Pengajuan</h2>
                </div>
                <div class="card-body">
                    <p style="margin: 0 0 0.85rem; font-size: 0.84rem; color: var(--text-secondary);">
                        Selama pengajuan masih berstatus <strong>Menunggu Persetujuan</strong>, Anda dapat membatalkannya kapan saja.
                    </p>
                    <form method="POST" action="{{ route('student.loans.cancel', $loan) }}" data-prevent-double-submit data-confirm="Apakah Anda yakin ingin membatalkan pengajuan {{ $loan->loan_code }}?">
                        @csrf
                        <div class="form-group">
                            <label for="cancellation_reason" class="form-label">Alasan Pembatalan (Opsional)</label>
                            <input type="text" id="cancellation_reason" name="cancellation_reason" class="form-control" placeholder="Contoh: Jadwal praktikum diundur minggu depan">
                        </div>
                        <button type="submit" class="btn btn-danger btn-block" data-loading-text="Membatalkan Pengajuan...">
                            Batalkan Pengajuan Ini
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

