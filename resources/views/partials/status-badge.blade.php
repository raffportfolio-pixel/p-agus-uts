@php
    /**
     * Komponen Badge Status Konsisten untuk:
     * - Status Transaksi Peminjaman ($type = 'loan')
     * - Status Operasional Unit Alat ($type = 'equipment_status')
     * - Kondisi Fisik Unit Alat ($type = 'condition')
     */
    $type = $type ?? 'loan';
    $value = $value ?? '';
    $isOverdue = $isOverdue ?? false;

    $badgeClass = 'badge-neutral';
    $label = ucfirst((string) $value);

    if ($type === 'loan') {
        if ($isOverdue && $value === 'dipinjam') {
            $badgeClass = 'badge-danger';
            $label = 'Terlambat Pengembalian';
        } else {
            switch ($value) {
                case 'menunggu':
                    $badgeClass = 'badge-warning';
                    $label = 'Menunggu Persetujuan';
                    break;
                case 'disetujui':
                    $badgeClass = 'badge-info';
                    $label = 'Disetujui (Siap Diambil)';
                    break;
                case 'dipinjam':
                    $badgeClass = 'badge-info';
                    $label = 'Sedang Dipinjam';
                    break;
                case 'dikembalikan':
                    $badgeClass = 'badge-success';
                    $label = 'Dikembalikan';
                    break;
                case 'ditolak':
                    $badgeClass = 'badge-danger';
                    $label = 'Ditolak';
                    break;
                case 'dibatalkan':
                    $badgeClass = 'badge-neutral';
                    $label = 'Dibatalkan';
                    break;
            }
        }
    } elseif ($type === 'equipment_status') {
        switch ($value) {
            case 'tersedia':
                $badgeClass = 'badge-success';
                $label = 'Tersedia';
                break;
            case 'direservasi':
                $badgeClass = 'badge-warning';
                $label = 'Direservasi';
                break;
            case 'dipinjam':
                $badgeClass = 'badge-info';
                $label = 'Sedang Dipinjam';
                break;
            case 'perawatan':
                $badgeClass = 'badge-danger';
                $label = 'Dalam Perawatan';
                break;
            case 'nonaktif':
                $badgeClass = 'badge-neutral';
                $label = 'Nonaktif';
                break;
        }
    } elseif ($type === 'condition') {
        switch ($value) {
            case 'baik':
                $badgeClass = 'badge-success';
                $label = 'Kondisi Baik';
                break;
            case 'rusak_ringan':
                $badgeClass = 'badge-warning';
                $label = 'Rusak Ringan';
                break;
            case 'rusak_berat':
                $badgeClass = 'badge-danger';
                $label = 'Rusak Berat';
                break;
        }
    }
@endphp
<span class="badge {{ $badgeClass }}">
    <span class="badge-dot"></span>
    {{ $label }}
</span>

