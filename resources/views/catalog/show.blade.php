@extends('layouts.app')

@section('title', $equipment->name . ' (' . $equipment->inventory_code . ')')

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
        <div style="display: flex; align-items: center; gap: 0.55rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
            <span class="code-badge">{{ $equipment->inventory_code }}</span>
            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $equipment->operational_status])
            @include('partials.status-badge', ['type' => 'condition', 'value' => $equipment->condition])
        </div>
        <h1 class="page-title">{{ $equipment->name }}</h1>
        <p class="page-description">Kategori: <strong>{{ $equipment->category?->name }}</strong> &bull; Merk: <strong>{{ $equipment->brand ?: '-' }}</strong></p>
    </div>

    <div class="page-actions">
        <a href="{{ route('catalog.index') }}" class="btn btn-secondary">Kembali ke Katalog</a>
        @if(auth()->user()->isMahasiswa() && $equipment->isAvailableForLoan())
            <a href="{{ route('student.loans.create', ['equipment_id' => $equipment->id]) }}" class="btn btn-primary">
                Pinjam Alat Ini
            </a>
        @elseif(auth()->user()->isAdmin())
            <a href="{{ route('admin.equipment.edit', $equipment) }}" class="btn btn-primary">
                Edit Data Alat
            </a>
        @endif
    </div>
</div>

<div class="grid-sidebar">
    <div style="display: flex; flex-direction: column; gap: 1.35rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Rincian &amp; Kelengkapan Alat</h2>
            </div>
            <div class="card-body">
                <div class="grid-2" style="align-items: start;">
                    <div style="background: var(--bg-subtle); border: 1px solid var(--border-color); border-radius: var(--radius-md); overflow: hidden; display: flex; align-items: center; justify-content: center;">
                        @if($equipment->imageUrl())
                            <img src="{{ $equipment->imageUrl() }}" alt="{{ $equipment->name }}" width="600" height="380" fetchpriority="high" style="width: 100%; height: auto; display: block;">
                        @else
                            <span style="color: var(--text-muted); font-size: 0.88rem; padding: 3rem 1rem;">Belum ada foto</span>
                        @endif
                    </div>

                    <div class="compact-list" style="border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                        <div class="compact-list-item">
                            <span style="color: var(--text-secondary);">Kode Unit</span>
                            <span class="code-badge">{{ $equipment->inventory_code }}</span>
                        </div>
                        <div class="compact-list-item">
                            <span style="color: var(--text-secondary);">Kategori</span>
                            <strong>{{ $equipment->category?->name ?? '-' }}</strong>
                        </div>
                        <div class="compact-list-item">
                            <span style="color: var(--text-secondary);">Merk</span>
                            <span>{{ $equipment->brand ?: '-' }}</span>
                        </div>
                        <div class="compact-list-item">
                            <span style="color: var(--text-secondary);">Kelengkapan</span>
                            <span style="text-align: right;">{{ $equipment->specifications ?: '-' }}</span>
                        </div>
                        <div class="compact-list-item">
                            <span style="color: var(--text-secondary);">Lokasi Simpan</span>
                            <span style="text-align: right;">{{ $equipment->location ?: '-' }}</span>
                        </div>
                    </div>
                </div>

                @if($equipment->description)
                    <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--border-subtle);">
                        <div style="font-size: 0.86rem; font-weight: 700; color: var(--text-secondary); margin-bottom: 0.25rem;">Keterangan Penggunaan</div>
                        <p style="margin: 0; font-size: 0.94rem; color: var(--text-primary);">{{ $equipment->description }}</p>
                    </div>
                @endif

                @if($equipment->notes)
                    <div class="alert alert-warning" style="margin-top: 1rem; margin-bottom: 0;">
                        <div>
                            <strong>Catatan Teknisi:</strong><br>
                            {{ $equipment->notes }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Riwayat Pemakaian Unit Ini</h2>
                </div>
            </div>
            @if($equipment->loanItems->isEmpty())
                <div class="empty-state">
                    <div class="empty-state-title">Belum pernah dipinjam</div>
                    <p class="empty-state-desc" style="margin-bottom: 0;">Unit ini belum memiliki riwayat peminjaman.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode Pinjaman</th>
                                <th>Jadwal Pinjam</th>
                                <th>Status</th>
                                <th>Kondisi Kembali</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($equipment->loanItems as $item)
                                <tr>
                                    <td><span class="code-badge light">{{ $item->loan?->loan_code }}</span></td>
                                    <td>
                                        {{ $item->loan?->planned_pickup_date?->format('d M Y') }} s/d
                                        {{ $item->loan?->due_date?->format('d M Y') }}
                                    </td>
                                    <td>
                                        @if($item->loan)
                                            @include('partials.status-badge', ['type' => 'loan', 'value' => $item->loan->status, 'isOverdue' => $item->loan->isOverdue()])
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->returnRecord)
                                            @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord->condition_on_return])
                                        @else
                                            <span style="color: var(--text-muted);">-</span>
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

    <div style="display: flex; flex-direction: column; gap: 1.35rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ketersediaan</h2>
            </div>
            <div class="card-body">
                @if($equipment->isAvailableForLoan())
                    <div class="alert alert-success" style="margin-bottom: {{ auth()->user()->isMahasiswa() ? '1rem' : '0' }};">
                        <div>
                            <strong>Siap Dipinjam</strong><br>
                            Alat ini tersedia di laboratorium dan bisa langsung diajukan.
                        </div>
                    </div>
                    @if(auth()->user()->isMahasiswa())
                        <a href="{{ route('student.loans.create', ['equipment_id' => $equipment->id]) }}" class="btn btn-primary btn-block">
                            Pinjam Alat Ini Sekarang
                        </a>
                    @endif
                @else
                    <div class="alert alert-warning" style="margin-bottom: 0;">
                        <div>
                            <strong>Sedang Tidak Tersedia</strong><br>
                            Status saat ini: <strong>{{ $equipment->statusLabel() }}</strong>.
                            @if($equipment->activeLoanItem?->loan)
                                Terikat sampai <strong>{{ $equipment->activeLoanItem->loan->due_date?->format('d M Y') }}</strong>.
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
                        <h2 class="card-title">Unit Lain yang Sejenis</h2>
                        <p class="card-subtitle">Pilihan lain pada kategori {{ $equipment->category?->name }}</p>
                    </div>
                </div>
                <div class="compact-list">
                    @foreach($siblingUnits as $sibling)
                        <a href="{{ route('catalog.show', $sibling) }}" class="compact-list-item" style="color: var(--text-primary); text-decoration: none;">
                            <div style="min-width: 0;">
                                <div style="font-weight: 700;">{{ $sibling->name }}</div>
                                <span class="code-badge light" style="margin-top: 0.2rem;">{{ $sibling->inventory_code }}</span>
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
