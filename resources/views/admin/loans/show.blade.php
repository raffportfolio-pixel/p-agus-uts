@extends('layouts.app')

@section('title', 'Detail Peminjaman ' . $loan->loan_code)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('admin.loans.index') }}">Peminjaman</a>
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
            Peminjam: <strong>{{ $loan->user?->name }}</strong> ({{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->department }})
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
        @if($loan->status === \App\Models\Loan::STATUS_BORROWED)
            <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-primary">Terima Pengembalian Alat</a>
        @endif
    </div>
</div>

<!-- Penunjuk Tahap Alur Peminjaman supaya pengguna langsung paham posisi transaksi -->
@php
    $isStopped = in_array($loan->status, ['ditolak', 'dibatalkan'], true);
    $stepMap = ['menunggu' => 1, 'disetujui' => 2, 'dipinjam' => 3, 'dikembalikan' => 4];
    $currentStep = $stepMap[$loan->status] ?? 1;
@endphp
<div class="loan-steps" aria-label="Tahap alur peminjaman">
    <div class="loan-step {{ $isStopped ? 'is-stopped' : ($currentStep > 1 ? 'is-done' : 'is-current') }}">
        <span class="loan-step-num">Tahap 1</span>
        <span class="loan-step-label">{{ $isStopped ? ucfirst($loan->status) : 'Permintaan Diajukan' }}</span>
    </div>
    <div class="loan-step {{ ! $isStopped && $currentStep > 2 ? 'is-done' : (! $isStopped && $currentStep === 2 ? 'is-current' : '') }}">
        <span class="loan-step-num">Tahap 2</span>
        <span class="loan-step-label">Disetujui &amp; Siap Diambil</span>
    </div>
    <div class="loan-step {{ ! $isStopped && $currentStep > 3 ? 'is-done' : (! $isStopped && $currentStep === 3 ? 'is-current' : '') }}">
        <span class="loan-step-num">Tahap 3</span>
        <span class="loan-step-label">Alat Sedang Dipinjam</span>
    </div>
    <div class="loan-step {{ ! $isStopped && $currentStep === 4 ? 'is-done' : '' }}">
        <span class="loan-step-num">Tahap 4</span>
        <span class="loan-step-label">Selesai Dikembalikan</span>
    </div>
</div>

