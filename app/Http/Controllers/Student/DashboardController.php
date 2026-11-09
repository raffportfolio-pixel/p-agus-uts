<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $pendingCount = Loan::where('user_id', $user->id)
            ->where('status', Loan::STATUS_PENDING)
            ->count();

        $activeCount = Loan::where('user_id', $user->id)
            ->active()
            ->count();

        $overdueCount = Loan::where('user_id', $user->id)
            ->overdue()
            ->count();

        $completedCount = Loan::where('user_id', $user->id)
            ->where('status', Loan::STATUS_RETURNED)
            ->count();

        $activeLoans = Loan::with(['items.equipment.category', 'items.returnRecord'])
            ->where('user_id', $user->id)
            ->whereIn('status', [Loan::STATUS_PENDING, Loan::STATUS_APPROVED, Loan::STATUS_BORROWED])
            ->orderByDesc('requested_at')
            ->limit(6)
            ->get();

        $availableUnits = Equipment::with('category')
            ->where('operational_status', Equipment::STATUS_AVAILABLE)
            ->where('condition', '!=', Equipment::CONDITION_MAJOR_DAMAGE)
            ->orderBy('inventory_code')
            ->limit(6)
            ->get();

        return view('student.dashboard', [
            'stats' => [
                'pending' => $pendingCount,
                'active' => $activeCount,
                'overdue' => $overdueCount,
                'completed' => $completedCount,
            ],
            'activeLoans' => $activeLoans,
            'availableUnits' => $availableUnits,
        ]);
    }
}

