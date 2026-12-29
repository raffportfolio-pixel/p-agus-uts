@extends('layouts.app')

@section('title', $isEdit ? 'Edit Alat ' . $equipment->inventory_code : 'Tambah Alat Baru')

@section('content')
<div class="breadcrumb">
    <a href="{{ route('admin.equipment.index') }}">Inventaris Alat</a>
    <span>/</span>
    <span>{{ $isEdit ? 'Edit ' . $equipment->inventory_code : 'Tambah Alat Baru' }}</span>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">{{ $isEdit ? 'Edit Data Alat: ' . $equipment->name : 'Tambah Unit Alat Baru' }}</h1>
        <p class="page-description">
            Setiap unit fisik memiliki satu kode unik (misal <code>CAM-SNY-001</code>, <code>CAM-SNY-002</code>) agar peminjaman tidak bentrok.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.equipment.index') }}" class="btn btn-secondary">Kembali ke Inventaris</a>
    </div>
</div>

<div class="card" style="max-width: 880px;">
    <div class="card-body">
        <form
            method="POST"
            action="{{ $isEdit ? route('admin.equipment.update', $equipment) : route('admin.equipment.store') }}"
            enctype="multipart/form-data"
            data-prevent-double-submit
        >
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="grid-2">
                <div class="form-group">
                    <label for="name" class="form-label">Nama Alat <span class="required">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $equipment->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="Contoh: Kamera Sony Alpha a6400 Kit"
                        required
                    >
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="category_id" class="form-label">Kategori <span class="required">*</span></label>
                    <select id="category_id" name="category_id" class="form-control @error('category_id') is-invalid @enderror" required>
                        <option value="">Pilih Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) old('category_id', $equipment->category_id) === (string) $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }} ({{ $cat->code_prefix }})
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="inventory_code" class="form-label">Kode Unit Unik <span class="required">*</span></label>
                    <input
                        type="text"
                        id="inventory_code"
                        name="inventory_code"
                        value="{{ old('inventory_code', $equipment->inventory_code) }}"
                        class="form-control @error('inventory_code') is-invalid @enderror"
                        placeholder="Contoh: CAM-SNY-005"
                        style="font-family: var(--font-mono); text-transform: uppercase;"
                        required
                    >
                    @error('inventory_code')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="brand" class="form-label">Merk</label>
                    <input
                        type="text"
                        id="brand"
                        name="brand"
                        value="{{ old('brand', $equipment->brand) }}"
                        class="form-control @error('brand') is-invalid @enderror"
                        placeholder="Contoh: Sony, Epson, Rode"
                    >
                    @error('brand')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="location" class="form-label">Lokasi Penyimpanan</label>
                    <input
                        type="text"
                        id="location"
                        name="location"
                        value="{{ old('location', $equipment->location) }}"
                        class="form-control @error('location') is-invalid @enderror"
                        placeholder="Contoh: Lab Multimedia Gd. B Lt. 2 - Lemari A1"
                    >
                    @error('location')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="specifications" class="form-label">Kelengkapan &amp; Spesifikasi Singkat</label>
                    <input
                        type="text"
                        id="specifications"
                        name="specifications"
                        value="{{ old('specifications', $equipment->specifications) }}"
                        class="form-control @error('specifications') is-invalid @enderror"
                        placeholder="Contoh: 2 Baterai + Memori 64GB + Tas"
                    >
                    @error('specifications')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="condition" class="form-label">Kondisi Fisik <span class="required">*</span></label>
                    <select id="condition" name="condition" class="form-control @error('condition') is-invalid @enderror" required>
                        <option value="baik" {{ old('condition', $equipment->condition) === 'baik' ? 'selected' : '' }}>Baik</option>
                        <option value="rusak_ringan" {{ old('condition', $equipment->condition) === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                        <option value="rusak_berat" {{ old('condition', $equipment->condition) === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
                    </select>
                    @error('condition')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="operational_status" class="form-label">Status Ketersediaan <span class="required">*</span></label>
                    @php
                        $isLocked = $isEdit && $equipment->activeLoanItem !== null;
                    @endphp
                    @if($isLocked)
                        <input type="hidden" name="operational_status" value="{{ $equipment->operational_status }}">
                        <input type="text" id="operational_status" class="form-control" value="{{ $equipment->statusLabel() }} ({{ $equipment->activeLoanItem->loan?->loan_code }})" disabled>
                        <span class="form-hint">Diatur otomatis selama alat sedang dalam transaksi peminjaman.</span>
                    @else
                        <select id="operational_status" name="operational_status" class="form-control @error('operational_status') is-invalid @enderror" required>
                            <option value="tersedia" {{ old('operational_status', $equipment->operational_status) === 'tersedia' ? 'selected' : '' }}>Tersedia (Siap Dipinjam)</option>
                            <option value="perawatan" {{ old('operational_status', $equipment->operational_status) === 'perawatan' ? 'selected' : '' }}>Sedang Diservis</option>
                            <option value="nonaktif" {{ old('operational_status', $equipment->operational_status) === 'nonaktif' ? 'selected' : '' }}>Arsip / Nonaktif</option>
                        </select>
                    @endif
                    @error('operational_status')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Keterangan Penggunaan (Opsional)</label>
                <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" placeholder="Keterangan fungsi alat atau panduan pemakaian singkat...">{{ old('description', $equipment->description) }}</textarea>
                @error('description')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="notes" class="form-label">Catatan Servis / Teknisi (Opsional)</label>
                <textarea id="notes" name="notes" class="form-control @error('notes') is-invalid @enderror" style="min-height: 70px;" placeholder="Catatan pemeriksaan atau riwayat perbaikan...">{{ old('notes', $equipment->notes) }}</textarea>
                @error('notes')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="image" class="form-label">Foto Alat (Opsional)</label>
                @if($isEdit && $equipment->imageUrl())
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.7rem;">
                        <img src="{{ $equipment->imageUrl() }}" alt="Foto {{ $equipment->name }}" width="110" height="72" style="width: 110px; height: 72px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color);">
                        @if(! str_starts_with((string) $equipment->image_path, '/images/'))
                            <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.86rem; color: var(--danger-text);">
                                <input type="checkbox" name="remove_image" value="1"> Hapus foto saat ini
                            </label>
                        @endif
                    </div>
                @endif
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control @error('image') is-invalid @enderror">
                <span class="form-hint">Format JPG, PNG, atau WEBP, maksimal 2 MB.</span>
                @error('image')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div style="display: flex; gap: 0.65rem; padding-top: 0.5rem; flex-wrap: wrap;">
                <button type="submit" class="btn btn-primary btn-lg" data-loading-text="Menyimpan...">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Alat Baru' }}
                </button>
                <a href="{{ route('admin.equipment.index') }}" class="btn btn-secondary btn-lg">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