<div class="grid-sidebar">
    <div style="display: flex; flex-direction: column; gap: 1.35rem;">
        @if($loan->status === \App\Models\Loan::STATUS_PENDING)
            <!-- Panel Keputusan ditaruh paling atas saat menunggu persetujuan -->
            <div class="grid-2">
                <div class="card" style="border-color: var(--success-border);">
                    <div class="card-header" style="background: var(--success-bg);">
                        <div>
                            <h2 class="card-title" style="color: var(--success-text);">Setujui Permintaan</h2>
                            <p class="card-subtitle">Alat akan dipesan khusus untuk mahasiswa ini.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.loans.approve', $loan) }}" data-prevent-double-submit data-confirm="Setujui permintaan {{ $loan->loan_code }}?">
                            @csrf
                            <div class="form-group">
                                <label for="approve_notes" class="form-label">Pesan untuk Peminjam (Opsional)</label>
                                <textarea id="approve_notes" name="admin_notes" class="form-control" placeholder="Contoh: Ambil alat di Loket Lab Gd. B Lt. 2 dengan membawa KTM.">{{ old('admin_notes') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-block" data-loading-text="Menyetujui...">
                                Setujui Peminjaman
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card" style="border-color: var(--danger-border);">
                    <div class="card-header" style="background: var(--danger-bg);">
                        <div>
                            <h2 class="card-title" style="color: var(--danger-text);">Tolak Permintaan</h2>
                            <p class="card-subtitle">Tuliskan alasan agar mahasiswa tahu penyebabnya.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.loans.reject', $loan) }}" data-prevent-double-submit data-confirm="Tolak permintaan {{ $loan->loan_code }}?">
                            @csrf
                            <div class="form-group">
                                <label for="rejection_reason" class="form-label">Alasan Penolakan <span class="required">*</span></label>
                                <textarea id="rejection_reason" name="rejection_reason" class="form-control @error('rejection_reason') is-invalid @enderror" placeholder="Contoh: Alat dipakai praktikum kelas reguler pada tanggal tersebut." required>{{ old('rejection_reason') }}</textarea>
                                @error('rejection_reason')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-danger btn-block" data-loading-text="Menolak...">
                                Tolak Peminjaman
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        @if($loan->status === \App\Models\Loan::STATUS_APPROVED)
            <!-- Formulir Penyerahan Alat -->
            <div class="card" style="border-color: var(--accent-border);">
                <div class="card-header" style="background: var(--accent-soft);">
                    <div>
                        <h2 class="card-title" style="color: var(--accent);">Serahkan Alat ke Mahasiswa</h2>
                        <p class="card-subtitle">Pastikan kondisi fisik alat sesuai sebelum dibawa peminjam.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.loans.handover', $loan) }}" data-prevent-double-submit data-confirm="Konfirmasi alat sudah diserahkan kepada {{ $loan->user?->name }}?">
                    @csrf
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Alat yang Diserahkan</th>
                                    <th>Kondisi Saat Ini <span class="required">*</span></th>
                                    <th>Catatan Kelengkapan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->items as $item)
                                    <tr>
                                        <td>
                                            <div style="font-weight: 700;">{{ $item->equipment?->name }}</div>
                                            <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.2rem; flex-wrap: wrap;">
                                                <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                                                <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $item->equipment?->location }}</span>
                                            </div>
                                        </td>
                                        <td style="min-width: 175px;">
                                            <label for="cond-{{ $item->id }}" class="sr-only">Kondisi {{ $item->equipment?->name }}</label>
                                            <select id="cond-{{ $item->id }}" name="item_conditions[{{ $item->id }}]" class="form-control" required>
                                                <option value="baik" {{ ($item->equipment?->condition ?? 'baik') === 'baik' ? 'selected' : '' }}>Baik</option>
                                                <option value="rusak_ringan" {{ ($item->equipment?->condition ?? '') === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan (Laik Pakai)</option>
                                            </select>
                                        </td>
                                        <td>
                                            <label for="note-{{ $item->id }}" class="sr-only">Catatan kelengkapan {{ $item->equipment?->name }}</label>
                                            <input
                                                type="text"
                                                id="note-{{ $item->id }}"
                                                name="item_notes[{{ $item->id }}]"
                                                value="{{ old('item_notes.' . $item->id, 'Lengkap sesuai spesifikasi') }}"
                                                class="form-control"
                                                placeholder="Contoh: Baterai penuh, tas, kabel lengkap"
                                            >
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body" style="border-top: 1px solid var(--border-subtle);">
                        <div class="form-group">
                            <label for="handover_admin_notes" class="form-label">Catatan Petugas (Opsional)</label>
                            <input type="text" id="handover_admin_notes" name="admin_notes" value="{{ old('admin_notes', $loan->admin_notes) }}" class="form-control" placeholder="Contoh: KTM asli sudah diperiksa di loket">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg" data-loading-text="Mencatat Penyerahan...">
                            Konfirmasi Alat Sudah Diserahkan
                        </button>
                    </div>
                </form>
            </div>
        @else
            <!-- Daftar Alat dalam Peminjaman Ini -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Daftar Alat ({{ $loan->items->count() }} Unit)</h2>
                        <p class="card-subtitle">Rincian unit alat, ketersediaan, serta catatan penyerahan dan pengembalian.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama &amp; Kode Alat</th>
                                <th>Status Alat</th>
                                <th>Kondisi Serah</th>
                                <th>Pengembalian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($loan->items as $item)
                                @php
                                    $eq = $item->equipment;
                                    $lockedByOther = $eq?->activeLoanItem && $eq->activeLoanItem->loan_id !== $loan->id;
                                @endphp
                                <tr>
                                    <td>
                                        <div style="font-weight: 700;">{{ $eq?->name }}</div>
                                        <div style="display: flex; align-items: center; gap: 0.4rem; margin-top: 0.2rem; flex-wrap: wrap;">
                                            <span class="code-badge">{{ $eq?->inventory_code }}</span>
                                            <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $eq?->location }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($eq)
                                            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $eq->operational_status])
                                            @if($lockedByOther)
                                                <div style="font-size: 0.8rem; color: var(--danger-text); font-weight: 700; margin-top: 0.2rem;">
                                                    Dipakai di {{ $eq->activeLoanItem->loan?->loan_code }}
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->condition_on_handover)
                                            @include('partials.status-badge', ['type' => 'condition', 'value' => $item->condition_on_handover])
                                            @if($item->handover_notes)
                                                <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ $item->handover_notes }}</div>
                                            @endif
                                        @else
                                            <span style="color: var(--text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->returnRecord)
                                            <span class="badge badge-success">Sudah Kembali</span>
                                            <div style="margin-top: 0.25rem;">
                                                @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord->condition_on_return])
                                            </div>
                                            <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
                                                {{ $item->returnRecord->returned_at?->format('d M Y, H:i') }}
                                            </div>
                                        @elseif($loan->status === \App\Models\Loan::STATUS_BORROWED)
                                            <span class="badge badge-warning">Belum Kembali</span>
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
        @endif
    </div>

    <!-- Kolom Kanan: Data Peminjam & Jadwal -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Data Peminjam &amp; Jadwal</h2>
        </div>
        <div class="compact-list">
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">Mahasiswa</span>
                <strong>{{ $loan->user?->name }}</strong>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">NIM</span>
                <span class="code-badge">{{ $loan->user?->nim_nip }}</span>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">Program Studi</span>
                <span>{{ $loan->user?->department }}</span>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">WhatsApp / Telepon</span>
                <span>{{ $loan->user?->phone ?: '-' }}</span>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">Mata Kuliah / UKM</span>
                <span>{{ $loan->course_or_organization ?: '-' }}</span>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">Dosen / Pembina</span>
                <span>{{ $loan->lecturer_or_pic ?: '-' }}</span>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">Tanggal Ambil</span>
                <strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong>
            </div>
            <div class="compact-list-item">
                <span style="color: var(--text-secondary);">Batas Kembali</span>
                <strong style="color: {{ $loan->isOverdue() ? 'var(--danger-text)' : 'inherit' }};">{{ $loan->due_date?->format('d M Y') }}</strong>
            </div>
            @if($loan->approver)
                <div class="compact-list-item">
                    <span style="color: var(--text-secondary);">Disetujui Oleh</span>
                    <span>{{ $loan->approver->name }}</span>
                </div>
            @endif
            @if($loan->actual_handover_at)
                <div class="compact-list-item">
                    <span style="color: var(--text-secondary);">Waktu Diserahkan</span>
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

        @if($loan->rejection_reason || $loan->cancellation_reason)
            <div class="card-body" style="border-top: 1px solid var(--border-subtle);">
                @if($loan->rejection_reason)
                    <div class="alert alert-danger" style="margin-bottom: 0;">
                        <div><strong>Alasan Penolakan:</strong><br>{{ $loan->rejection_reason }}</div>
                    </div>
                @endif
                @if($loan->cancellation_reason)
                    <div class="alert alert-warning" style="margin-bottom: 0;">
                        <div><strong>Alasan Pembatalan:</strong><br>{{ $loan->cancellation_reason }}</div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
