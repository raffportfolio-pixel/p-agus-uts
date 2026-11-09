<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Loan;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard Admin menampilkan 4 indikator utama dengan definisi perhitungan yang konsisten:
     * 1. Jumlah Unit Alat (total_equipment): Seluruh unit alat terdaftar di tabel equipment.
     * 2. Pengajuan Menunggu (pending_loans): Transaksi peminjaman berstatus 'menunggu'.
     * 3. Peminjaman Aktif (active_loans): Transaksi berstatus 'disetujui' (direservasi) dan 'dipinjam' (sedang dibawa peminjam).
     * 4. Peminjaman Terlambat (overdue_loans): Transaksi berstatus 'dipinjam' dengan due_date < hari ini yang masih memiliki unit belum dikembalikan.
     */
    public function index(): View
    {
        $totalEquipment = Equipment::count();
        $availableEquipment = Equipment::where('operational_status', Equipment::STATUS_AVAILABLE)->count();
        $maintenanceEquipment = Equipment::where('operational_status', Equipment::STATUS_MAINTENANCE)->count();
        $inactiveEquipment = Equipment::where('operational_status', Equipment::STATUS_INACTIVE)->count();

        $pendingLoansCount = Loan::where('status', Loan::STATUS_PENDING)->count();
        $activeLoansCount = Loan::active()->count();
        $approvedReadyCount = Loan::where('status', Loan::STATUS_APPROVED)->count();
        $borrowedNowCount = Loan::where('status', Loan::STATUS_BORROWED)->count();
        $overdueLoansCount = Loan::overdue()->count();

        $pendingLoans = Loan::with(['user', 'items.equipment'])
            ->where('status', Loan::STATUS_PENDING)
            ->orderBy('planned_pickup_date')
            ->orderBy('requested_at')
            ->limit(6)
            ->get();

        $readyForHandover = Loan::with(['user', 'items.equipment'])
            ->where('status', Loan::STATUS_APPROVED)
            ->orderBy('planned_pickup_date')
            ->limit(5)
            ->get();

        $overdueLoans = Loan::with(['user', 'items.equipment', 'items.returnRecord'])
            ->overdue()
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $maintenanceUnits = Equipment::with('category')
            ->where('operational_status', Equipment::STATUS_MAINTENANCE)
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'indicators' => [
                'total_equipment' => $totalEquipment,
                'available_equipment' => $availableEquipment,
                'maintenance_equipment' => $maintenanceEquipment,
                'inactive_equipment' => $inactiveEquipment,
                'pending_loans' => $pendingLoansCount,
                'active_loans' => $activeLoansCount,
                'approved_ready' => $approvedReadyCount,
                'borrowed_now' => $borrowedNowCount,
                'overdue_loans' => $overdueLoansCount,
            ],
            'pendingLoans' => $pendingLoans,
            'readyForHandover' => $readyForHandover,
            'overdueLoans' => $overdueLoans,
            'maintenanceUnits' => $maintenanceUnits,
        ]);
    }
}

