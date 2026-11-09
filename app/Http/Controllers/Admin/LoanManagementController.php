<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Services\LoanWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LoanManagementController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflowService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage', Loan::class);

        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Loan::with(['user', 'items.equipment.category', 'items.returnRecord']);

        if ($status === 'terlambat') {
            $query->overdue();
        } elseif ($status && in_array($status, [
            Loan::STATUS_PENDING,
            Loan::STATUS_APPROVED,
            Loan::STATUS_BORROWED,
            Loan::STATUS_RETURNED,
            Loan::STATUS_REJECTED,
            Loan::STATUS_CANCELLED,
        ], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('loan_code', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('nim_nip', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.equipment', function (Builder $eq) use ($search) {
                        $eq->where('inventory_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $loans = $query
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 WHEN status = 'disetujui' THEN 1 WHEN status = 'dipinjam' THEN 2 ELSE 3 END")
            ->orderByDesc('requested_at')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'all' => Loan::count(),
            'menunggu' => Loan::where('status', Loan::STATUS_PENDING)->count(),
            'disetujui' => Loan::where('status', Loan::STATUS_APPROVED)->count(),
            'dipinjam' => Loan::where('status', Loan::STATUS_BORROWED)->count(),
            'terlambat' => Loan::overdue()->count(),
        ];

        return view('admin.loans.index', [
            'loans' => $loans,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function show(Loan $loan): View
    {
        Gate::authorize('manage', Loan::class);

        $loan->load([
            'user',
            'approver',
            'handoverOfficer',
            'items.equipment.category',
            'items.equipment.activeLoanItem.loan',
            'items.returnRecord.processor',
        ]);

        return view('admin.loans.show', [
            'loan' => $loan,
        ]);
    }

    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('manage', Loan::class);

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->workflowService->approveLoan(
            $loan,
            $request->user(),
            $validated['admin_notes'] ?? null
        );

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', "Pengajuan {$loan->loan_code} berhasil disetujui. Seluruh unit terpilih kini telah direservasi untuk peminjam ini.");
    }

    public function reject(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('manage', Loan::class);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar mahasiswa mengetahui penyebab penolakan.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $this->workflowService->rejectLoan(
            $loan,
            $request->user(),
            $validated['rejection_reason']
        );

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', "Pengajuan {$loan->loan_code} telah ditolak beserta alasan penolakannya.");
    }

    public function handover(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('manage', Loan::class);

        $validated = $request->validate([
            'item_conditions' => ['nullable', 'array'],
            'item_conditions.*' => ['required', 'in:baik,rusak_ringan'],
            'item_notes' => ['nullable', 'array'],
            'item_notes.*' => ['nullable', 'string', 'max:255'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->workflowService->handoverLoan(
            $loan,
            $request->user(),
            $validated['item_conditions'] ?? [],
            $validated['item_notes'] ?? [],
            $validated['admin_notes'] ?? null
        );

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', "Penyerahan alat untuk transaksi {$loan->loan_code} berhasil dicatat. Status kini Sedang Dipinjam.");
    }
}

