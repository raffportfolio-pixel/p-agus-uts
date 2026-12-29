@extends('layouts.app')

@section('title', 'Katalog Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ auth()->user()->isAdmin() ? 'Inventaris Alat Laboratorium' : 'Cari Alat Laboratorium' }}</h1>
        <p class="page-description">
            Saat ini tersedia <strong>{{ $availableTotal }} unit alat siap dipinjam</strong>. Pilih alat untuk melihat detail atau langsung ajukan peminjaman.
        </p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->isMahasiswa())
            <a href="{{ route('student.loans.create') }}" class="btn btn-primary">+ Pinjam Beberapa Alat</a>
        @else
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Alat Baru</a>
        @endif
    </div>
</div>

@if(auth()->user()->isAdmin())
    <nav class="subnav" aria-label="Menu Inventaris">
        <a href="{{ route('admin.equipment.index') }}" class="subnav-link">
            Daftar Unit Alat
        </a>
        <a href="{{ route('admin.categories.index') }}" class="subnav-link">
            Kategori Alat
        </a>
        <a href="{{ route('catalog.index') }}" class="subnav-link active" aria-current="page">
            Tampilan Katalog
        </a>
    </nav>
@endif

<form method="GET" action="{{ route('catalog.index') }}" class="filter-bar">
    <div class="filter-group" style="flex: 2; min-width: 230px;">
        <label for="q" class="filter-label">Cari nama alat, merk, lokasi, atau kode</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Ketik Kamera Sony, Proyektor, Mikrofon...">
    </div>

    <div class="filter-group">
        <label for="category_id" class="filter-label">Kategori</label>
        <select id="category_id" name="category_id" class="form-control">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ (string) $filters['category_id'] === (string) $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }} ({{ $cat->available_count }} siap)
                </option>
            @endforeach
        </select>
    </div>

    <div class="filter-group">
        <label for="status" class="filter-label">Ketersediaan</label>
        <select id="status" name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="tersedia" {{ $filters['status'] === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
            <option value="direservasi" {{ $filters['status'] === 'direservasi' ? 'selected' : '' }}>Dipesan</option>
            <option value="dipinjam" {{ $filters['status'] === 'dipinjam' ? 'selected' : '' }}>Sedang Dipinjam</option>
            <option value="perawatan" {{ $filters['status'] === 'perawatan' ? 'selected' : '' }}>Sedang Diservis</option>
        </select>
    </div>

    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primary">Cari</button>
        @if($filters['q'] || $filters['category_id'] || $filters['status'] || $filters['condition'])
            <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

@if($equipmentList->isEmpty())
    <div class="card">
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada alat yang cocok dengan pencarian Anda</div>
            <p class="empty-state-desc">
                Coba gunakan kata kunci lain atau hapus filter kategori dan ketersediaan.
            </p>
            <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Tampilkan Semua Alat</a>
        </div>
    </div>
@else
    <div class="catalog-grid">
        @foreach($equipmentList as $unit)
            <article class="equipment-card">
                <div class="equipment-card-media">
                    @if($unit->imageUrl())
                        <img
                            src="{{ $unit->imageUrl() }}"
                            alt="{{ $unit->name }} ({{ $unit->inventory_code }})"
                            width="600"
                            height="380"
                            @if($loop->index < 3) fetchpriority="high" @else loading="lazy" @endif
                        >
                    @else
                        <div style="color: var(--text-muted); font-size: 0.88rem;">Belum ada foto</div>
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
                        {{ Str::limit($unit->specifications ?: $unit->description, 95) }}
                    </div>

                    <div class="equipment-meta-list">
                        <div class="equipment-meta-row">
                            <span>Kondisi:</span>
                            @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                        </div>
                        <div class="equipment-meta-row">
                            <span>Lokasi:</span>
                            <strong style="color: var(--text-primary); text-align: right;">{{ Str::limit($unit->location ?? '-', 30) }}</strong>
                        </div>
                        @if($unit->activeLoanItem && $unit->activeLoanItem->loan)
                            <div class="equipment-meta-row">
                                <span>Dipakai sampai:</span>
                                <strong style="color: var(--warning-text);">
                                    {{ $unit->activeLoanItem->loan->due_date?->format('d M Y') }}
                                </strong>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="equipment-card-footer">
                    <a href="{{ route('catalog.show', $unit) }}" class="btn btn-sm btn-secondary">Detail</a>

                    @if(auth()->user()->isMahasiswa())
                        @if($unit->isAvailableForLoan())
                            <div style="display: flex; align-items: center; gap: 0.55rem;">
                                <label style="display: inline-flex; align-items: center; gap: 0.4rem; min-height: 44px; padding: 0 0.35rem; font-size: 0.85rem; font-weight: 600; color: var(--accent);">
                                    <input type="checkbox" class="js-catalog-select" value="{{ $unit->id }}" style="width: 18px; height: 18px; accent-color: var(--accent);">
                                    <span>Pilih</span>
                                </label>
                                <a href="{{ route('student.loans.create', ['equipment_id' => $unit->id]) }}" class="btn btn-sm btn-primary">
                                    Pinjam
                                </a>
                            </div>
                        @else
                            <span style="font-size: 0.83rem; color: var(--text-muted); font-weight: 600;">Sedang tidak tersedia</span>
                        @endif
                    @else
                        <a href="{{ route('admin.equipment.edit', $unit) }}" class="btn btn-sm btn-secondary">Edit Alat</a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if(auth()->user()->isMahasiswa())
        <div id="catalog-selection-tray" class="floating-selection-bar" style="display: none;">
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span class="badge badge-info" id="catalog-tray-count">0 alat dipilih</span>
                <span style="font-size: 0.92rem;">Lanjutkan untuk mengisi tanggal ambil dan keperluan peminjaman.</span>
            </div>
            <a id="catalog-tray-link" data-base-url="{{ route('student.loans.create') }}" href="{{ route('student.loans.create') }}" class="btn btn-primary">
                Lanjut Pinjam Alat Terpilih
            </a>
        </div>
    @endif

    @include('partials.pagination', ['paginator' => $equipmentList])
@endif
@endsection
