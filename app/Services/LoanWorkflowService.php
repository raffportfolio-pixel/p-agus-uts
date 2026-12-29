<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanWorkflowService
{
    /**
     * Membuat pengajuan peminjaman baru oleh mahasiswa.
     * Pengajuan berstatus 'menunggu' belum mereservasi unit alat (active_lock = null).
     * Menangani idempotency_key untuk mencegah duplikasi akibat pengiriman formulir berulang.
     */
    public function createLoanRequest(User $student, array $data): Loan
    {
        if (! empty($data['idempotency_key'])) {
            $existing = Loan::where('idempotency_key', $data['idempotency_key'])
                ->where('user_id', $student->id)
                ->first();

            if ($existing) {
                return $existing->load(['items.equipment.category']);
            }
        }

        $equipmentIds = array_values(array_unique(array_map('intval', $data['equipment_ids'] ?? [])));

        if (count($equipmentIds) === 0) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'Pilih minimal satu unit alat untuk diajukan.',
            ]);
        }

        return DB::transaction(function () use ($student, $data, $equipmentIds) {
            $units = Equipment::whereIn('id', $equipmentIds)->get()->keyBy('id');

            if ($units->count() !== count($equipmentIds)) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Terdapat unit alat yang tidak valid atau tidak ditemukan.',
                ]);
            }

            $unavailable = [];
            foreach ($equipmentIds as $eqId) {
                $unit = $units->get($eqId);
                if (! $unit || ! $unit->isAvailableForLoan()) {
                    $unavailable[] = $unit
                        ? "{$unit->inventory_code} ({$unit->name} - {$unit->statusLabel()})"
                        : "ID #{$eqId}";
                }
            }

            if (! empty($unavailable)) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Unit berikut sedang tidak tersedia untuk diajukan: ' . implode(', ', $unavailable) . '.',
                ]);
            }

            $loan = Loan::create([
                'loan_code' => Loan::generateCode(),
                'user_id' => $student->id,
                'purpose' => trim($data['purpose']),
                'course_or_organization' => ! empty($data['course_or_organization']) ? trim($data['course_or_organization']) : null,
                'lecturer_or_pic' => ! empty($data['lecturer_or_pic']) ? trim($data['lecturer_or_pic']) : null,
                'requested_at' => now(),
                'planned_pickup_date' => $data['planned_pickup_date'],
                'due_date' => $data['due_date'],
                'status' => Loan::STATUS_PENDING,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            foreach ($equipmentIds as $eqId) {
                LoanItem::create([
                    'loan_id' => $loan->id,
                    'equipment_id' => $eqId,
                    'active_lock' => null, // Belum mereservasi alat saat masih menunggu
                ]);
            }

            return $loan->load(['items.equipment.category', 'user']);
        });
    }

    /**
     * Pembatalan pengajuan oleh mahasiswa (hanya untuk pengajuan berstatus 'menunggu').
     */
    public function cancelLoan(Loan $loan, User $actor, ?string $reason = null): Loan
    {
        return DB::transaction(function () use ($loan, $actor, $reason) {
            $lockedLoan = Loan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->user_id !== $actor->id && ! $actor->isAdmin()) {
                abort(403, 'Anda tidak berhak membatalkan pengajuan milik pengguna lain.');
            }

            if ($lockedLoan->status === Loan::STATUS_CANCELLED) {
                return $lockedLoan;
            }

            if ($lockedLoan->status !== Loan::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pengajuan dengan status Menunggu yang dapat dibatalkan.',
                ]);
            }

            $lockedLoan->update([
                'status' => Loan::STATUS_CANCELLED,
                'cancellation_reason' => $reason ? trim($reason) : 'Dibatalkan oleh peminjam.',
            ]);

            return $lockedLoan->fresh(['items.equipment.category', 'user']);
        });
    }

    /**
     * Persetujuan pengajuan oleh Admin.
     * Hanya berlaku pada status 'menunggu'. Mereservasi seluruh unit alat dalam pengajuan
     * serta mencegah satu unit memiliki lebih dari satu reservasi atau peminjaman aktif.
     */
    public function approveLoan(Loan $loan, User $admin, ?string $adminNotes = null): Loan
    {
        try {
            return DB::transaction(function () use ($loan, $admin, $adminNotes) {
                $lockedLoan = Loan::with(['items.equipment'])
                    ->whereKey($loan->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedLoan->status !== Loan::STATUS_PENDING) {
                    throw ValidationException::withMessages([
                        'status' => "Pengajuan {$lockedLoan->loan_code} tidak dapat disetujui karena berstatus '{$lockedLoan->statusLabel()}'. Persetujuan hanya berlaku pada pengajuan menunggu.",
                    ]);
                }

                // Periksa kembali ketersediaan setiap unit saat persetujuan
                $conflicts = [];
                foreach ($lockedLoan->items as $item) {
                    $equipment = Equipment::whereKey($item->equipment_id)->lockForUpdate()->first();

                    $hasActiveReservationOrLoan = LoanItem::where('equipment_id', $item->equipment_id)
                        ->where('active_lock', 1)
                        ->where('id', '!=', $item->id)
                        ->exists();

                    if (
                        ! $equipment
                        || $equipment->operational_status !== Equipment::STATUS_AVAILABLE
                        || $equipment->condition === Equipment::CONDITION_MAJOR_DAMAGE
                        || $hasActiveReservationOrLoan
                    ) {
                        $label = $equipment
                            ? "{$equipment->inventory_code} ({$equipment->name} - Status: {$equipment->statusLabel()})"
                            : "Unit #{$item->equipment_id}";
                        $conflicts[] = $label;
                    }
                }

                if (! empty($conflicts)) {
                    throw ValidationException::withMessages([
                        'equipment' => 'Gagal menyetujui pengajuan karena unit berikut sudah tidak tersedia atau sedang direservasi/dipinjam pada transaksi aktif lain: ' . implode(', ', $conflicts) . '.',
                    ]);
                }

                // Reservasi setiap unit alat dan pasang active_lock = 1
                foreach ($lockedLoan->items as $item) {
                    $item->update([
                        'active_lock' => 1,
                    ]);

                    Equipment::whereKey($item->equipment_id)->update([
                        'operational_status' => Equipment::STATUS_RESERVED,
                    ]);
                }

                $lockedLoan->update([
                    'status' => Loan::STATUS_APPROVED,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                    'admin_notes' => $adminNotes ? trim($adminNotes) : $lockedLoan->admin_notes,
                ]);

                return $lockedLoan->fresh(['items.equipment.category', 'user', 'approver']);
            });
        } catch (QueryException $e) {
            // Tangkap pelanggaran UNIQUE(equipment_id, active_lock) di SQLite maupun MySQL jika terjadi balapan request
            if (str_contains($e->getMessage(), 'UNIQUE constraint failed') || str_contains($e->getMessage(), 'Duplicate entry')) {
                throw ValidationException::withMessages([
                    'equipment' => 'Salah satu unit alat baru saja direservasi atau dipinjam oleh transaksi lain secara bersamaan. Silakan periksa kembali ketersediaan unit.',
                ]);
            }
            throw $e;
        }
    }

    /**
     * Penolakan pengajuan oleh Admin dengan alasan wajib.
     * Hanya berlaku pada status 'menunggu'.
     */
    public function rejectLoan(Loan $loan, User $admin, string $rejectionReason): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $rejectionReason) {
            $lockedLoan = Loan::with('items')->whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan {$lockedLoan->loan_code} tidak dapat ditolak karena berstatus '{$lockedLoan->statusLabel()}'. Penolakan hanya berlaku pada pengajuan menunggu.",
                ]);
            }

            foreach ($lockedLoan->items as $item) {
                if ($item->active_lock !== null) {
                    $item->update(['active_lock' => null]);
                }
            }

            $lockedLoan->update([
                'status' => Loan::STATUS_REJECTED,
                'rejection_reason' => trim($rejectionReason),
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            return $lockedLoan->fresh(['items.equipment.category', 'user', 'approver']);
        });
    }

    /**
     * Pencatatan penyerahan fisik alat kepada peminjam oleh Admin.
     * Hanya berlaku pada transaksi berstatus 'disetujui'.
     * Memeriksa kembali ketersediaan unit dan mencatat kondisi awal saat diserahkan.
     */
    public function handoverLoan(Loan $loan, User $admin, array $itemConditions = [], array $itemNotes = [], ?string $adminNotes = null): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $itemConditions, $itemNotes, $adminNotes) {
            $lockedLoan = Loan::with(['items.equipment'])
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => "Penyerahan alat hanya dapat dilakukan pada transaksi berstatus 'Disetujui'. Status saat ini: '{$lockedLoan->statusLabel()}'.",
                ]);
            }

            // Verifikasi ulang ketersediaan dan reservasi unit sebelum diserahkan
            $conflicts = [];
            foreach ($lockedLoan->items as $item) {
                $equipment = Equipment::whereKey($item->equipment_id)->lockForUpdate()->first();

                $conflictingLock = LoanItem::where('equipment_id', $item->equipment_id)
                    ->where('active_lock', 1)
                    ->where('id', '!=', $item->id)
                    ->exists();

                if (
                    ! $equipment
                    || ! in_array($equipment->operational_status, [Equipment::STATUS_RESERVED, Equipment::STATUS_AVAILABLE], true)
                    || $equipment->condition === Equipment::CONDITION_MAJOR_DAMAGE
                    || $conflictingLock
                ) {
                    $conflicts[] = $equipment
                        ? "{$equipment->inventory_code} ({$equipment->name} - Status: {$equipment->statusLabel()})"
                        : "Unit #{$item->equipment_id}";
                }
            }

            if (! empty($conflicts)) {
                throw ValidationException::withMessages([
                    'equipment' => 'Penyerahan dibatalkan karena unit berikut tidak siap diserahkan atau terikat transaksi lain: ' . implode(', ', $conflicts) . '.',
                ]);
            }

            foreach ($lockedLoan->items as $item) {
                $equipment = $item->equipment;
                $conditionOnHandover = $itemConditions[$item->id] ?? $equipment->condition ?? Equipment::CONDITION_GOOD;
                if (! in_array($conditionOnHandover, [Equipment::CONDITION_GOOD, Equipment::CONDITION_MINOR_DAMAGE], true)) {
                    $conditionOnHandover = Equipment::CONDITION_GOOD;
                }

                $handoverNote = isset($itemNotes[$item->id]) && trim((string) $itemNotes[$item->id]) !== ''
                    ? trim((string) $itemNotes[$item->id])
                    : null;

                $item->update([
                    'condition_on_handover' => $conditionOnHandover,
                    'handover_notes' => $handoverNote,
                    'active_lock' => 1,
                ]);

                $equipment->update([
                    'operational_status' => Equipment::STATUS_BORROWED,
                    'condition' => $conditionOnHandover,
                ]);
            }

            $lockedLoan->update([
                'status' => Loan::STATUS_BORROWED,
                'actual_handover_at' => now(),
                'handed_over_by' => $admin->id,
                'admin_notes' => $adminNotes ? trim($adminNotes) : $lockedLoan->admin_notes,
            ]);

            return $lockedLoan->fresh(['items.equipment.category', 'user', 'approver', 'handoverOfficer']);
        });
    }

    /**
     * Memproses pengembalian unit alat (mendukung pengembalian sebagian maupun seluruh unit).
     * Hanya berlaku pada unit yang sudah diserahkan (loan berstatus 'dipinjam') dan belum dikembalikan.
     * Unit yang kembali dalam kondisi rusak otomatis masuk ke status operasional 'perawatan'.
     * Transaksi berubah menjadi 'dikembalikan' hanya setelah seluruh unitnya kembali.
     *
     * @param  array<int, array{selected?: bool|int|string, condition_on_return: string, return_notes?: string|null}>  $itemsInput
     */
    public function processReturns(Loan $loan, User $admin, array $itemsInput): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $itemsInput) {
            $lockedLoan = Loan::with(['items.equipment', 'items.returnRecord'])
                ->whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLoan->status !== Loan::STATUS_BORROWED) {
                throw ValidationException::withMessages([
                    'status' => "Pengembalian hanya berlaku untuk transaksi yang sedang dipinjam (sudah diserahkan). Status transaksi ini: '{$lockedLoan->statusLabel()}'.",
                ]);
            }

            $selectedItems = [];
            foreach ($itemsInput as $loanItemId => $payload) {
                $isSelected = filter_var($payload['selected'] ?? false, FILTER_VALIDATE_BOOLEAN)
                    || ($payload['selected'] ?? '') === '1'
                    || ($payload['selected'] ?? '') === 1;

                if ($isSelected) {
                    $selectedItems[(int) $loanItemId] = $payload;
                }
            }

            if (empty($selectedItems)) {
                throw ValidationException::withMessages([
                    'items' => 'Pilih minimal satu unit alat yang akan dicatat pengembaliannya.',
                ]);
            }

            $loanItemsById = $lockedLoan->items->keyBy('id');

            // Validasi seluruh item yang dipilih sebelum melakukan perubahan
            foreach ($selectedItems as $loanItemId => $payload) {
                /** @var LoanItem|null $loanItem */
                $loanItem = $loanItemsById->get($loanItemId);

                if (! $loanItem) {
                    throw ValidationException::withMessages([
                        'items' => "Item peminjaman #{$loanItemId} tidak termasuk dalam transaksi {$lockedLoan->loan_code}.",
                    ]);
                }

                if ($loanItem->returnRecord !== null) {
                    throw ValidationException::withMessages([
                        'items' => "Unit {$loanItem->equipment->inventory_code} ({$loanItem->equipment->name}) sudah pernah dicatat pengembaliannya.",
                    ]);
                }

                $condition = $payload['condition_on_return'] ?? '';
                if (! in_array($condition, [
                    Equipment::CONDITION_GOOD,
                    Equipment::CONDITION_MINOR_DAMAGE,
                    Equipment::CONDITION_MAJOR_DAMAGE,
                ], true)) {
                    throw ValidationException::withMessages([
                        'items' => "Kondisi pengembalian untuk unit {$loanItem->equipment->inventory_code} tidak valid.",
                    ]);
                }
            }

            // Hitung keterlambatan dari batas pengembalian
            $today = Carbon::today();
            $dueDate = $lockedLoan->due_date->copy()->startOfDay();
            $lateDays = $today->gt($dueDate) ? (int) $dueDate->diffInDays($today) : 0;

            foreach ($selectedItems as $loanItemId => $payload) {
                /** @var LoanItem $loanItem */
                $loanItem = $loanItemsById->get($loanItemId);
                $equipment = Equipment::whereKey($loanItem->equipment_id)->lockForUpdate()->firstOrFail();

                $conditionOnReturn = $payload['condition_on_return'];
                $returnNotes = isset($payload['return_notes']) && trim((string) $payload['return_notes']) !== ''
                    ? trim((string) $payload['return_notes'])
                    : null;

                EquipmentReturn::create([
                    'loan_item_id' => $loanItem->id,
                    'processed_by' => $admin->id,
                    'returned_at' => now(),
                    'condition_on_return' => $conditionOnReturn,
                    'late_days' => $lateDays,
                    'return_notes' => $returnNotes,
                ]);

                // Lepaskan active_lock karena unit sudah dikembalikan
                $loanItem->update([
                    'active_lock' => null,
                ]);

                // Aturan bisnis: Unit yang kembali dalam kondisi rusak masuk status perawatan
                $isDamaged = in_array($conditionOnReturn, [
                    Equipment::CONDITION_MINOR_DAMAGE,
                    Equipment::CONDITION_MAJOR_DAMAGE,
                ], true);

                $nextOperationalStatus = $isDamaged
                    ? Equipment::STATUS_MAINTENANCE
                    : Equipment::STATUS_AVAILABLE;

                $equipment->update([
                    'condition' => $conditionOnReturn,
                    'operational_status' => $nextOperationalStatus,
                    'notes' => $isDamaged && $returnNotes
                        ? "Catatan Pengembalian ({$lockedLoan->loan_code}): {$returnNotes}"
                        : $equipment->notes,
                ]);
            }

            // Periksa apakah masih ada unit pada transaksi ini yang belum dikembalikan
            $hasUnreturnedItems = LoanItem::where('loan_id', $lockedLoan->id)
                ->doesntHave('returnRecord')
                ->exists();

            if (! $hasUnreturnedItems) {
                $lockedLoan->update([
                    'status' => Loan::STATUS_RETURNED,
                    'completed_return_at' => now(),
                ]);
            }

            return $lockedLoan->fresh([
                'items.equipment.category',
                'items.returnRecord.processor',
                'user',
                'approver',
                'handoverOfficer',
            ]);
        });
    }
}
