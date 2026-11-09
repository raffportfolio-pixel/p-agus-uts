<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage', Loan::class);

        [$query, $filters] = $this->buildReportQuery($request);

        $allMatching = (clone $query)->get();

        $summary = [
            'total_loans' => $allMatching->count(),
            'total_units' => $allMatching->sum(fn (Loan $l) => $l->items->count()),
            'returned_loans' => $allMatching->where('status', Loan::STATUS_RETURNED)->count(),
            'active_loans' => $allMatching->whereIn('status', [Loan::STATUS_APPROVED, Loan::STATUS_BORROWED])->count(),
            'overdue_loans' => $allMatching->filter(fn (Loan $l) => $l->isOverdue() || $l->currentLateDays() > 0)->count(),
            'damaged_returns' => $allMatching->sum(function (Loan $l) {
                return $l->items->filter(function ($item) {
                    return $item->returnRecord && in_array($item->returnRecord->condition_on_return, [
                        Equipment::CONDITION_MINOR_DAMAGE,
                        Equipment::CONDITION_MAJOR_DAMAGE,
                    ], true);
                })->count();
            }),
        ];

        $loans = $query->orderByDesc('requested_at')->paginate(15)->withQueryString();

        return view('admin.reports.index', [
            'loans' => $loans,
            'summary' => $summary,
            'filters' => $filters,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('manage', Loan::class);

        [$query, $filters] = $this->buildReportQuery($request);
        $loans = $query->orderByDesc('requested_at')->get();

        $filename = 'laporan-peminjaman-alat-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($loans) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Transaksi',
                'Nama Peminjam',
                'NIM / NIP',
                'Program Studi',
                'Keperluan',
                'Tanggal Pengajuan',
                'Rencana Ambil',
                'Batas Kembali',
                'Tanggal Diserahkan',
                'Tanggal Selesai Kembali',
                'Status Transaksi',
                'Keterlambatan (Hari)',
                'Daftar Kode Unit & Kondisi Kembali',
            ]);

            foreach ($loans as $loan) {
                $unitSummary = $loan->items->map(function ($item) {
                    $code = $item->equipment?->inventory_code ?? '-';
                    $name = $item->equipment?->name ?? '-';
                    $ret = $item->returnRecord
                        ? 'Kembali: ' . $item->returnRecord->conditionLabel()
                        : 'Belum Kembali';
                    return "{$code} ({$name} | {$ret})";
                })->implode('; ');

                fputcsv($handle, [
                    $loan->loan_code,
                    $loan->user?->name ?? '-',
                    $loan->user?->nim_nip ?? '-',
                    $loan->user?->department ?? '-',
                    $loan->purpose,
                    $loan->requested_at?->format('Y-m-d H:i') ?? '-',
                    $loan->planned_pickup_date?->format('Y-m-d') ?? '-',
                    $loan->due_date?->format('Y-m-d') ?? '-',
                    $loan->actual_handover_at?->format('Y-m-d H:i') ?? '-',
                    $loan->completed_return_at?->format('Y-m-d H:i') ?? '-',
                    $loan->statusLabel(),
                    $loan->currentLateDays(),
                    $unitSummary,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: Builder, 1: array<string, mixed>}
     */
    private function buildReportQuery(Request $request): array
    {
        $startDate = $request->query('start_date', Carbon::now()->subDays(60)->toDateString());
        $endDate = $request->query('end_date', Carbon::now()->addDays(14)->toDateString());
        $status = $request->query('status', '');
        $dateField = in_array($request->query('date_field'), ['requested_at', 'planned_pickup_date', 'due_date'], true)
            ? $request->query('date_field')
            : 'requested_at';

        $query = Loan::with([
            'user',
            'approver',
            'handoverOfficer',
            'items.equipment.category',
            'items.returnRecord.processor',
        ]);

        if ($startDate) {
            $query->whereDate($dateField, '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate($dateField, '<=', $endDate);
        }

        if ($status === 'terlambat') {
            $query->where(function (Builder $q) {
                $q->overdue()
                    ->orWhereHas('items.returnRecord', fn (Builder $r) => $r->where('late_days', '>', 0));
            });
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

        return [
            $query,
            [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => $status,
                'date_field' => $dateField,
            ],
        ];
    }
}

