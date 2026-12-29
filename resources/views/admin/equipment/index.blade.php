@extends('layouts.app')

@section('title', 'Inventaris Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Inventaris Alat Laboratorium</h1>
        <p class="page-description">
            Kelola daftar unit fisik alat, kondisi, lokasi simpan, serta kategori pengelompokannya.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Alat Baru</a>
    </div>
</div>

<!-- Sub-navigasi yang menggabungkan Unit Alat, Kategori, dan Pratinjau Katalog -->
<nav class="subnav" aria-label="Menu Inventaris">
    <a href="{{ route('admin.equipment.index') }}" class="subnav-link active" aria-current="page">
        Daftar Unit Alat
    </a>
    <a href="{{ route('admin.categories.index') }}" class="subnav-link">
        Kategori Alat
    </a>
    <a href="{{ route('catalog.index') }}" class="subnav-link">
        Tampilan Katalog
    </a>
</nav>

<form method="GET" action="{{ route('admin.equipment.index') }}" class="filter-bar">
    <div class="filter-group" style="flex: 2; min-width: 220px;">
        <label for="q" class="filter-label">Cari nama alat, merk, lokasi, atau kode unit</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Ketik Sony, Proyektor, CAM-SNY-001...">
    </div>

    <div class="filter-group">
        <label for="category_id" class="filter-label">Kategori</label>
        <select id="category_id" name="category_id" class="form-control">
            <option value="">Semua Kategori</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ (string) $filters['category_id'] === (string) $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="filter-group">
        <label for="status" class="filter-label">Status</label>
        <select id="status" name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="tersedia" {{ $filters['status'] === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
            <option value="direservasi" {{ $filters['status'] === 'direservasi' ? 'selected' : '' }}>Dipesan</option>
            <option value="dipinjam" {{ $filters['status'] === 'dipinjam' ? 'selected' : '' }}>Dipinjam</option>
            <option value="perawatan" {{ $filters['status'] === 'perawatan' ? 'selected' : '' }}>Diservis</option>
            <option value="nonaktif" {{ $filters['status'] === 'nonaktif' ? 'selected' : '' }}>Arsip</option>
        </select>
    </div>

    <div class="filter-group">
        <label for="condition" class="filter-label">Kondisi</label>
        <select id="condition" name="condition" class="form-control">
            <option value="">Semua Kondisi</option>
            <option value="baik" {{ $filters['condition'] === 'baik' ? 'selected' : '' }}>Baik</option>
            <option value="rusak_ringan" {{ $filters['condition'] === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
            <option value="rusak_berat" {{ $filters['condition'] === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
        </select>
    </div>

    <div style="display: flex; gap: 0.5rem;">
        <button type="submit" class="btn btn-primary">Terapkan</button>
        @if($filters['q'] || $filters['category_id'] || $filters['status'] || $filters['condition'])
            <a href="{{ route('admin.equipment.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card">
    @if($equipmentList->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada alat yang ditemukan</div>
            <p class="empty-state-desc">Ubah kata kunci pencarian atau tambahkan unit alat baru ke inventaris.</p>
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Alat Baru</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama &amp; Kode Alat</th>
                        <th>Kategori &amp; Lokasi</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($equipmentList as $unit)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">
                                    <a href="{{ route('catalog.show', $unit) }}" style="color: var(--text-primary);">{{ $unit->name }}</a>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; margin-top: 0.2rem; flex-wrap: wrap;">
                                    <span class="code-badge">{{ $unit->inventory_code }}</span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $unit->loan_items_count }}x dipinjam</span>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600;">{{ $unit->category?->name }}</div>
                                <div style="font-size: 0.82rem; color: var(--text-muted);">{{ $unit->location ?: '-' }}</div>
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $unit->operational_status])
                                @if($unit->activeLoanItem && $unit->activeLoanItem->loan)
                                    <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        Transaksi: <a href="{{ route('admin.loans.show', $unit->activeLoanItem->loan) }}">{{ $unit->activeLoanItem->loan->loan_code }}</a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    <a href="{{ route('admin.equipment.edit', $unit) }}" class="btn btn-sm btn-secondary">Edit</a>

                                    @if($unit->operational_status === \App\Models\Equipment::STATUS_MAINTENANCE)
                                        <form method="POST" action="{{ route('admin.equipment.complete-maintenance', $unit) }}" data-prevent-double-submit>
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Selesai Servis</button>
                                        </form>
                                    @endif

                                    @if(! $unit->activeLoanItem)
                                        @if($unit->loan_items_count > 0)
                                            <form method="POST" action="{{ route('admin.equipment.toggle-active', $unit) }}" data-prevent-double-submit data-confirm="Ubah status aktif {{ $unit->name }} ({{ $unit->inventory_code }})?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $unit->operational_status === 'nonaktif' ? 'btn-primary' : 'btn-danger-outline' }}">
                                                    {{ $unit->operational_status === 'nonaktif' ? 'Aktifkan' : 'Arsipkan' }}
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.equipment.destroy', $unit) }}" data-prevent-double-submit data-confirm="Hapus unit {{ $unit->name }} ({{ $unit->inventory_code }})?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger-outline">Hapus</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@include('partials.pagination', ['paginator' => $equipmentList])
@endsection
