@extends('layouts.app')

@section('title', 'Kelola Transaksi ' . $loan->loan_code)

@section('content')
<div class="breadcrumb">
    <a href="{{ route('admin.loans.index') }}">Pengajuan &amp; Penyerahan</a>
    <span>/</span>
    <span>{{ $loan->loan_code }}</span>
</div>

<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem; flex-wrap: wrap;">
            <span class="code-badge">{{ $loan->loan_code }}</span>
            @include('partials.status-badge', ['type' => 'loan', 'value' => $loan->status, 'isOverdue' => $loan->isOverdue()])
            @if($loan->isOverdue())
                <span class="badge badge-danger">Terlambat {{ $loan->currentLateDays() }} Hari</span>
            @endif
        </div>
        <h1 class="page-title">{{ $loan->purpose }}</h1>
        <p class="page-description">
            Peminjam: <strong>{{ $loan->user?->name }}</strong> ({{ $loan->user?->nim_nip }} &bull; {{ $loan->user?->department }})
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary">&larr; Kembali ke Daftar</a>
        @if($loan->status === \App\Models\Loan::STATUS_BORROWED)
            <a href="{{ route('admin.returns.show', $loan) }}" class="btn btn-primary">
                Catat Pengembalian Alat &rarr;
            </a>
        @endif
    </div>
</div>

