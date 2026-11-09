@extends('layouts.app')

@section('title', $equipment->inventory_code . ' — ' . $equipment->name)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('catalog.index') }}">Katalog Alat</a>
    <span>/</span>
    <span>{{ $equipment->category?->name }}</span>
    <span>/</span>
    <span>{{ $equipment->inventory_code }}</span>
</div>

<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
            <span class="code-badge">{{ $equipment->inventory_code }}</span>
            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $equipment->operational_status])
            @include('partials.status-badge', ['type' => 'condition', 'value' => $equipment->condition])
        </div>
        <h1 class="page-title">{{ $equipment->name }}</h1>
        <p class="page-description">Kategori: <strong>{{ $equipment->category?->name }}</strong> &bull; Merk: <strong>{{ $equipment->brand ?: '-' }}</strong></p>
    </div>

    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">&larr; Kembali ke Katalog</a>
        @if(auth()->user()->isMahasiswa() && $equipment->isAvailableForLoan())
            <a href="{{ route('student.loans.create', ['equipment_id' => $equipment->id]) }}" class="btn btn-primary">
                Ajukan Peminjaman Unit Ini
            </a>
        @elseif(auth()->user()->isAdmin())
            <a href="{{ route('admin.equipment.edit', $equipment) }}" class="btn btn-primary">
                Edit Data Unit
            </a>
        @endif
    </div>
</div>

<div class="grid-sidebar">
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Spesifikasi &amp; Detail Teknis Unit</h2>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 240px 1fr; gap: 1.5rem; align-items: start;" class="grid-2">
                    <div style="background: var(--bg-subtle); border: 1px solid var(--border-color); border-radius: var(--radius-md); overflow: hidden; display: flex; align-items: center; justify-content: center; min-height: 180px;">
                        @if($equipment->imageUrl())
                            <img src="{{ $equipment->imageUrl() }}" alt="{{ $equipment->name }}" style="width: 100%; height: auto; display: block;">
                        @else
                            <span style="color: var(--text-muted); font-size: 0.85rem;">Tidak ada gambar</span>
                        @endif
                    </div>

                    <div>
                        <table class="data-table" style="border: 1px solid var(--border-color);">
                            <tbody>
                                <tr>
                                    <th style="width: 170px;">Kode Inventaris Unit</th>
                                    <td><span class="code-badge">{{ $equipment->inventory_code }}</span></td>
                                </tr>
                                <tr>
                                    <th>Kategori</th>
                                    <td>{{ $equipment->category?->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Merk / Pabrikan</th>
                                    <td>{{ $equipment->brand ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Spesifikasi &amp; Kelengkapan</th>
                                    <td>{{ $equipment->specifications ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Lokasi Penyimpanan</th>
                                    <td>{{ $equipment->location ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Kondisi Saat Ini</th>
                                    <td>@include('partials.status-badge', ['type' => 'condition', 'value' => $equipment->condition])</td>
                                </tr>
                                <tr>
                                    <th>Status Operasional</th>
                                    <td>@include('partials.status-badge', ['type' => 'equipment_status', 'value' => $equipment->operational_status])</td>
                                </tr>
                            </tbody>
                        </table>

                        @if($equipment->description)
                            <div style="margin-top: 1rem;">
                                <div style="font-size: 0.82rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.25rem;">Deskripsi Penggunaan:</div>
                                <p style="margin: 0; font-size: 0.9rem; color: var(--text-primary);">{{ $equipment->description }}</p>
                            </div>
                        @endif

                        @if($equipment->notes)
                            <div class="alert alert-warning" style="margin-top: 1rem; margin-bottom: 0;">
                                <div>
                                    <strong>Catatan Teknis / Perawatan:</strong><br>
                                    {{ $equipment->notes }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat Penggunaan Unit -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Riwayat Peminjaman Unit Ini</h2>
                    <p class="card-subtitle">Catatan jejak penggunaan dan kondisi pengembalian unit {{ $equipment->inventory_code }}</p>
                </div>
            </div>
            @if($equipment->loanItems->isEmpty())
                <div class="empty-state">
                    <div class="empty-state-title">Belum ada riwayat peminjaman</div>
                    <p class="empty-state-desc">Unit inventaris ini belum pernah tercatat dalam transaksi peminjaman.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>Tanggal Ambil &ndash; Batas Kembali</th>
                                <th>Status Transaksi</th>
                                <th>Kondisi Serah</th>
                                <th>Kondisi Kembali</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($equipment->loanItems as $item)
                                <tr>
                                    <td><span class="code-badge light">{{ $item->loan?->loan_code }}</span></td>
                                    <td>
                                        {{ $item->loan?->planned_pickup_date?->format('d M Y') }} &ndash;
                                        {{ $item->loan?->due_date?->format('d M Y') }}
                                    </td>
                                    <td>
                                        @if($item->loan)
                                            @include('partials.status-badge', ['type' => 'loan', 'value' => $item->loan->status, 'isOverdue' => $item->loan->isOverdue()])
                                        @endif
                                    </td>
                                    <td>{{ $item->conditionOnHandoverLabel() }}</td>
                                    <td>
                                        @if($item->returnRecord)
                                            @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord->condition_on_return])
                                        @else
                                            <span style="color: var(--text-muted); font-size: 0.82rem;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Sidebar Status & Unit Sejenis -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Status Ketersediaan</h2>
            </div>
            <div class="card-body">
                @if($equipment->isAvailableForLoan())
                    <div class="alert alert-success" style="margin-bottom: 1rem;">
                        <div>
                            <strong>Siap Dipinjam</strong><br>
                            Unit <code>{{ $equipment->inventory_code }}</code> saat ini berada di laboratorium dan bebas dari reservasi aktif.
                        </div>
                    </div>
                    @if(auth()->user()->isMahasiswa())
                        <a href="{{ route('student.loans.create', ['equipment_id' => $equipment->id]) }}" class="btn btn-primary btn-block">
                            Ajukan Peminjaman Sekarang
                        </a>
                    @endif
                @else
                    <div class="alert alert-warning" style="margin-bottom: 0;">
                        <div>
                            <strong>Tidak Tersedia untuk Pengajuan Baru</strong><br>
                            Status unit saat ini adalah <strong>{{ $equipment->statusLabel() }}</strong>.
                            @if($equipment->activeLoanItem?->loan)
                                Unit sedang terikat pada transaksi <code>{{ $equipment->activeLoanItem->loan->loan_code }}</code> hingga <strong>{{ $equipment->activeLoanItem->loan->due_date?->format('d M Y') }}</strong>.
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if($siblingUnits->isNotEmpty())
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Unit Lain di Kategori Ini</h2>
                        <p class="card-subtitle">Alternatif unit pada kategori {{ $equipment->category?->name }}</p>
                    </div>
                </div>
                <div class="card-body" style="display: flex; flex-direction: column; gap: 0.65rem;">
                    @foreach($siblingUnits as $sibling)
                        <a href="{{ route('catalog.show', $sibling) }}" style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; padding: 0.6rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-primary);">
                            <div>
                                <span class="code-badge light" style="margin-right: 0.35rem;">{{ $sibling->inventory_code }}</span>
                                <div style="font-size: 0.83rem; font-weight: 600; margin-top: 0.2rem;">{{ $sibling->name }}</div>
                            </div>
                            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $sibling->operational_status])
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

