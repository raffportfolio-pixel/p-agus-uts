@extends('layouts.app')

@section('title', 'Detail Pinjaman ' . $loan->loan_code)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('student.loans.index') }}">Pinjaman Saya</a>
    <span>/</span>
    <span>{{ $loan->loan_code }}</span>
</div>

<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 0.55rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
            <span class="code-badge">{{ $loan->loan_code }}</span>
            @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
            @if($loan->isOverdue())
                <span class="badge badge-danger">Terlambat {{ $loan->currentLateDays() }} hari</span>
            @endif
        </div>
        <h1 class="page-title">{{ $loan->purpose }}</h1>
        <p class="page-description">
            Diajukan {{ $loan->requested_at?->format('d M Y, H:i') }} WIB &bull; {{ $loan->course_or_organization }}
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('student.loans.index') }}" class="btn btn-secondary">Kembali ke Pinjaman Saya</a>
    </div>
</div>

<!-- Penunjuk Tahap Alur Peminjaman -->
@php
    $isStopped = in_array($loan->status, ['ditolak', 'dibatalkan'], true);
    $stepMap = ['menunggu' => 1, 'disetujui' => 2, 'dipinjam' => 3, 'dikembalikan' => 4];
    $currentStep = $stepMap[$loan->status] ?? 1;
@endphp
<div class="loan-steps" aria-label="Tahap pinjaman Anda">
    <div class="loan-step {{ $isStopped ? 'is-stopped' : ($currentStep > 1 ? 'is-done' : 'is-current') }}">
        <span class="loan-step-num">Tahap 1</span>
        <span class="loan-step-label">{{ $isStopped ? ucfirst($loan->status) : 'Menunggu Persetujuan' }}</span>
    </div>
    <div class="loan-step {{ ! $isStopped && $currentStep > 2 ? 'is-done' : (! $isStopped && $currentStep === 2 ? 'is-current' : '') }}">
        <span class="loan-step-num">Tahap 2</span>
        <span class="loan-step-label">Ambil Alat di Loket</span>
    </div>
    <div class="loan-step {{ ! $isStopped && $currentStep > 3 ? 'is-done' : (! $isStopped && $currentStep === 3 ? 'is-current' : '') }}">
        <span class="loan-step-num">Tahap 3</span>
        <span class="loan-step-label">Sedang Dipinjam</span>
    </div>
    <div class="loan-step {{ ! $isStopped && $currentStep === 4 ? 'is-done' : '' }}">
        <span class="loan-step-num">Tahap 4</span>
        <span class="loan-step-label">Selesai Dikembalikan</span>
    </div>
</div>

@if($loan->status === \App\Models\Loan::STATUS_REJECTED && $loan->rejection_reason)
    <div class="alert alert-danger">
        <div>
            <strong>Alasan Penolakan:</strong><br>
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
            <strong>Pesan dari Petugas Laboratorium:</strong><br>
            {{ $loan->admin_notes }}
        </div>
    </div>
@endif

<div class="grid-sidebar">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Alat ({{ $loan->items->count() }} Unit)</h2>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama &amp; Kode Alat</th>
                        <th>Kondisi Saat Diambil</th>
                        <th>Status Pengembalian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($loan->items as $item)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">
                                    <a href="{{ route('catalog.show', $item->equipment) }}">{{ $item->equipment?->name }}</a>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.2rem; flex-wrap: wrap;">
                                    <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $item->equipment?->location }}</span>
                                </div>
                            </td>
                            <td>
                                @if($item->condition_on_handover)
                                    @include('partials.status-badge', ['type' => 'condition', 'value' => $item->condition_on_handover])
                                    @if($item->handover_notes)
                                        <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ $item->handover_notes }}</div>
                                    @endif
                                @else
                                    <span style="color: var(--text-muted);">Belum diambil</span>
                                @endif
                            </td>
                            <td>
                                @if($item->returnRecord)
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span class="badge badge-success">Sudah Kembali</span>
                                        @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord->condition_on_return])
                                    </div>
                                    <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        {{ $item->returnRecord->returned_at?->format('d M Y, H:i') }}
                                        @if($item->returnRecord->late_days > 0)
                                            &bull; <strong style="color: var(--danger-text);">Terlambat {{ $item->returnRecord->late_days }} hari</strong>
                                        @endif
                                    </div>
                                @elseif($loan->status === \App\Models\Loan::STATUS_BORROWED)
                                    <span class="badge badge-warning">Masih Dipinjam</span>
                                @else
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div style="display: flex; flex-direction: column; gap: 1.35rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Jadwal &amp; Keterangan</h2>
            </div>
            <div class="compact-list">
                <div class="compact-list-item">
                    <span style="color: var(--text-secondary);">Peminjam</span>
                    <strong>{{ $loan->user?->name }}</strong>
                </div>
                <div class="compact-list-item">
                    <span style="color: var(--text-secondary);">Dosen / Pembina</span>
                    <span>{{ $loan->lecturer_or_pic ?: '-' }}</span>
                </div>
                <div class="compact-list-item">
                    <span style="color: var(--text-secondary);">Rencana Ambil</span>
                    <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong>
                </div>
                <div class="compact-list-item">
                    <span style="color: var(--text-secondary);">Batas Kembali</span>
                    <strong style="color: {{ $loan->isOverdue() ? 'var(--danger-text)' : 'inherit' }};">
                        {{ $loan->due_date?->format('d M Y') }}
                    </strong>
                </div>
                @if($loan->actual_handover_at)
                    <div class="compact-list-item">
                        <span style="color: var(--text-secondary);">Waktu Diambil</span>
                        <span>{{ $loan->actual_handover_at->format('d M Y, H:i') }}</span>
                    </div>
                @endif
                @if($loan->completed_return_at)
                    <div class="compact-list-item">
                        <span style="color: var(--text-secondary);">Selesai Kembali</span>
                        <span>{{ $loan->completed_return_at->format('d M Y, H:i') }}</span>
                    </div>
                @endif
            </div>
        </div>

        @if($loan->status === \App\Models\Loan::STATUS_PENDING)
            <div class="card" style="border-color: var(--danger-border);">
                <div class="card-header">
                    <h2 class="card-title" style="color: var(--danger-text);">Batalkan Permintaan</h2>
                </div>
                <div class="card-body">
                    <p style="margin: 0 0 0.9rem; font-size: 0.88rem; color: var(--text-secondary);">
                        Permintaan masih bisa dibatalkan selama belum disetujui petugas.
                    </p>
                    <form method="POST" action="{{ route('student.loans.cancel', $loan) }}" data-prevent-double-submit data-confirm="Batalkan permintaan {{ $loan->loan_code }}?">
                        @csrf
                        <div class="form-group">
                            <label for="cancellation_reason" class="form-label">Alasan Pembatalan (Opsional)</label>
                            <input type="text" id="cancellation_reason" name="cancellation_reason" class="form-control" placeholder="Contoh: Jadwal praktikum diundur">
                        </div>
                        <button type="submit" class="btn btn-danger btn-block" data-loading-text="Membatalkan...">
                            Batalkan Permintaan Ini
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
