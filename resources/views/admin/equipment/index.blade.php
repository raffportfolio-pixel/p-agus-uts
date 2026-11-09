@extends('layouts.app')

@section('title', 'Pengelolaan Unit Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pengelolaan Inventaris Unit Alat</h1>
        <p class="page-description">
            Kelola setiap fisik unit alat dengan kode inventaris unik, kondisi fisik, lokasi penyimpanan, serta status operasionalnya.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Kelola Kategori</a>
        <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Unit Alat Baru</a>
    </div>
</div>

<!-- Filter Bar -->
<form method="GET" action="{{ route('admin.equipment.index') }}" class="filter-bar">
    <div class="filter-group" style="flex: 2; min-width: 220px;">
        <label for="q" class="filter-label">Cari Kode Inventaris / Nama / Merk / Lokasi</label>
        <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Contoh: CAM-SNY-001, Sony, Proyektor...">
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
        <label for="status" class="filter-label">Status Operasional</label>
        <select id="status" name="status" class="form-control">
            <option value="">Semua Status</option>
            <option value="tersedia" {{ $filters['status'] === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
            <option value="direservasi" {{ $filters['status'] === 'direservasi' ? 'selected' : '' }}>Direservasi</option>
            <option value="dipinjam" {{ $filters['status'] === 'dipinjam' ? 'selected' : '' }}>Sedang Dipinjam</option>
            <option value="perawatan" {{ $filters['status'] === 'perawatan' ? 'selected' : '' }}>Dalam Perawatan</option>
            <option value="nonaktif" {{ $filters['status'] === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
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

    <div style="display: flex; gap: 0.45rem;">
        <button type="submit" class="btn btn-primary">Filter</button>
        @if($filters['q'] || $filters['category_id'] || $filters['status'] || $filters['condition'])
            <a href="{{ route('admin.equipment.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="card">
    @if($equipmentList->isEmpty())
        <div class="empty-state">
            <div class="empty-state-title">Tidak ada unit alat yang ditemukan</div>
            <p class="empty-state-desc">Ubah kata kunci pencarian atau tambahkan unit inventaris baru.</p>
            <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Unit Alat</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode Unit</th>
                        <th>Nama Unit &amp; Spesifikasi</th>
                        <th>Kategori &amp; Lokasi</th>
                        <th>Kondisi Fisik</th>
                        <th>Status Operasional</th>
                        <th>Riwayat</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($equipmentList as $unit)
                        <tr>
                            <td>
                                <span class="code-badge">{{ $unit->inventory_code }}</span>
                            </td>
                            <td>
                                <div style="font-weight: 600;">
                                    <a href="{{ route('catalog.show', $unit) }}" style="color: var(--text-primary);">{{ $unit->name }}</a>
                                </div>
                                <div style="font-size: 0.78rem; color: var(--text-secondary);">
                                    {{ Str::limit($unit->specifications ?: $unit->description, 65) }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 500;">{{ $unit->category?->name }}</div>
                                <div style="font-size: 0.76rem; color: var(--text-muted);">{{ $unit->location ?: '-' }}</div>
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'condition', 'value' => $unit->condition])
                            </td>
                            <td>
                                @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $unit->operational_status])
                                @if($unit->activeLoanItem && $unit->activeLoanItem->loan)
                                    <div style="font-size: 0.73rem; color: var(--text-muted); margin-top: 0.2rem;">
                                        Oleh: <a href="{{ route('admin.loans.show', $unit->activeLoanItem->loan) }}">{{ $unit->activeLoanItem->loan->loan_code }}</a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span style="font-size: 0.82rem; color: var(--text-secondary);">{{ $unit->loan_items_count }}x transaksi</span>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                    <a href="{{ route('admin.equipment.edit', $unit) }}" class="btn btn-sm btn-secondary">Edit</a>

                                    @if($unit->operational_status === \App\Models\Equipment::STATUS_MAINTENANCE)
                                        <form method="POST" action="{{ route('admin.equipment.complete-maintenance', $unit) }}" data-prevent-double-submit>
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success" title="Tandai perawatan selesai & kembalikan ke Tersedia">
                                                Selesai Rawat
                                            </button>
                                        </form>
                                    @endif

                                    @if(! $unit->activeLoanItem)
                                        @if($unit->loan_items_count > 0)
                                            <form method="POST" action="{{ route('admin.equipment.toggle-active', $unit) }}" data-prevent-double-submit data-confirm="Ubah status aktif unit {{ $unit->inventory_code }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $unit->operational_status === 'nonaktif' ? 'btn-primary' : 'btn-danger-outline' }}">
                                                    {{ $unit->operational_status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.equipment.destroy', $unit) }}" data-prevent-double-submit data-confirm="Hapus unit {{ $unit->inventory_code }}?">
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

