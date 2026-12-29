@extends('layouts.app')

@section('title', 'Ajukan Pinjam Alat')

@section('content')
<div class="breadcrumb">
    <a href="{{ route('student.dashboard') }}">Beranda</a>
    <span>/</span>
    <span>Pinjam Alat</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Pinjam Alat Laboratorium</h1>
        <p class="page-description">
            Isi keperluan dan tanggal pinjam, centang alat yang dibutuhkan, lalu kirim permintaan Anda.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Lihat Foto di Katalog</a>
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
        <!-- Langkah 1: Data Kegiatan & Ringkasan Kirim -->
        <div style="display: flex; flex-direction: column; gap: 1.35rem;">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">1. Keperluan &amp; Tanggal</h2>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="purpose" class="form-label">Untuk Kegiatan Apa? <span class="required">*</span></label>
                        <input
                            type="text"
                            id="purpose"
                            name="purpose"
                            value="{{ old('purpose') }}"
                            class="form-control @error('purpose') is-invalid @enderror"
                            placeholder="Contoh: Praktikum Fotografi / Liputan Seminar"
                            required
                        >
                        @error('purpose')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="course_or_organization" class="form-label">Mata Kuliah / Organisasi <span class="required">*</span></label>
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
                        <label for="lecturer_or_pic" class="form-label">Dosen Pengampu / Pembina <span class="required">*</span></label>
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
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="planned_pickup_date" class="form-label">Tanggal Ambil <span class="required">*</span></label>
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

                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="due_date" class="form-label">Tanggal Kembali <span class="required">*</span></label>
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

            <div class="card" style="border-color: var(--accent-border);">
                <div class="card-header" style="background: var(--accent-soft);">
                    <div>
                        <h2 class="card-title" style="color: var(--accent);">Alat yang Akan Dipinjam</h2>
                    </div>
                    <span class="badge badge-info" id="selected-units-count">0 alat dipilih</span>
                </div>
                <div class="card-body">
                    @error('equipment_ids')
                        <div class="form-error" style="margin-bottom: 0.75rem;">{{ $message }}</div>
                    @enderror
                    @error('equipment_ids.*')
                        <div class="form-error" style="margin-bottom: 0.75rem;">{{ $message }}</div>
                    @enderror

                    <div id="selected-units-summary">
                        <div style="color: var(--text-muted); font-size: 0.9rem;">Memuat pilihan alat...</div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-text="Mengirim Permintaan...">
                        Kirim Permintaan Pinjam
                    </button>
                </div>
            </div>
        </div>

        <!-- Langkah 2: Daftar Pemilihan Alat -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">2. Pilih Alat ({{ $availableEquipment->count() }} Tersedia)</h2>
                    <p class="card-subtitle">Centang satu atau beberapa alat yang ingin Anda pinjam.</p>
                </div>
            </div>
            <div class="card-body">
                <div class="grid-2" style="margin-bottom: 1.15rem;">
                    <div>
                        <label for="unit-live-search" class="filter-label">Cari nama atau kode alat</label>
                        <input type="text" id="unit-live-search" class="form-control" placeholder="Ketik Sony, Proyektor, Mikrofon...">
                    </div>
                    <div>
                        <label for="unit-category-filter" class="filter-label">Filter kategori</label>
                        <select id="unit-category-filter" class="form-control">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($availableEquipment->isEmpty())
                    <div class="empty-state">
                        <div class="empty-state-title">Belum ada alat yang tersedia saat ini</div>
                        <p class="empty-state-desc">Seluruh unit sedang dipinjam atau dalam perawatan laboratorium.</p>
                    </div>
                @else
                    <div id="unit-filter-empty" style="display: none; padding: 1.5rem; text-align: center; color: var(--text-muted);">
                        Tidak ada alat yang cocok dengan kata kunci atau kategori tersebut.
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 0.7rem; max-height: 640px; overflow-y: auto; padding-right: 0.25rem;">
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
                                <div style="flex: 1; min-width: 0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                                        <strong style="font-size: 0.96rem; color: var(--text-primary);">{{ $unit->name }}</strong>
                                        <span class="code-badge">{{ $unit->inventory_code }}</span>
                                    </div>
                                    <div style="font-size: 0.84rem; color: var(--text-secondary); margin-top: 0.2rem;">
                                        {{ $unit->specifications ?: $unit->description }}
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.25rem;">
                                        {{ $unit->category?->name }} &bull; Lokasi: {{ $unit->location ?: '-' }}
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
