@extends('layouts.app')

@section('title', 'Pengelolaan Kategori Alat')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pengelolaan Kategori Alat</h1>
        <p class="page-description">Kelola pengelompokan jenis alat laboratorium dan kode prefiks inventaris.</p>
    </div>
</div>

<div class="grid-form-sidebar">
    <!-- Formulir Tambah / Edit Kategori -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $editingCategory ? 'Edit Kategori: ' . $editingCategory->name : 'Tambah Kategori Baru' }}</h2>
                <p class="card-subtitle">{{ $editingCategory ? 'Perbarui informasi kategori alat' : 'Buat kategori baru untuk pengelompokan unit alat' }}</p>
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
                    <label for="code_prefix" class="form-label">Kode Prefiks Inventaris <span class="required">*</span></label>
                    <input
                        type="text"
                        id="code_prefix"
                        name="code_prefix"
                        value="{{ old('code_prefix', $editingCategory?->code_prefix) }}"
                        class="form-control @error('code_prefix') is-invalid @enderror"
                        placeholder="Contoh: CAM, PRJ, MIC, TRP, LPT"
                        maxlength="10"
                        required
                    >
                    <span class="form-hint">Digunakan sebagai standar penamaan kode unit (misal: CAM-SNY-001).</span>
                    @error('code_prefix')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Deskripsi Kategori</label>
                    <textarea
                        id="description"
                        name="description"
                        class="form-control @error('description') is-invalid @enderror"
                        placeholder="Penjelasan singkat cakupan alat dalam kategori ini..."
                    >{{ old('description', $editingCategory?->description) }}</textarea>
                    @error('description')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div style="display: flex; gap: 0.5rem;">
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

    <!-- Tabel Daftar Kategori -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Kategori Terdaftar ({{ $categories->total() }})</h2>
                <p class="card-subtitle">Kategori yang masih memiliki unit alat tidak dapat dihapus demi menjaga integritas relasi.</p>
            </div>
            <form method="GET" action="{{ route('admin.categories.index') }}" style="display: flex; gap: 0.4rem;">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari kategori..." style="width: 190px;">
                <button type="submit" class="btn btn-sm btn-secondary">Cari</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Prefiks</th>
                        <th>Nama &amp; Deskripsi Kategori</th>
                        <th>Total Unit</th>
                        <th>Tersedia</th>
                        <th>Dipinjam/Reservasi</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td><span class="code-badge">{{ $category->code_prefix }}</span></td>
                            <td>
                                <div style="font-weight: 600;">{{ $category->name }}</div>
                                <div style="font-size: 0.78rem; color: var(--text-secondary);">{{ $category->description ?: '-' }}</div>
                            </td>
                            <td><strong>{{ $category->equipment_count }}</strong> unit</td>
                            <td><span class="badge badge-success">{{ $category->available_equipment_count }}</span></td>
                            <td><span class="badge badge-info">{{ $category->borrowed_equipment_count }}</span></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.4rem;">
                                    <a href="{{ route('admin.categories.index', ['edit' => $category->id]) }}" class="btn btn-sm btn-secondary">Edit</a>
                                    @if($category->equipment_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-prevent-double-submit data-confirm="Hapus kategori {{ $category->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger-outline">Hapus</button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.equipment.index', ['category_id' => $category->id]) }}" class="btn btn-sm btn-secondary" title="Lihat unit dalam kategori ini">Lihat Unit</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">Belum ada kategori yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('partials.pagination', ['paginator' => $categories])
@endsection

