@extends('layouts.app')

@section('title', 'Formulir Pengajuan Peminjaman Alat')

@section('content')
<div class="breadcrumb">
    <a href="{{ route('student.dashboard') }}">Dashboard Mahasiswa</a>
    <span>/</span>
    <span>Formulir Pengajuan Peminjaman</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Formulir Pengajuan Peminjaman Alat</h1>
        <p class="page-description">
            Pilih satu atau beberapa unit alat yang tersedia, tentukan rencana tanggal pengambilan dan batas pengembalian, lalu tinjau ringkasan unit terpilih sebelum mengirim pengajuan.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Lihat Katalog Lengkap</a>
    </div>
</div>

@php
    $selectedIds = collect(old('equipment_ids', $preselectedIds ?? []))
        ->map(fn ($id) => (int) $id)
        ->all();
@endphp

<form method="POST" action="{{ route('student.loans.store') }}" data-prevent-double-submit>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

    <div class="grid-form-sidebar">
        <!-- Kolom Kiri: Data Pengajuan & Ringkasan Unit Terpilih -->
        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">1. Informasi Kegiatan &amp; Jadwal</h2>
                        <p class="card-subtitle">Isi rincian keperluan akademik dan tanggal peminjaman</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="purpose" class="form-label">Keperluan / Nama Kegiatan <span class="required">*</span></label>
                        <input
                            type="text"
                            id="purpose"
                            name="purpose"
                            value="{{ old('purpose') }}"
                            class="form-control @error('purpose') is-invalid @enderror"
                            placeholder="Contoh: Praktikum Fotografi & Dokumentasi Tugas Akhir"
                            required
                        >
                        @error('purpose')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="course_or_organization" class="form-label">Mata Kuliah / Organisasi Kemahasiswaan <span class="required">*</span></label>
                        <input
                            type="text"
                            id="course_or_organization"
                            name="course_or_organization"
                            value="{{ old('course_or_organization') }}"
                            class="form-control @error('course_or_organization') is-invalid @enderror"
                            placeholder="Contoh: Produksi Multimedia / BEM Fakultas"
                            required
                        >
                        @error('course_or_organization')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="lecturer_or_pic" class="form-label">Dosen Pengampu / Pembina Penanggung Jawab <span class="required">*</span></label>
                        <input
                            type="text"
                            id="lecturer_or_pic"
                            name="lecturer_or_pic"
                            value="{{ old('lecturer_or_pic') }}"
                            class="form-control @error('lecturer_or_pic') is-invalid @enderror"
                            placeholder="Contoh: Dr. Hendra Wijaya, M.Kom."
                            required
                        >
                        @error('lecturer_or_pic')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="planned_pickup_date" class="form-label">Rencana Tanggal Ambil <span class="required">*</span></label>
                            <input
                                type="date"
                                id="planned_pickup_date"
                                name="planned_pickup_date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('planned_pickup_date', now()->toDateString()) }}"
                                class="form-control @error('planned_pickup_date') is-invalid @enderror"
                                required
                            >
                            @error('planned_pickup_date')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="due_date" class="form-label">Batas Pengembalian <span class="required">*</span></label>
                            <input
                                type="date"
                                id="due_date"
                                name="due_date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('due_date', now()->addDays(2)->toDateString()) }}"
                                class="form-control @error('due_date') is-invalid @enderror"
                                required
                            >
                            @error('due_date')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Unit Terpilih (Live Summary Sebelum Dikirim) -->
            <div class="card" style="border-color: var(--accent-border);">
                <div class="card-header" style="background: var(--accent-soft);">
                    <div>
                        <h2 class="card-title" style="color: var(--accent);">Ringkasan Unit Terpilih</h2>
                        <p class="card-subtitle">Periksa kembali kode inventaris unit sebelum mengirim</p>
                    </div>
                    <span class="badge badge-info" id="selected-units-count">0 Unit Dipilih</span>
                </div>
                <div class="card-body">
                    @error('equipment_ids')
                        <div class="form-error" style="margin-bottom: 0.75rem;">{{ $message }}</div>
                    @enderror
                    @error('equipment_ids.*')
                        <div class="form-error" style="margin-bottom: 0.75rem;">{{ $message }}</div>
                    @enderror

                    <div id="selected-units-summary">
                        <div style="color: var(--text-muted); font-size: 0.85rem;">Memuat daftar unit terpilih...</div>
                    </div>

                    <div style="margin-top: 1rem; padding-top: 0.9rem; border-top: 1px solid var(--border-color); font-size: 0.79rem; color: var(--text-secondary);">
                        <strong>Catatan Aturan Peminjaman:</strong><br>
                        Pengajuan berstatus <em>Menunggu</em> belum mengunci/mereservasi unit alat. Unit akan direservasi secara eksklusif setelah pengajuan disetujui oleh petugas laboratorium.
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-text="Mengirim Pengajuan Peminjaman...">
                        Ajukan Peminjaman
                    </button>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Daftar Pemilihan Unit Alat -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">2. Pilih Unit Alat Laboratorium ({{ $availableEquipment->count() }} Unit Tersedia)</h2>
                    <p class="card-subtitle">Centang satu atau beberapa kode unit yang dibutuhkan dalam satu transaksi</p>
                </div>
            </div>
            <div class="card-body">
                <!-- Filter Cepat Unit pada Form -->
                <div class="grid-2" style="margin-bottom: 1rem;">
                    <div>
                        <label for="unit-live-search" class="filter-label">Cari Kode Inventaris atau Nama Alat</label>
                        <input type="text" id="unit-live-search" class="form-control" placeholder="Ketik CAM-SNY, Proyektor, Rode, Laptop...">
                    </div>
                    <div>
                        <label for="unit-category-filter" class="filter-label">Filter Kategori</label>
                        <select id="unit-category-filter" class="form-control">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code_prefix }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($availableEquipment->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state-title">Saat ini tidak ada unit alat yang berstatus Tersedia</div>
                        <p class="empty-state-desc">Seluruh unit sedang dipinjam, direservasi, atau dalam perawatan.</p>
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 0.65rem; max-height: 620px; overflow-y: auto; padding-right: 0.25rem;">
                        @foreach($availableEquipment as $unit)
                            @php
                                $isChecked = in_array($unit->id, $selectedIds, true);
                            @endphp
                            <label
                                class="unit-selector-item {{ $isChecked ? 'selected' : '' }}"
                                data-search="{{ $unit->inventory_code }} {{ $unit->name }} {{ $unit->brand }} {{ $unit->specifications }} {{ $unit->category?->name }}"
                                data-category-id="{{ $unit->category_id }}"
                            >
                                <input
                                    type="checkbox"
                                    name="equipment_ids[]"
                                    value="{{ $unit->id }}"
                                    class="js-unit-checkbox"
                                    data-code="{{ $unit->inventory_code }}"
                                    data-name="{{ $unit->name }}"
                                    data-category="{{ $unit->category?->name }}"
                                    data-condition="{{ $unit->conditionLabel() }}"
                                    {{ $isChecked ? 'checked' : '' }}
                                >
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                                        <div style="display: flex; align-items: center; gap: 0.45rem;">
                                            <span class="code-badge">{{ $unit->inventory_code }}</span>
                                            <strong style="font-size: 0.92rem; color: var(--text-primary);">{{ $unit->name }}</strong>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 0.35rem;">
                                            @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                                            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $unit->operational_status])
                                        </div>
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                        {{ $unit->specifications ?: $unit->description }}
                                    </div>
                                    <div style="font-size: 0.76rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        Kategori: <strong>{{ $unit->category?->name }}</strong> &bull; Lokasi: {{ $unit->location ?: '-' }}
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</form>
@endsection

