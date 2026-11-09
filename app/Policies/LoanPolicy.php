<?php

namespace App\Policies;

use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    /**
     * Mahasiswa hanya dapat melihat transaksi miliknya sendiri.
     * Admin dapat melihat seluruh transaksi.
     */
    public function view(User $user, Loan $loan): bool
    {
        return $user->isAdmin() || $loan->user_id === $user->id;
    }

    /**
     * Hanya mahasiswa yang mengajukan peminjaman melalui formulir mahasiswa.
     */
    public function create(User $user): bool
    {
        return $user->isMahasiswa();
    }

    /**
     * Mahasiswa hanya dapat membatalkan pengajuan miliknya yang masih berstatus 'menunggu'.
     */
    public function cancel(User $user, Loan $loan): bool
    {
        return $user->isMahasiswa()
            && $loan->user_id === $user->id
            && $loan->status === Loan::STATUS_PENDING;
    }

    /**
     * Hanya admin yang dapat menyetujui atau menolak pengajuan.
     */
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }
}

