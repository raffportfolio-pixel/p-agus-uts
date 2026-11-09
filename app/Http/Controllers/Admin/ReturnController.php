<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquipmentReturn;
use App\Models\Loan;
use App\Services\LoanWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflowService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage', Loan::class);

        $search = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', 'borrowed'); // 'borrowed' | 'overdue' | 'recent_returns'

        $borrowedQuery = Loan::with(['user', 'items.equipment.category', 'items.returnRecord'])
            ->where('status', Loan::STATUS_BORROWED);

        if ($filter === 'overdue') {
            $borrowedQuery->overdue();
        }

        if ($search !== '') {
            $borrowedQuery->where(function (Builder $q) use ($search) {
                $q->where('loan_code', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('nim_nip', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.equipment', function (Builder $eq) use ($search) {
                        $eq->where('inventory_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $activeBorrowedLoans = $borrowedQuery
            ->orderBy('due_date')
            ->paginate(10)
            ->withQueryString();

        $recentReturns = EquipmentReturn::with([
            'loanItem.equipment.category',
            'loanItem.loan.user',
            'processor',
        ])
            ->orderByDesc('returned_at')
            ->limit(10)
            ->get();

        return view('admin.returns.index', [
            'activeBorrowedLoans' => $activeBorrowedLoans,
            'recentReturns' => $recentReturns,
            'filters' => [
                'q' => $search,
                'filter' => $filter,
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
            'items.returnRecord.processor',
        ]);

        return view('admin.returns.show', [
            'loan' => $loan,
        ]);
    }

    public function process(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('manage', Loan::class);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.selected' => ['nullable'],
            'items.*.condition_on_return' => ['required_with:items.*.selected', 'in:baik,rusak_ringan,rusak_berat'],
            'items.*.return_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => 'Data unit pengembalian wajib dikirim.',
            'items.*.condition_on_return.in' => 'Kondisi pengembalian harus salah satu dari: Baik, Rusak Ringan, atau Rusak Berat.',
        ]);

        $updatedLoan = $this->workflowService->processReturns(
            $loan,
            $request->user(),
            $validated['items']
        );

        if ($updatedLoan->status === Loan::STATUS_RETURNED) {
            return redirect()->route('admin.returns.show', $updatedLoan)
                ->with('success', "Seluruh unit pada transaksi {$updatedLoan->loan_code} telah dikembalikan. Status transaksi kini Dikembalikan.");
        }

        return redirect()->route('admin.returns.show', $updatedLoan)
            ->with('success', "Pengembalian sebagian unit pada transaksi {$updatedLoan->loan_code} berhasil dicatat. Transaksi tetap berstatus Sedang Dipinjam hingga sisa unit dikembalikan.");
    }
}

