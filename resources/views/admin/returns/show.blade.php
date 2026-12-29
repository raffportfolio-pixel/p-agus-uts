@extends('layouts.app')

@section('title', 'Terima Pengembalian ' . $loan->loan_code)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('admin.returns.index') }}">Pengembalian Alat</a>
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
        <h1 class="page-title">Terima Pengembalian Alat</h1>
        <p class="page-description">
            Peminjam: <strong>{{ $loan->user?->name }}</strong> ({{ $loan->user?->nim_nip }}) &bull; Batas Kembali: <strong>{{ $loan->due_date?->format('d M Y') }}</strong>
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('admin.returns.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-secondary">Detail Peminjaman</a>
    </div>
</div>

@php
    $unreturnedItems = $loan->items->filter(fn ($i) => $i->returnRecord === null);
    $returnedItems = $loan->items->filter(fn ($i) => $i->returnRecord !== null);
@endphp

@if($loan->status === \App\Models\Loan::STATUS_BORROWED && $unreturnedItems->isNotEmpty())
    <div class="card" style="margin-bottom: 1.5rem; border-color: var(--accent-border);">
        <div class="card-header" style="background: var(--accent-soft);">
            <div>
                <h2 class="card-title" style="color: var(--accent);">Alat yang Dikembalikan Hari Ini ({{ $unreturnedItems->count() }} Unit Belum Kembali)</h2>
                <p class="card-subtitle">Centang unit yang dikembalikan lalu pilih kondisinya. Unit yang rusak otomatis masuk ke daftar servis.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.returns.process', $loan) }}" data-prevent-double-submit data-confirm="Simpan pengembalian untuk alat yang dicentang?">
            @csrf
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 64px;">Pilih</th>
                            <th>Nama &amp; Kode Alat</th>
                            <th>Kondisi Awal</th>
                            <th>Kondisi Saat Kembali <span class="required">*</span></th>
                            <th>Catatan Pemeriksaan (Opsional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unreturnedItems as $item)
                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        id="ret-check-{{ $item->id }}"
                                        name="items[{{ $item->id }}][selected]"
                                        value="1"
                                        checked
                                        style="width: 20px; height: 20px; accent-color: var(--accent);"
                                        aria-label="Pilih {{ $item->equipment?->name }} ({{ $item->equipment?->inventory_code }})"
                                    >
                                </td>
                                <td>
                                    <label for="ret-check-{{ $item->id }}" style="font-weight: 700; display: block;">{{ $item->equipment?->name }}</label>
                                    <div style="margin-top: 0.2rem;">
                                        <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                                    </div>
                                </td>
                                <td>
                                    @include('partials.status-badge', ['type' => 'condition', 'value' => $item->condition_on_handover ?? 'baik'])
                                </td>
                                <td style="min-width: 215px;">
                                    <label for="ret-cond-{{ $item->id }}" class="sr-only">Kondisi kembali {{ $item->equipment?->name }}</label>
                                    <select id="ret-cond-{{ $item->id }}" name="items[{{ $item->id }}][condition_on_return]" class="form-control" required>
                                        <option value="baik">Baik (Langsung Tersedia)</option>
                                        <option value="rusak_ringan">Rusak Ringan (Masuk Servis)</option>
                                        <option value="rusak_berat">Rusak Berat (Masuk Servis)</option>
                                    </select>
                                </td>
                                <td>
                                    <label for="ret-note-{{ $item->id }}" class="sr-only">Catatan pengembalian {{ $item->equipment?->name }}</label>
                                    <input
                                        type="text"
                                        id="ret-note-{{ $item->id }}"
                                        name="items[{{ $item->id }}][return_notes]"
                                        class="form-control"
                                        placeholder="Contoh: Lengkap dan berfungsi baik"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                <div style="font-size: 0.88rem; color: var(--text-secondary);">
                    @if($loan->isOverdue())
                        <strong style="color: var(--danger-text);">Terlambat {{ $loan->currentLateDays() }} hari</strong> dari batas kembali {{ $loan->due_date?->format('d M Y') }}.
                    @else
                        Dikembalikan tepat waktu sesuai jadwal.
                    @endif
                </div>
                <button type="submit" class="btn btn-primary btn-lg" data-loading-text="Menyimpan Pengembalian...">
                    Simpan Pengembalian Alat
                </button>
            </div>
        </form>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Unit yang Sudah Dikembalikan ({{ $returnedItems->count() }} dari {{ $loan->items->count() }} Unit)</h2>
        </div>
    </div>

    @if($returnedItems->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Belum ada unit yang dikembalikan pada transaksi ini</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama &amp; Kode Alat</th>
                        <th>Waktu Kembali</th>
                        <th>Kondisi Kembali</th>
                        <th>Status Alat Kini</th>
                        <th>Petugas &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returnedItems as $item)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">{{ $item->equipment?->name }}</div>
                                <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                            </td>
                            <td>
                                {{ $item->returnRecord?->returned_at?->format('d M Y, H:i') }}
                                @if(($item->returnRecord?->late_days ?? 0) > 0)
                                    <div style="margin-top: 0.2rem;"><span class="badge badge-danger">Terlambat {{ $item->returnRecord->late_days }} hari</span></div>
                                @endif
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord?->condition_on_return])
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $item->equipment?->operational_status])
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $item->returnRecord?->processor?->name ?: '-' }}</div>
                                @if($item->returnRecord?->return_notes)
                                    <div style="font-size: 0.8rem; color: var(--text-secondary);">{{ $item->returnRecord->return_notes }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
