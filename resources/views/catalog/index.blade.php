@extends('layouts.app')

@section('title', 'Katalog Alat Kampus')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Katalog Inventaris Alat Kampus</h1>
        <p class="page-description">
            Tersedia <strong>{{ $availableTotal }} unit siap dipinjam</strong>. Setiap fisik alat memiliki kode inventaris unik untuk memastikan pelacakan dan reservasi yang akurat.
        </p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->isMahasiswa())
            <a href="{{ route('student.loans.create') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Ajukan Peminjaman
            </a>
        @else
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Unit Alat
            </a>
        @endif
    </div>
</div>

<!-- Filter & Pencarian -->
<form method="GET" action="{{ route('catalog.index') }}" class="filter-bar">
    <div class="filter-group" style="flex: 2; min-width: 240px;">
        <label for="q" class="filter-label">Cari Kode Unit / Nama / Merk / Lokasi</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Contoh: CAM-SNY-001, Sony a6400, Epson, Lab Multimedia...">
    </div>

    <div class="filter-group">
        <label for="category_id" class="filter-label">Kategori Alat</label>
        <select id="category_id" name="category_id" class="form-control">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ (string) $filters['category_id'] === (string) $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }} ({{ $cat->available_count }} tersedia)
                </option>
            @endforeach
        </select>
    </div>

    <div class="filter-group">
        <label for="status" class="filter-label">Status Ketersediaan</label>
        <select id="status" name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="tersedia" {{ $filters['status'] === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
            <option value="direservasi" {{ $filters['status'] === 'direservasi' ? 'selected' : '' }}>Direservasi</option>
            <option value="dipinjam" {{ $filters['status'] === 'dipinjam' ? 'selected' : '' }}>Sedang Dipinjam</option>
            <option value="perawatan" {{ $filters['status'] === 'perawatan' ? 'selected' : '' }}>Dalam Perawatan</option>
        </select>
    </div>

    <div class="filter-group">
        <label for="condition" class="filter-label">Kondisi Fisik</label>
        <select id="condition" name="condition" class="form-control">
            <option value="">Semua Kondisi</option>
            <option value="baik" {{ $filters['condition'] === 'baik' ? 'selected' : '' }}>Kondisi Baik</option>
            <option value="rusak_ringan" {{ $filters['condition'] === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
            <option value="rusak_berat" {{ $filters['condition'] === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
        </select>
    </div>

    <div style="display: flex; gap: 0.45rem;">
        <button type="submit" class="btn btn-primary">Filter</button>
        @if($filters['q'] || $filters['category_id'] || $filters['status'] || $filters['condition'])
            <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

@if($equipmentList->isEmpty())
    <div class="card">
        <div class="empty-state">
            <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted);"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <div class="empty-state-title">Tidak ada unit alat yang cocok dengan pencarian Anda</div>
            <p class="empty-state-desc">
                Coba gunakan kata kunci yang lebih umum atau hapus filter status/kategori untuk melihat seluruh inventaris laboratorium.
            </p>
            <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Tampilkan Semua Unit</a>
        </div>
    </div>
@else
    <div class="catalog-grid">
        @foreach($equipmentList as $unit)
            <article class="equipment-card">
                <div class="equipment-card-media">
                    @if($unit->imageUrl())
                        <img src="{{ $unit->imageUrl() }}" alt="{{ $unit->name }} ({{ $unit->inventory_code }})" loading="lazy">
                    @else
                        <div style="color: var(--text-muted); font-size: 0.85rem;">Tidak ada foto</div>
                    @endif
                    <div class="equipment-card-badges">
                        <span class="code-badge">{{ $unit->inventory_code }}</span>
                        @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $unit->operational_status])
                    </div>
                </div>

                <div class="equipment-card-body">
                    <div class="equipment-category-tag">{{ $unit->category?->name ?? 'Inventaris Umum' }}</div>
                    <h2 class="equipment-card-title">
                        <a href="{{ route('catalog.show', $unit) }}" style="color: inherit;">{{ $unit->name }}</a>
                    </h2>
                    <div class="equipment-card-specs">
                        {{ $unit->specifications ?: $unit->description }}
                    </div>

                    <div class="equipment-meta-list">
                        <div class="equipment-meta-row">
                            <span>Kondisi Unit:</span>
                            @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                        </div>
                        <div class="equipment-meta-row">
                            <span>Lokasi Simpan:</span>
                            <strong style="color: var(--text-primary); text-align: right;">{{ Str::limit($unit->location ?? '-', 32) }}</strong>
                        </div>
                        @if($unit->activeLoanItem && $unit->activeLoanItem->loan)
                            <div class="equipment-meta-row">
                                <span>Terikat Sampai:</span>
                                <span style="color: var(--warning-text); font-weight: 600;">
                                    {{ $unit->activeLoanItem->loan->due_date?->format('d M Y') }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="equipment-card-footer">
                    <a href="{{ route('catalog.show', $unit) }}" class="btn btn-sm btn-secondary">Lihat Detail</a>

                    @if(auth()->user()->isMahasiswa())
                        @if($unit->isAvailableForLoan())
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; font-weight: 600; color: var(--accent); cursor: pointer;">
                                    <input type="checkbox" class="js-catalog-select" value="{{ $unit->id }}" style="width: 16px; height: 16px; accent-color: var(--accent);">
                                    Pilih Unit
                                </label>
                                <a href="{{ route('student.loans.create', ['equipment_id' => $unit->id]) }}" class="btn btn-sm btn-primary">
                                    Ajukan
                                </a>
                            </div>
                        @else
                            <span style="font-size: 0.78rem; color: var(--text-muted); font-weight: 500;">Tidak dapat diajukan</span>
                        @endif
                    @else
                        <a href="{{ route('admin.equipment.edit', $unit) }}" class="btn btn-sm btn-secondary">Kelola Unit</a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if(auth()->user()->isMahasiswa())
        <div id="catalog-selection-tray" class="floating-selection-bar" style="display: none;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span class="badge badge-info" id="catalog-tray-count">0 unit dipilih</span>
                <span style="font-size: 0.9rem;">Lanjutkan untuk mengisi tanggal pengambilan dan keperluan peminjaman.</span>
            </div>
            <a id="catalog-tray-link" data-base-url="{{ route('student.loans.create') }}" href="{{ route('student.loans.create') }}" class="btn btn-primary">
                Ajukan Peminjaman untuk Unit Terpilih &rarr;
            </a>
        </div>
    @endif

    @include('partials.pagination', ['paginator' => $equipmentList])
@endif
@endsection