<div class="grid-sidebar">
    <!-- Kolom Kiri: Unit Alat & Formulir Penyerahan / Verifikasi -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        @if($loan->status === \App\Models\Loan::STATUS_APPROVED)
            <!-- FORMULIR PENYERAHAN ALAT (Hanya untuk transaksi berstatus 'disetujui') -->
            <div class="card" style="border-color: var(--accent-border);">
                <div class="card-header" style="background: var(--accent-soft);">
                    <div>
                        <h2 class="card-title" style="color: var(--accent);">Formulir Pencatatan Penyerahan Alat</h2>
                        <p class="card-subtitle">Periksa kembali fisik dan kelengkapan setiap unit sebelum diserahkan kepada mahasiswa</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.loans.handover', $loan) }}" data-prevent-double-submit data-confirm="Konfirmasi bahwa seluruh unit alat telah diperiksa dan diserahkan secara fisik kepada {{ $loan->user?->name }}?">
                    @csrf
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Nama Unit</th>
                                    <th>Status Reservasi</th>
                                    <th>Kondisi Saat Diserahkan <span class="required">*</span></th>
                                    <th>Catatan Kelengkapan Saat Serah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->items as $item)
                                    <tr>
                                        <td>
                                            <span class="code-badge">{{ $item->equipment?->inventory_code }}</span>
                                            <div style="font-weight: 600; margin-top: 0.2rem;">{{ $item->equipment?->name }}</div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $item->equipment?->location }}</div>
                                        </td>
                                        <td>
                                            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $item->equipment?->operational_status])
                                        </td>
                                        <td style="min-width: 165px;">
                                            <select name="item_conditions[{{ $item->id }}]" class="form-control" required>
                                                <option value="baik" {{ ($item->equipment?->condition ?? 'baik') === 'baik' ? 'selected' : '' }}>Kondisi Baik</option>
                                                <option value="rusak_ringan" {{ ($item->equipment?->condition ?? '') === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan (Laik Pakai)</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input
                                                type="text"
                                                name="item_notes[{{ $item->id }}]"
                                                value="{{ old('item_notes.' . $item->id, 'Lengkap sesuai spesifikasi') }}"
                                                class="form-control"
                                                placeholder="Contoh: Baterai penuh, tas, kabel lengkap"
                                            >
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-body" style="border-top: 1px solid var(--border-color);">
                        <div class="form-group" style="margin-bottom: 0.85rem;">
                            <label for="handover_admin_notes" class="form-label">Catatan Petugas Penyerahan (Opsional)</label>
                            <input type="text" id="handover_admin_notes" name="admin_notes" value="{{ old('admin_notes', $loan->admin_notes) }}" class="form-control" placeholder="Contoh: KTM telah diverifikasi saat pengambilan alat">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg" data-loading-text="Mencatat Penyerahan Alat...">
                            Catat Penyerahan Alat (Ubah ke Sedang Dipinjam)
                        </button>
                    </div>
                </form>
            </div>
        @else
            <!-- Tabel Pemeriksaan Unit Alat -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Daftar Unit Alat dalam Transaksi ({{ $loan->items->count() }} Unit)</h2>
                        <p class="card-subtitle">Status ketersediaan unit real-time, kondisi saat diserahkan, dan catatan pengembalian</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode Unit</th>
                                <th>Nama Alat &amp; Lokasi</th>
                                <th>Ketersediaan Saat Ini</th>
                                <th>Kondisi Serah</th>
                                <th>Status Pengembalian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($loan->items as $item)
                                @php
                                    $eq = $item->equipment;
                                    $lockedByOther = $eq?->activeLoanItem && $eq->activeLoanItem->loan_id !== $loan->id;
                                @endphp
                                <tr>
                                    <td><span class="code-badge">{{ $eq?->inventory_code }}</span></td>
                                    <td>
                                        <div style="font-weight: 600;">{{ $eq?->name }}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">{{ $eq?->category?->name }} &bull; {{ $eq?->location }}</div>
                                    </td>
                                    <td>
                                        @if($eq)
                                            @include('partials.status-badge', ['type' => 'equipment_status', 'value' => $eq->operational_status])
                                            @if($lockedByOther)
                                                <div style="font-size: 0.74rem; color: var(--danger-solid); font-weight: 600; margin-top: 0.2rem;">
                                                    Terikat di {{ $eq->activeLoanItem->loan?->loan_code }}
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->condition_on_handover)
                                            @include('partials.status-badge', ['type' => 'condition', 'value' => $item->condition_on_handover])
                                            @if($item->handover_notes)
                                                <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.2rem;">{{ $item->handover_notes }}</div>
                                            @endif
                                        @else
                                            <span style="color: var(--text-muted); font-size: 0.82rem;">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->returnRecord)
                                            <span class="badge badge-success">Dikembalikan</span>
                                            <div style="margin-top: 0.2rem;">
                                                @include('partials.status-badge', ['type' => 'condition', 'value' => $item->returnRecord->condition_on_return])
                                            </div>
                                            <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 0.2rem;">
                                                {{ $item->returnRecord->returned_at?->format('d M Y, H:i') }}
                                            </div>
                                        @elseif($loan->status === \App\Models\Loan::STATUS_BORROWED)
                                            <span class="badge badge-warning">Masih Dipinjam</span>
                                        @else
                                            <span style="color: var(--text-muted); font-size: 0.82rem;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($loan->status === \App\Models\Loan::STATUS_PENDING)
            <!-- Panel Keputusan Persetujuan atau Penolakan (Khusus Status Menunggu) -->
            <div class="grid-2">
                <div class="card" style="border-color: var(--success-border);">
                    <div class="card-header" style="background: var(--success-bg);">
                        <div>
                            <h2 class="card-title" style="color: var(--success-text);">Setujui Pengajuan</h2>
                            <p class="card-subtitle">Mereservasi seluruh unit alat untuk peminjam ini</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.loans.approve', $loan) }}" data-prevent-double-submit data-confirm="Setujui pengajuan {{ $loan->loan_code }} dan reservasi seluruh unit yang dipilih?">
                            @csrf
                            <div class="form-group">
                                <label for="approve_notes" class="form-label">Catatan Persetujuan / Instruksi Pengambilan</label>
                                <textarea id="approve_notes" name="admin_notes" class="form-control" style="min-height: 75px;" placeholder="Contoh: Silakan ambil alat di Loket Lab Gd. B Lt. 2 dengan membawa KTM asli.">{{ old('admin_notes') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-block" data-loading-text="Menyetujui & Mereservasi Unit...">
                                Setujui Pengajuan
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card" style="border-color: var(--danger-border);">
                    <div class="card-header" style="background: var(--danger-bg);">
                        <div>
                            <h2 class="card-title" style="color: var(--danger-text);">Tolak Pengajuan</h2>
                            <p class="card-subtitle">Wajib menyertakan alasan penolakan yang jelas</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.loans.reject', $loan) }}" data-prevent-double-submit data-confirm="Tolak pengajuan {{ $loan->loan_code }}?">
                            @csrf
                            <div class="form-group">
                                <label for="rejection_reason" class="form-label">Alasan Penolakan <span class="required">*</span></label>
                                <textarea id="rejection_reason" name="rejection_reason" class="form-control @error('rejection_reason') is-invalid @enderror" style="min-height: 75px;" placeholder="Contoh: Jadwal bentrok dengan praktikum reguler atau keperluan belum dilengkapi dosen pengampu." required>{{ old('rejection_reason') }}</textarea>
                                @error('rejection_reason')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-danger btn-block" data-loading-text="Menolak Pengajuan...">
                                Tolak Pengajuan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Kolom Kanan: Informasi Peminjam & Metadata Transaksi -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Informasi Peminjam &amp; Jadwal</h2>
            </div>
            <div class="card-body">
                <table class="data-table" style="border: 1px solid var(--border-color);">
                    <tbody>
                        <tr>
                            <th>Nama Mahasiswa</th>
                            <td><strong>{{ $loan->user?->name }}</strong></td>
                        </tr>
                        <tr>
                            <th>NIM</th>
                            <td><code>{{ $loan->user?->nim_nip }}</code></td>
                        </tr>
                        <tr>
                            <th>Program Studi</th>
                            <td>{{ $loan->user?->department }}</td>
                        </tr>
                        <tr>
                            <th>Kontak / WA</th>
                            <td>{{ $loan->user?->phone ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Mata Kuliah / UKM</th>
                            <td>{{ $loan->course_or_organization ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Dosen / PIC</th>
                            <td>{{ $loan->lecturer_or_pic ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Rencana Ambil</th>
                            <td><strong>{{ $loan->planned_pickup_date?->format('d M Y') }}</strong></td>
                        </tr>
                        <tr>
                            <th>Batas Pengembalian</th>
                            <td><strong style="color: {{ $loan->isOverdue() ? 'var(--danger-solid)' : 'inherit' }};">{{ $loan->due_date?->format('d M Y') }}</strong></td>
                        </tr>
                        <tr>
                            <th>Disetujui Oleh</th>
                            <td>{{ $loan->approver?->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Diserahkan Oleh</th>
                            <td>{{ $loan->handoverOfficer?->name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Waktu Penyerahan</th>
                            <td>{{ $loan->actual_handover_at ? $loan->actual_handover_at->format('d M Y, H:i') : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Selesai Kembali</th>
                            <td>{{ $loan->completed_return_at ? $loan->completed_return_at->format('d M Y, H:i') : '-' }}</td>
                        </tr>
                    </tbody>
                </table>

                @if($loan->rejection_reason)
                    <div class="alert alert-danger" style="margin-top: 1rem; margin-bottom: 0;">
                        <div><strong>Alasan Penolakan:</strong><br>{{ $loan->rejection_reason }}</div>
                    </div>
                @endif

                @if($loan->cancellation_reason)
                    <div class="alert alert-warning" style="margin-top: 1rem; margin-bottom: 0;">
                        <div><strong>Alasan Pembatalan:</strong><br>{{ $loan->cancellation_reason }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

