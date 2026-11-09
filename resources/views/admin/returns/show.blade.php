@extends('layouts.app')

@section('title', 'Catat Pengembalian — ' . $loan->loan_code)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('admin.returns.index') }}">Pengelolaan Pengembalian</a>
    <span>/</span>
    <span>{{ $loan->loan_code }}</span>
</div>

<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
            <span class="code-badge">{{ $loan->loan_code }}</span>
            @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
            @if($loan->isOverdue())
                <span class="badge badge-danger">Keterlambatan Saat Ini: {{ $loan->currentLateDays() }} Hari</span>
            @endif
        </div>
        <h1 class="page-title">Pemrosesan Pengembalian Unit Alat</h1>
        <p class="page-description">
            Peminjam: <strong>{{ $loan->user?->name }}</strong> ({{ $loan->user?->nim_nip }}) &bull; Batas Kembali: <strong>{{ $loan->due_date?->format('d M Y') }}</strong>
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('admin.returns.index') }}" class="btn btn-secondary">&larr; Kembali ke Daftar Pengembalian</a>
        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-secondary">Detail Transaksi</a>
    </div>
</div>

@php
    $unreturnedItems = $loan->items->filter(fn ($i) => $i->returnRecord === null);
    $returnedItems = $loan->items->filter(fn ($i) => $i->returnRecord !== null);
@endphp

<div class="alert alert-info">
    <div>
        <strong>Aturan Pencatatan Pengembalian &amp; Kondisi Unit:</strong><br>
        1. Anda dapat mencentang <strong>sebagian unit</strong> (pengembalian bertahap) atau <strong>seluruh unit</strong> yang dikembalikan hari ini.<br>
        2. Transaksi otomatis berubah menjadi <strong>Dikembalikan</strong> setelah seluruh unit pada transaksi ini selesai dikembalikan.<br>
        3. Unit yang dikembalikan dalam kondisi <strong>Rusak Ringan</strong> atau <strong>Rusak Berat</strong> otomatis masuk ke status operasional <strong>Dalam Perawatan</strong>.
    </div>
</div>

@if($loan->status === \App\Models\Loan::STATUS_BORROWED && $unreturnedItems->isNotEmpty())
    <div class="card" style="margin-bottom: 1.5rem; border-color: var(--accent-border);">
        <div class="card-header" style="background: var(--accent-soft);">
            <div>
                <h2 class="card-title" style="color: var(--accent);">Formulir Pemeriksaan &amp; Pencatatan Pengembalian Unit ({{ $unreturnedItems->count() }} Unit Belum Kembali)</h2>
                <p class="card-subtitle">Centang unit yang diserahkan kembali oleh mahasiswa dan catat kondisi fisiknya</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.returns.process', $loan) }}" data-prevent-double-submit data-confirm="Simpan catatan pengembalian untuk unit yang dicentang?">
            @csrf
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">Pilih</th>
                            <th>Kode &amp; Nama Unit Alat</th>
                            <th>Kondisi Awal Saat Serah</th>
                            <th>Kondisi Saat Dikembalikan <span class="required">*</span></th>
                            <th>Catatan Pemeriksaan Fisik / Kerusakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($unreturnedItems as $item)
                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        name="items[{{ $item->id }}][selected]"
                                        value="1"
                                        checked
                                        style="width: 18px; height: 18px; accent-color: var(--accent); cursor: pointer;"
                                        aria-label="Pilih unit {{ $item->equipment?->inventory_code }}"
                                    >
                                </td>
                                <td>
                                    <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                                    <div style="font-weight: 600; margin-top: 0.25rem;">{{ $item->equipment?->name }}</div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $item->equipment?->category?->name }}</div>
                                </td>
                                <td>
                                    @include('partials.status-badge', ['type' => 'condition', 'value' => $item->condition_on_handover ?? 'baik'])
                                    @if($item->handover_notes)
                                        <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ $item->handover_notes }}</div>
                                    @endif
                                </td>
                                <td style="min-width: 210px;">
                                    <select name="items[{{ $item->id }}][condition_on_return]" class="form-control" required>
                                        <option value="baik">Baik (&rarr; Status: Tersedia)</option>
                                        <option value="rusak_ringan">Rusak Ringan (&rarr; Status: Perawatan)</option>
                                        <option value="rusak_berat">Rusak Berat (&rarr; Status: Perawatan)</option>
                                    </select>
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="items[{{ $item->id }}][return_notes]"
                                        class="form-control"
                                        placeholder="Contoh: Lengkap dan berfungsi normal / kendala teknis..."
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-footer" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
                <div style="font-size: 0.84rem; color: var(--text-secondary);">
                    @if($loan->isOverdue())
                        <strong style="color: var(--danger-solid);">Perhatian Keterlambatan:</strong> Unit yang dikembalikan hari ini akan tercatat terlambat <strong>{{ $loan->currentLateDays() }} hari</strong> dari batas pengembalian ({{ $loan->due_date?->format('d M Y') }}).
                    @else
                        Pengembalian dilakukan dalam batas waktu normal (0 hari keterlambatan).
                    @endif
                </div>
                <button type="submit" class="btn btn-primary btn-lg" data-loading-text="Menyimpan Pengembalian...">
                    Catat Pengembalian Unit Terpilih
                </button>
            </div>
        </form>
    </div>
@endif

<!-- Daftar Unit yang Sudah Dikembalikan pada Transaksi Ini -->
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Unit yang Telah Dikembalikan pada Transaksi Ini ({{ $returnedItems->count() }} / {{ $loan->items->count() }} Unit)</h2>
            <p class="card-subtitle">Rekam jejak pengembalian unit pada tabel returns</p>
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
                        <th>Kode Unit</th>
                        <th>Nama Alat</th>
                        <th>Waktu Dikembalikan</th>
                        <th>Kondisi Saat Kembali</th>
                        <th>Status Unit Kini</th>
                        <th>Keterlambatan</th>
                        <th>Petugas &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returnedItems as $item)
                        <tr>
                            <td><span class="code-badge">{{ $item->equipment?->inventory_code }}</span></td>
                            <td><strong>{{ $item->equipment?->name }}</strong></td>
                            <td>{{ $item->returnRecord?->returned_at?->format('d M Y, H:i') }}</td>
                            <td>
                                @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord?->condition_on_return])
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $item->equipment?->operational_status])
                            </td>
                            <td>
                                @if(($item->returnRecord?->late_days ?? 0) > 0)
                                    <span class="badge badge-danger">+{{ $item->returnRecord->late_days }} Hari</span>
                                @else
                                    <span class="badge badge-success">Tepat Waktu</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 500;">{{ $item->returnRecord?->processor?->name ?: '-' }}</div>
                                @if($item->returnRecord?->return_notes)
                                    <div style="font-size: 0.76rem; color: var(--text-secondary);">{{ $item->returnRecord->return_notes }}</div>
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

