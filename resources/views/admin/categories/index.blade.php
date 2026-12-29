@extends('layouts.app')

@section('title', 'Kategori Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Inventaris Alat Laboratorium</h1>
        <p class="page-description">Kelola pengelompokan jenis alat dan kode awalannya (misal CAM untuk kamera).</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.equipment.create') }}" class="btn btn-primary">+ Tambah Alat Baru</a>
    </div>
</div>

<nav class="subnav" aria-label="Menu Inventaris">
    <a href="{{ route('admin.equipment.index') }}" class="subnav-link">
        Daftar Unit Alat
    </a>
    <a href="{{ route('admin.categories.index') }}" class="subnav-link active" aria-current="page">
        Kategori Alat
    </a>
    <a href="{{ route('catalog.index') }}" class="subnav-link">
        Tampilan Katalog
    </a>
</nav>

<div class="grid-form-sidebar">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $editingCategory ? 'Edit Kategori: ' . $editingCategory->name : 'Tambah Kategori Baru' }}</h2>
            </div>
        </div>
        <div class="card-body">
            <form
                method="POST"
                action="{{ $editingCategory ? route('admin.categories.update', $editingCategory) : route('admin.categories.store') }}"
                data-prevent-double-submit
            >
                @csrf
                @if($editingCategory)
                    @method('PUT')
                @endif

                <div class="form-group">
                    <label for="name" class="form-label">Nama Kategori <span class="required">*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $editingCategory?->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="Contoh: Kamera & Fotografi"
                        required
                    >
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="code_prefix" class="form-label">Kode Awalan <span class="required">*</span></label>
                    <input
                        type="text"
                        id="code_prefix"
                        name="code_prefix"
                        value="{{ old('code_prefix', $editingCategory?->code_prefix) }}"
                        class="form-control @error('code_prefix') is-invalid @enderror"
                        placeholder="Contoh: CAM, PRJ, MIC"
                        maxlength="10"
                        required
                    >
                    <span class="form-hint">Dipakai untuk awalan kode alat (contoh: CAM-SNY-001).</span>
                    @error('code_prefix')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Deskripsi Singkat</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="Contoh: Kamera, lensa, dan perlengkapan foto/video..."
                    >{{ old('description', $editingCategory?->description) }}</textarea>
                    @error('description')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div style="display: flex; gap: 0.55rem; flex-wrap: wrap;">
                    <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">
                        {{ $editingCategory ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                    </button>
                    @if($editingCategory)
                        <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Batal</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Kategori ({{ $categories->total() }})</h2>
            </div>
            <form method="GET" action="{{ route('admin.categories.index') }}" style="display: flex; gap: 0.45rem; align-items: center;">
                <label for="cat-q" class="sr-only">Cari kategori</label>
                <input type="text" id="cat-q" name="q" value="{{ $search }}" class="form-control" placeholder="Cari kategori..." style="width: 190px;">
                <button type="submit" class="btn btn-sm btn-secondary">Cari</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Jumlah Alat</th>
                        <th>Siap Pakai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.45rem;">
                                    <span class="code-badge">{{ $category->code_prefix }}</span>
                                    <strong style="color: var(--text-primary);">{{ $category->name }}</strong>
                                </div>
                                @if($category->description)
                                    <div style="font-size: 0.82rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ $category->description }}</div>
                                @endif
                            </td>
                            <td><strong>{{ $category->equipment_count }}</strong> unit</td>
                            <td><span class="badge badge-success">{{ $category->available_equipment_count }} tersedia</span></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                    <a href="{{ route('admin.categories.index', ['edit' => $category->id]) }}" class="btn btn-sm btn-secondary">Edit</a>
                                    @if($category->equipment_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-prevent-double-submit data-confirm="Hapus kategori {{ $category->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger-outline">Hapus</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.equipment.index', ['category_id' => $category->id]) }}" class="btn btn-sm btn-secondary">Lihat Alat</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 2rem; color: var(--text-muted);">Belum ada kategori alat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('partials.pagination', ['paginator' => $categories])
@endsection
