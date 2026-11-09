<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class SipakLoanSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * 1. Pemeriksaan Registrasi Publik (selalu menghasilkan akun mahasiswa), Login, dan Pembatasan Peran.
     */
    public function test_public_registration_creates_student_role_and_enforces_role_restrictions(): void
    {
        $response = $this->post(route('register.submit'), [
            'name' => 'Siti Aminah',
            'nim_nip' => '230519901',
            'email' => 'siti.aminah@kampus.ac.id',
            'department' => 'Sistem Informasi',
            'phone' => '081200009999',
            'role' => 'admin', // Percobaan injeksi role admin harus diabaikan
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $user = User::where('email', 'siti.aminah@kampus.ac.id')->firstOrFail();
        $this->assertSame(User::ROLE_MAHASISWA, $user->role);

        // Mahasiswa tidak boleh mengakses rute Admin
        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->actingAs($user)
            ->get(route('admin.loans.index'))
            ->assertStatus(403);

        // Perintah CLI sipak:create-admin menghasilkan akun admin secara terkontrol
        $this->artisan('sipak:create-admin', [
            '--name' => 'Admin Terkontrol',
            '--email' => 'admin.baru@kampus.ac.id',
            '--nip' => '199001012020011009',
            '--password' => 'adminpass123',
        ])->assertExitCode(0);

        $newAdmin = User::where('email', 'admin.baru@kampus.ac.id')->firstOrFail();
        $this->assertTrue($newAdmin->isAdmin());
    }

    /**
     * 2. Pemeriksaan Pengelolaan Kategori & Unit Alat serta Aturan Penghapusan/Penonaktifan.
     */
    public function test_admin_can_manage_categories_and_equipment_with_history_protection(): void
    {
        $admin = User::where('email', 'admin@kampus.ac.id')->firstOrFail();

        // Buat kategori baru
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Perangkat Jaringan',
            'code_prefix' => 'NET',
            'description' => 'Router dan switch praktikum jaringan komputer.',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::where('code_prefix', 'NET')->firstOrFail();

        // Buat unit alat baru dengan kode inventaris unik
        $this->actingAs($admin)->post(route('admin.equipment.store'), [
            'category_id' => $category->id,
            'inventory_code' => 'NET-MKT-001',
            'name' => 'MikroTik RB4011iGS+RM',
            'brand' => 'MikroTik',
            'specifications' => '10x Gigabit Ethernet, SFP+ 10Gbps',
            'location' => 'Lab Jaringan Gd. C Lt. 2',
            'condition' => Equipment::CONDITION_GOOD,
            'operational_status' => Equipment::STATUS_AVAILABLE,
        ])->assertRedirect(route('admin.equipment.index'));

        $newUnit = Equipment::where('inventory_code', 'NET-MKT-001')->firstOrFail();

        // Kategori yang masih memiliki unit alat tidak boleh dihapus
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Unit yang memiliki riwayat transaksi tidak dihapus permanen, melainkan dinonaktifkan
        $unitWithHistory = Equipment::where('inventory_code', 'PRJ-EPS-002')->firstOrFail();
        $this->assertTrue($unitWithHistory->hasTransactionHistory());

        $this->actingAs($admin)
            ->delete(route('admin.equipment.destroy', $unitWithHistory))
            ->assertRedirect(route('admin.equipment.index'));

        $this->assertDatabaseHas('equipment', [
            'id' => $unitWithHistory->id,
            'operational_status' => Equipment::STATUS_INACTIVE,
        ]);

        // Unit tanpa riwayat transaksi dapat dihapus
        $this->actingAs($admin)
            ->delete(route('admin.equipment.destroy', $newUnit))
            ->assertRedirect(route('admin.equipment.index'));

        $this->assertDatabaseMissing('equipment', ['id' => $newUnit->id]);
    }

    /**
     * 3. Pemeriksaan Pengajuan beberapa unit, Pencegahan unit berulang, dan Penanganan Double-Submit (Idempotency).
     */
    public function test_student_can_request_multiple_units_and_idempotency_prevents_duplicate_submission(): void
    {
        $student = User::where('email', 'mahasiswa@kampus.ac.id')->firstOrFail();
        $unit1 = Equipment::where('inventory_code', 'CAM-CNN-004')->firstOrFail();
        $unit2 = Equipment::where('inventory_code', 'MIC-RDE-003')->firstOrFail();

        // Cegah unit yang sama dimasukkan berulang dalam satu pengajuan
        $this->actingAs($student)->post(route('student.loans.store'), [
            'purpose' => 'Uji Duplikasi Unit',
            'course_or_organization' => 'Teknik Informatika',
            'lecturer_or_pic' => 'Dosen Uji',
            'planned_pickup_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(2)->toDateString(),
            'equipment_ids' => [$unit1->id, $unit1->id],
        ])->assertSessionHasErrors('equipment_ids.1');

        // Pengiriman dengan idempotency_key yang sama dua kali hanya menghasilkan 1 transaksi
        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'purpose' => 'Liputan Seminar Nasional AI',
            'course_or_organization' => 'BEM Fakultas',
            'lecturer_or_pic' => 'Dr. Hendra',
            'planned_pickup_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(2)->toDateString(),
            'equipment_ids' => [$unit1->id, $unit2->id],
            'idempotency_key' => $idempotencyKey,
        ];

        $this->actingAs($student)->post(route('student.loans.store'), $payload)->assertRedirect();
        $this->actingAs($student)->post(route('student.loans.store'), $payload)->assertRedirect();

        $this->assertSame(1, Loan::where('idempotency_key', $idempotencyKey)->count());

        $loan = Loan::where('idempotency_key', $idempotencyKey)->firstOrFail();
        $this->assertSame(Loan::STATUS_PENDING, $loan->status);
        $this->assertCount(2, $loan->items);

        // Pengajuan menunggu belum mereservasi alat
        $this->assertSame(Equipment::STATUS_AVAILABLE, $unit1->fresh()->operational_status);
        $this->assertSame(Equipment::STATUS_AVAILABLE, $unit2->fresh()->operational_status);
    }

    /**
     * 4. Pemeriksaan Pembatasan Akses terhadap Transaksi Pengguna Lain (Otorisasi Policy).
     */
    public function test_student_cannot_view_or_cancel_another_students_loan(): void
    {
        $rizky = User::where('email', 'mahasiswa@kampus.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia@kampus.ac.id')->firstOrFail();

        $rizkyPendingLoan = Loan::where('loan_code', 'PMJ-202611-0001')->firstOrFail();
        $this->assertSame($rizky->id, $rizkyPendingLoan->user_id);

        // Nadia mencoba melihat detail pengajuan Rizky -> 403 Forbidden
        $this->actingAs($nadia)
            ->get(route('student.loans.show', $rizkyPendingLoan))
            ->assertStatus(403);

        // Nadia mencoba membatalkan pengajuan Rizky -> 403 Forbidden
        $this->actingAs($nadia)
            ->post(route('student.loans.cancel', $rizkyPendingLoan))
            ->assertStatus(403);

        // Rizky membatalkan pengajuannya sendiri yang masih menunggu -> Berhasil
        $this->actingAs($rizky)
            ->post(route('student.loans.cancel', $rizkyPendingLoan), [
                'cancellation_reason' => 'Jadwal berubah',
            ])
            ->assertRedirect(route('student.loans.show', $rizkyPendingLoan));

        $this->assertSame(Loan::STATUS_CANCELLED, $rizkyPendingLoan->fresh()->status);
    }

    /**
     * 5. Pemeriksaan Pencegahan Persetujuan Dua Peminjaman Aktif untuk Unit yang Sama.
     */
    public function test_prevents_approving_two_active_loans_for_the_same_equipment_unit(): void
    {
        $admin = User::where('email', 'admin@kampus.ac.id')->firstOrFail();
        $rizky = User::where('email', 'mahasiswa@kampus.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia@kampus.ac.id')->firstOrFail();

        $sharedUnit = Equipment::where('inventory_code', 'PRJ-BNQ-004')->firstOrFail();
        $otherUnit = Equipment::where('inventory_code', 'LPT-LNV-003')->firstOrFail();

        // Dua mahasiswa mengajukan unit PRJ-BNQ-004 yang sama (keduanya berstatus 'menunggu' karena menunggu belum mereservasi)
        $this->actingAs($rizky)->post(route('student.loans.store'), [
            'purpose' => 'Pengajuan Mahasiswa A',
            'course_or_organization' => 'Prodi TI',
            'lecturer_or_pic' => 'Dosen A',
            'planned_pickup_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(2)->toDateString(),
            'equipment_ids' => [$sharedUnit->id],
            'idempotency_key' => 'key-loan-a',
        ]);

        $this->actingAs($nadia)->post(route('student.loans.store'), [
            'purpose' => 'Pengajuan Mahasiswa B',
            'course_or_organization' => 'Prodi DKV',
            'lecturer_or_pic' => 'Dosen B',
            'planned_pickup_date' => Carbon::today()->toDateString(),
            'due_date' => Carbon::today()->addDays(2)->toDateString(),
            'equipment_ids' => [$sharedUnit->id, $otherUnit->id],
            'idempotency_key' => 'key-loan-b',
        ]);

        $loanA = Loan::where('idempotency_key', 'key-loan-a')->firstOrFail();
        $loanB = Loan::where('idempotency_key', 'key-loan-b')->firstOrFail();

        // Admin menyetujui Pengajuan A -> Berhasil & mereservasi PRJ-BNQ-004
        $this->actingAs($admin)
            ->post(route('admin.loans.approve', $loanA), ['admin_notes' => 'Disetujui untuk A'])
            ->assertRedirect(route('admin.loans.show', $loanA));

        $this->assertSame(Loan::STATUS_APPROVED, $loanA->fresh()->status);
        $this->assertSame(Equipment::STATUS_RESERVED, $sharedUnit->fresh()->operational_status);

        // Admin mencoba menyetujui Pengajuan B yang juga meminta PRJ-BNQ-004 -> Ditolak oleh validasi ketersediaan!
        $this->actingAs($admin)
            ->post(route('admin.loans.approve', $loanB))
            ->assertSessionHasErrors('equipment');

        $this->assertSame(Loan::STATUS_PENDING, $loanB->fresh()->status);
        // Unit kedua pada Pengajuan B (LPT-LNV-003) tidak boleh ikut terkunci karena transaksi bersifat atomik (rollback)
        $this->assertSame(Equipment::STATUS_AVAILABLE, $otherUnit->fresh()->operational_status);
    }

    /**
     * 6. Pemeriksaan Siklus Lengkap: Persetujuan -> Penyerahan -> Pengembalian Sebagian -> Pengembalian Seluruh Unit & Status Perawatan.
     */
    public function test_full_lifecycle_handover_partial_return_full_return_and_damaged_unit_enters_maintenance(): void
    {
        $admin = User::where('email', 'admin@kampus.ac.id')->firstOrFail();

        // Ambil transaksi yang sudah berstatus 'disetujui' dari seeder (PMJ-202611-0002: CAM-SNY-002 & MIC-RDE-001)
        $loan = Loan::with('items.equipment')->where('loan_code', 'PMJ-202611-0002')->firstOrFail();
        $this->assertSame(Loan::STATUS_APPROVED, $loan->status);

        $item1 = $loan->items[0]; // CAM-SNY-002
        $item2 = $loan->items[1]; // MIC-RDE-001

        // 1. Admin mencatat penyerahan fisik alat
        $this->actingAs($admin)->post(route('admin.loans.handover', $loan), [
            'item_conditions' => [
                $item1->id => Equipment::CONDITION_GOOD,
                $item2->id => Equipment::CONDITION_GOOD,
            ],
            'item_notes' => [
                $item1->id => 'Baterai penuh',
                $item2->id => '2 transmitter lengkap',
            ],
            'admin_notes' => 'Diserahkan di loket lab.',
        ])->assertRedirect(route('admin.loans.show', $loan));

        $loan->refresh();
        $this->assertSame(Loan::STATUS_BORROWED, $loan->status);
        $this->assertNotNull($loan->actual_handover_at);
        $this->assertSame(Equipment::STATUS_BORROWED, $item1->equipment->fresh()->operational_status);
        $this->assertSame(Equipment::STATUS_BORROWED, $item2->equipment->fresh()->operational_status);

        // 2. Pengembalian Sebagian: Hanya mengembalikan Item 1 (CAM-SNY-002) dalam kondisi Baik
        $this->actingAs($admin)->post(route('admin.returns.process', $loan), [
            'items' => [
                $item1->id => [
                    'selected' => '1',
                    'condition_on_return' => Equipment::CONDITION_GOOD,
                    'return_notes' => 'Kembali tepat waktu dan mulus.',
                ],
            ],
        ])->assertRedirect(route('admin.returns.show', $loan));

        $loan->refresh();
        // Transaksi masih 'dipinjam' karena Item 2 belum dikembalikan
        $this->assertSame(Loan::STATUS_BORROWED, $loan->status);
        $this->assertSame(Equipment::STATUS_AVAILABLE, $item1->equipment->fresh()->operational_status);
        $this->assertSame(Equipment::STATUS_BORROWED, $item2->equipment->fresh()->operational_status);

        // 3. Pengembalian Sisa Unit: Mengembalikan Item 2 (MIC-RDE-001) dalam kondisi Rusak Ringan
        $this->actingAs($admin)->post(route('admin.returns.process', $loan), [
            'items' => [
                $item2->id => [
                    'selected' => '1',
                    'condition_on_return' => Equipment::CONDITION_MINOR_DAMAGE,
                    'return_notes' => 'Klip penjepit transmitter longgar.',
                ],
            ],
        ])->assertRedirect(route('admin.returns.show', $loan));

        $loan->refresh();
        // Seluruh unit sudah kembali -> Transaksi otomatis berstatus 'dikembalikan'
        $this->assertSame(Loan::STATUS_RETURNED, $loan->status);
        $this->assertNotNull($loan->completed_return_at);

        // Unit yang kembali dalam kondisi rusak otomatis masuk status operasional 'perawatan'
        $item2Equipment = $item2->equipment->fresh();
        $this->assertSame(Equipment::CONDITION_MINOR_DAMAGE, $item2Equipment->condition);
        $this->assertSame(Equipment::STATUS_MAINTENANCE, $item2Equipment->operational_status);
    }

    /**
     * 7. Pemeriksaan Perhitungan Keterlambatan dan Halaman Laporan.
     */
    public function test_overdue_calculation_and_report_generation(): void
    {
        $admin = User::where('email', 'admin@kampus.ac.id')->firstOrFail();

        // PMJ-202611-0004 memiliki due_date 3 hari lalu dan masih dipinjam
        $overdueLoan = Loan::where('loan_code', 'PMJ-202611-0004')->firstOrFail();
        $this->assertTrue($overdueLoan->isOverdue());
        $this->assertSame(3, $overdueLoan->currentLateDays());

        // Halaman laporan dapat diakses oleh admin dan menampilkan transaksi
        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'terlambat']))
            ->assertStatus(200)
            ->assertSee('PMJ-202611-0004');

        // Ekspor CSV laporan berjalan dengan baik
        $this->actingAs($admin)
            ->get(route('admin.reports.csv'))
            ->assertStatus(200);
    }

    /**
     * 8. Pemeriksaan Penolakan Wajib Alasan & Pencegahan Transisi Status yang Tidak Valid.
     */
    public function test_rejection_requires_reason_and_invalid_state_transitions_are_blocked(): void
    {
        $admin = User::where('email', 'admin@kampus.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia@kampus.ac.id')->firstOrFail();

        $pendingLoan = Loan::where('loan_code', 'PMJ-202611-0001')->firstOrFail();
        $approvedLoan = Loan::where('loan_code', 'PMJ-202611-0002')->firstOrFail();

        // Penolakan tanpa alasan wajib gagal validasi
        $this->actingAs($admin)
            ->post(route('admin.loans.reject', $pendingLoan), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // Penyerahan pada pengajuan yang masih 'menunggu' harus ditolak
        $this->actingAs($admin)
            ->post(route('admin.loans.handover', $pendingLoan))
            ->assertSessionHasErrors('status');

        // Pengembalian pada transaksi yang baru 'disetujui' (belum diserahkan) harus ditolak
        $firstItem = $approvedLoan->items()->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.returns.process', $approvedLoan), [
                'items' => [
                    $firstItem->id => [
                        'selected' => '1',
                        'condition_on_return' => Equipment::CONDITION_GOOD,
                    ],
                ],
            ])
            ->assertSessionHasErrors('status');

        // Mahasiswa tidak dapat membatalkan pengajuan yang sudah 'disetujui'
        $this->actingAs($nadia)
            ->post(route('student.loans.cancel', $approvedLoan))
            ->assertStatus(403);

        // Penolakan dengan alasan valid pada pengajuan menunggu berhasil
        $this->actingAs($admin)
            ->post(route('admin.loans.reject', $pendingLoan), [
                'rejection_reason' => 'Jadwal praktikum pada tanggal tersebut dialihkan ke ruang studio utama.',
            ])
            ->assertRedirect(route('admin.loans.show', $pendingLoan));

        $this->assertSame(Loan::STATUS_REJECTED, $pendingLoan->fresh()->status);

        // Pengajuan yang sudah ditolak tidak dapat disetujui kembali
        $this->actingAs($admin)
            ->post(route('admin.loans.approve', $pendingLoan))
            ->assertSessionHasErrors('status');
    }

    /**
     * 9. Pemeriksaan Seluruh Halaman Aplikasi (Mahasiswa & Admin) serta Konsistensi Indikator Dashboard Admin.
     */
    public function test_all_application_pages_render_and_admin_dashboard_indicators_are_consistent(): void
    {
        $admin = User::where('email', 'admin@kampus.ac.id')->firstOrFail();
        $student = User::where('email', 'mahasiswa@kampus.ac.id')->firstOrFail();
        $equipment = Equipment::firstOrFail();
        $studentLoan = Loan::where('user_id', $student->id)->firstOrFail();
        $borrowedLoan = Loan::where('status', Loan::STATUS_BORROWED)->firstOrFail();

        // Halaman Guest
        $this->get(route('login'))->assertStatus(200);
        $this->get(route('register'))->assertStatus(200);

        // Halaman Mahasiswa
        $this->actingAs($student)->get(route('student.dashboard'))->assertStatus(200);
        $this->actingAs($student)->get(route('catalog.index'))->assertStatus(200);
        $this->actingAs($student)->get(route('catalog.show', $equipment))->assertStatus(200);
        $this->actingAs($student)->get(route('student.loans.create'))->assertStatus(200);
        $this->actingAs($student)->get(route('student.loans.index'))->assertStatus(200);
        $this->actingAs($student)->get(route('student.loans.history'))->assertStatus(200);
        $this->actingAs($student)->get(route('student.loans.show', $studentLoan))->assertStatus(200);
        $this->actingAs($student)->get(route('profile.edit'))->assertStatus(200);

        // Halaman Admin & Indikator Dashboard
        $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboardResponse->assertStatus(200);
        $indicators = $dashboardResponse->viewData('indicators');

        $this->assertSame(20, $indicators['total_equipment']);
        $this->assertSame(1, $indicators['pending_loans']);
        $this->assertSame(3, $indicators['active_loans']); // 1 disetujui + 2 dipinjam
        $this->assertSame(1, $indicators['overdue_loans']); // PMJ-202611-0004

        $this->actingAs($admin)->get(route('admin.categories.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.equipment.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.equipment.create'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.equipment.edit', $equipment))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.loans.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.loans.show', $studentLoan))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.returns.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.returns.show', $borrowedLoan))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertStatus(200);
    }
}
