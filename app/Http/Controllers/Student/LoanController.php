<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Loan;
use App\Services\LoanWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflowService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Loan::with(['items.equipment.category', 'items.returnRecord'])
            ->where('user_id', $user->id);

        if ($status && in_array($status, [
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
                    ->orWhere('course_or_organization', 'like', "%{$search}%")
                    ->orWhereHas('items.equipment', function (Builder $eq) use ($search) {
                        $eq->where('inventory_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $loans = $query->orderByDesc('requested_at')->paginate(10)->withQueryString();

        return view('student.loans.index', [
            'loans' => $loans,
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'isHistoryPage' => false,
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Loan::with(['items.equipment.category', 'items.returnRecord'])
            ->where('user_id', $user->id)
            ->whereIn('status', [
                Loan::STATUS_RETURNED,
                Loan::STATUS_REJECTED,
                Loan::STATUS_CANCELLED,
            ]);

        if ($status && in_array($status, [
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
                    ->orWhereHas('items.equipment', function (Builder $eq) use ($search) {
                        $eq->where('inventory_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        $loans = $query->orderByDesc('requested_at')->paginate(10)->withQueryString();

        return view('student.loans.index', [
            'loans' => $loans,
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'isHistoryPage' => true,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Loan::class);

        $preselectedIds = collect((array) $request->query('units', []))
            ->when($request->filled('equipment_id'), fn ($c) => $c->push($request->query('equipment_id')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $availableEquipment = Equipment::with('category')
            ->where('operational_status', Equipment::STATUS_AVAILABLE)
            ->where('condition', '!=', Equipment::CONDITION_MAJOR_DAMAGE)
            ->whereDoesntHave('loanItems', fn (Builder $q) => $q->where('active_lock', 1))
            ->orderBy('category_id')
            ->orderBy('inventory_code')
            ->get();

        $categories = Category::orderBy('name')->get();

        return view('student.loans.create', [
            'availableEquipment' => $availableEquipment,
            'categories' => $categories,
            'preselectedIds' => $preselectedIds,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Loan::class);

        $validated = $request->validate([
            'purpose' => ['required', 'string', 'max:200'],
            'course_or_organization' => ['required', 'string', 'max:150'],
            'lecturer_or_pic' => ['required', 'string', 'max:120'],
            'planned_pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'due_date' => ['required', 'date', 'after_or_equal:planned_pickup_date'],
            'equipment_ids' => ['required', 'array', 'min:1', 'max:10'],
            'equipment_ids.*' => ['required', 'integer', 'distinct', 'exists:equipment,id'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ], [
            'purpose.required' => 'Keperluan / nama kegiatan peminjaman wajib diisi.',
            'course_or_organization.required' => 'Mata kuliah / organisasi kemahasiswaan wajib diisi.',
            'lecturer_or_pic.required' => 'Nama dosen pengampu / penanggung jawab wajib diisi.',
            'planned_pickup_date.required' => 'Rencana tanggal pengambilan wajib diisi.',
            'planned_pickup_date.after_or_equal' => 'Rencana tanggal pengambilan tidak boleh di masa lalu.',
            'due_date.required' => 'Batas tanggal pengembalian wajib diisi.',
            'due_date.after_or_equal' => 'Batas tanggal pengembalian harus sama dengan atau setelah tanggal pengambilan.',
            'equipment_ids.required' => 'Pilih minimal satu unit alat laboratorium untuk diajukan.',
            'equipment_ids.min' => 'Pilih minimal satu unit alat laboratorium untuk diajukan.',
            'equipment_ids.max' => 'Maksimal 10 unit alat dalam satu transaksi pengajuan.',
            'equipment_ids.*.distinct' => 'Unit alat yang sama tidak boleh dimasukkan berulang dalam satu pengajuan.',
            'equipment_ids.*.exists' => 'Salah satu unit alat yang dipilih tidak valid.',
        ]);

        $loan = $this->workflowService->createLoanRequest($request->user(), $validated);

        return redirect()->route('student.loans.show', $loan)
            ->with('success', "Pengajuan peminjaman {$loan->loan_code} berhasil dikirim dan sedang menunggu verifikasi petugas laboratorium.");
    }

    public function show(Request $request, Loan $loan): View
    {
        Gate::authorize('view', $loan);

        $loan->load([
            'user',
            'approver',
            'handoverOfficer',
            'items.equipment.category',
            'items.returnRecord.processor',
        ]);

        return view('student.loans.show', [
            'loan' => $loan,
        ]);
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('cancel', $loan);

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->workflowService->cancelLoan(
            $loan,
            $request->user(),
            $validated['cancellation_reason'] ?? 'Dibatalkan oleh mahasiswa sebelum persetujuan.'
        );

        return redirect()->route('student.loans.show', $loan)
            ->with('success', "Pengajuan {$loan->loan_code} telah berhasil dibatalkan.");
    }
}

