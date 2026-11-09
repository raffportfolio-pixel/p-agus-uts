<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic campus equipment data.
     */
    public function run(): void
    {
        // 1. Akun Admin / Petugas Kampus
        $admin = User::updateOrCreate(
            ['email' => 'admin@kampus.ac.id'],
            [
                'name' => 'Budi Santoso, S.Kom.',
                'nim_nip' => '198705142014041001',
                'role' => User::ROLE_ADMIN,
                'department' => 'UPT Laboratorium & Sarana Kampus',
                'phone' => '081123456780',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $admin2 = User::updateOrCreate(
            ['email' => 'petugas@kampus.ac.id'],
            [
                'name' => 'Rina Kartika, A.Md.',
                'nim_nip' => '199208212019032004',
                'role' => User::ROLE_ADMIN,
                'department' => 'Laboratorium Multimedia Terpadu',
                'phone' => '081123456781',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Akun Mahasiswa
        $mhsRizky = User::updateOrCreate(
            ['email' => 'mahasiswa@kampus.ac.id'],
            [
                'name' => 'Rizky Pratama',
                'nim_nip' => '230511014',
                'role' => User::ROLE_MAHASISWA,
                'department' => 'Teknik Informatika',
                'phone' => '081234567890',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $mhsNadia = User::updateOrCreate(
            ['email' => 'nadia@kampus.ac.id'],
            [
                'name' => 'Nadia Putri Maharani',
                'nim_nip' => '230512042',
                'role' => User::ROLE_MAHASISWA,
                'department' => 'Desain Komunikasi Visual',
                'phone' => '081298765432',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        $mhsDimas = User::updateOrCreate(
            ['email' => 'dimas@kampus.ac.id'],
            [
                'name' => 'Dimas Arya Wijaya',
                'nim_nip' => '220513088',
                'role' => User::ROLE_MAHASISWA,
                'department' => 'Ilmu Komunikasi',
                'phone' => '081345678901',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );

        // 3. Kategori Alat (5 Kategori)
        $categoriesData = [
            'CAM' => [
                'name' => 'Kamera & Fotografi',
                'description' => 'Kamera mirrorless, DSLR, dan perangkat perekaman visual untuk praktikum dan dokumentasi.',
            ],
            'PRJ' => [
                'name' => 'Proyektor & Display',
                'description' => 'Proyektor LCD/DLP resolusi tinggi untuk seminar, sidang skripsi, dan perkuliahan.',
            ],
            'MIC' => [
                'name' => 'Audio & Mikrofon',
                'description' => 'Mikrofon wireless, condenser, dan dynamic untuk produksi podcast, liputan, serta acara kampus.',
            ],
            'TRP' => [
                'name' => 'Tripod & Stabilizer',
                'description' => 'Tripod fluid head dan gimbal stabilizer untuk menjaga kestabilan pengambilan gambar.',
            ],
            'LPT' => [
                'name' => 'Laptop & Komputasi',
                'description' => 'Laptop workstation untuk rendering multimedia, pemrograman, dan operasional acara.',
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $prefix => $cat) {
            $categories[$prefix] = Category::updateOrCreate(
                ['code_prefix' => $prefix],
                [
                    'name' => $cat['name'],
                    'slug' => Str::slug($cat['name']),
                    'description' => $cat['description'],
                ]
            );
        }

        // 4. Data Unit Alat (20 Unit dengan Kode Inventaris Unik, termasuk 3 unit kamera yang sama)
        $equipmentRaw = [
            // Kamera (4 unit: 3 unit Sony Alpha a6400 identik dengan kode berbeda + 1 Canon EOS R50)
            [
                'code' => 'CAM-SNY-001',
                'cat' => 'CAM',
                'name' => 'Sony Alpha a6400 Kit 16-50mm',
                'brand' => 'Sony',
                'specs' => '24.2MP APS-C Exmor CMOS, 4K HDR Video, Lensa E PZ 16-50mm, SDXC 64GB, 2 Baterai NP-FW50',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Kabinet A1',
                'image' => '/images/equipment/camera.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Kamera mirrorless utama untuk praktikum fotografi dan produksi video pendek mahasiswa.',
            ],
            [
                'code' => 'CAM-SNY-002',
                'cat' => 'CAM',
                'name' => 'Sony Alpha a6400 Kit 16-50mm',
                'brand' => 'Sony',
                'specs' => '24.2MP APS-C Exmor CMOS, 4K HDR Video, Lensa E PZ 16-50mm, SDXC 64GB, 2 Baterai NP-FW50',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Kabinet A1',
                'image' => '/images/equipment/camera.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit kedua kamera mirrorless Sony a6400 lengkap dengan tas pelindung dan charger.',
            ],
            [
                'code' => 'CAM-SNY-003',
                'cat' => 'CAM',
                'name' => 'Sony Alpha a6400 Kit 16-50mm',
                'brand' => 'Sony',
                'specs' => '24.2MP APS-C Exmor CMOS, 4K HDR Video, Lensa E PZ 16-50mm, SDXC 64GB, 2 Baterai NP-FW50',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Kabinet A1',
                'image' => '/images/equipment/camera.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit ketiga kamera mirrorless Sony a6400 untuk dokumentasi kegiatan kemahasiswaan.',
            ],
            [
                'code' => 'CAM-CNN-004',
                'cat' => 'CAM',
                'name' => 'Canon EOS R50 Kit RF-S 18-45mm',
                'brand' => 'Canon',
                'specs' => '24.2MP APS-C CMOS, Dual Pixel CMOS AF II, 4K 30p, SDXC 64GB, Tas Canon',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Kabinet A2',
                'image' => '/images/equipment/camera.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Kamera mirrorless ringkas dengan autofokus cepat untuk liputan acara dan jurnalistik kampus.',
            ],

            // Proyektor (4 unit: 3 unit Epson EB-X500 + 1 unit BenQ MH560)
            [
                'code' => 'PRJ-EPS-001',
                'cat' => 'PRJ',
                'name' => 'Proyektor Epson EB-X500 XGA',
                'brand' => 'Epson',
                'specs' => '3600 ANSI Lumens, XGA 1024x768, 3LCD, Kabel HDMI 5m + VGA + Remote + Tas',
                'location' => 'Ruang Sarana Gd. A Lt. 1 - Rak P1',
                'image' => '/images/equipment/projector.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Proyektor standar presentasi kelas dan seminar dengan tingkat kecerahan tinggi.',
            ],
            [
                'code' => 'PRJ-EPS-002',
                'cat' => 'PRJ',
                'name' => 'Proyektor Epson EB-X500 XGA',
                'brand' => 'Epson',
                'specs' => '3600 ANSI Lumens, XGA 1024x768, 3LCD, Kabel HDMI 5m + VGA + Remote + Tas',
                'location' => 'Ruang Sarana Gd. A Lt. 1 - Rak P1',
                'image' => '/images/equipment/projector.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit kedua proyektor Epson EB-X500 untuk kegiatan himpunan dan sidang tugas akhir.',
            ],
            [
                'code' => 'PRJ-EPS-003',
                'cat' => 'PRJ',
                'name' => 'Proyektor Epson EB-X500 XGA',
                'brand' => 'Epson',
                'specs' => '3600 ANSI Lumens, XGA 1024x768, 3LCD, Kabel HDMI 5m + VGA + Remote + Tas',
                'location' => 'Ruang Sarana Gd. A Lt. 1 - Rak P1',
                'image' => '/images/equipment/projector.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit ketiga proyektor Epson EB-X500 siap pakai.',
            ],
            [
                'code' => 'PRJ-BNQ-004',
                'cat' => 'PRJ',
                'name' => 'Proyektor BenQ MH560 Full HD',
                'brand' => 'BenQ',
                'specs' => '3800 ANSI Lumens, 1080p Full HD, Kontras 20.000:1, Dual HDMI + Kabel 10m',
                'location' => 'Ruang Sarana Gd. A Lt. 1 - Rak P2',
                'image' => '/images/equipment/projector.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Proyektor resolusi Full HD untuk pemutaran karya film mahasiswa dan auditorium.',
            ],

            // Mikrofon (4 unit: 3 Rode Wireless GO II + 1 Shure SM58)
            [
                'code' => 'MIC-RDE-001',
                'cat' => 'MIC',
                'name' => 'Rode Wireless GO II Dual Channel',
                'brand' => 'Rode',
                'specs' => '2x Transmitter + 1x Receiver, On-board Recording, Deadcat Windscreen, Kabel TRS & USB-C',
                'location' => 'Lab Audio Visual Gd. B Lt. 2 - Laci M1',
                'image' => '/images/equipment/microphone.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Mikrofon clip-on nirkabel 2 pembicara untuk wawancara, pembuatan profil kampus, dan vlog.',
            ],
            [
                'code' => 'MIC-RDE-002',
                'cat' => 'MIC',
                'name' => 'Rode Wireless GO II Dual Channel',
                'brand' => 'Rode',
                'specs' => '2x Transmitter + 1x Receiver, On-board Recording, Deadcat Windscreen, Kabel TRS & USB-C',
                'location' => 'Lab Audio Visual Gd. B Lt. 2 - Laci M1',
                'image' => '/images/equipment/microphone.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit kedua Rode Wireless GO II lengkap dengan hardcase pengisi daya.',
            ],
            [
                'code' => 'MIC-RDE-003',
                'cat' => 'MIC',
                'name' => 'Rode Wireless GO II Dual Channel',
                'brand' => 'Rode',
                'specs' => '2x Transmitter + 1x Receiver, On-board Recording, Deadcat Windscreen, Kabel TRS & USB-C',
                'location' => 'Lab Audio Visual Gd. B Lt. 2 - Laci M1',
                'image' => '/images/equipment/microphone.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit ketiga Rode Wireless GO II untuk produksi tugas praktikum penyiaran.',
            ],
            [
                'code' => 'MIC-SHR-004',
                'cat' => 'MIC',
                'name' => 'Shure SM58 Dynamic Vocal Microphone Set',
                'brand' => 'Shure',
                'specs' => 'Cardioid Dynamic, Kabel XLR Canare 10m, Stand Meja + Pouch Kulit',
                'location' => 'Lab Audio Visual Gd. B Lt. 2 - Laci M2',
                'image' => '/images/equipment/microphone.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Mikrofon vokal dan podium tahan banting untuk seminar dan podcast studio.',
            ],

            // Tripod & Stabilizer (4 unit: 3 Manfrotto 290 Xtra + 1 DJI RS 3 Mini)
            [
                'code' => 'TRP-MNF-001',
                'cat' => 'TRP',
                'name' => 'Tripod Manfrotto 290 Xtra Fluid Head',
                'brand' => 'Manfrotto',
                'specs' => 'Aluminium 3-Section, Tinggi Maks 170cm, Beban 5kg, Quick Release Plate 200PL + Tas',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Rak T1',
                'image' => '/images/equipment/tripod.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Tripod fluid head profesional untuk pergerakan panning video yang halus.',
            ],
            [
                'code' => 'TRP-MNF-002',
                'cat' => 'TRP',
                'name' => 'Tripod Manfrotto 290 Xtra Fluid Head',
                'brand' => 'Manfrotto',
                'specs' => 'Aluminium 3-Section, Tinggi Maks 170cm, Beban 5kg, Quick Release Plate 200PL + Tas',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Rak T1',
                'image' => '/images/equipment/tripod.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit kedua tripod Manfrotto 290 Xtra.',
            ],
            [
                'code' => 'TRP-MNF-003',
                'cat' => 'TRP',
                'name' => 'Tripod Manfrotto 290 Xtra Fluid Head',
                'brand' => 'Manfrotto',
                'specs' => 'Aluminium 3-Section, Tinggi Maks 170cm, Beban 5kg, Quick Release Plate 200PL + Tas',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Rak T1',
                'image' => '/images/equipment/tripod.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit ketiga tripod Manfrotto 290 Xtra siap pakai.',
            ],
            [
                'code' => 'TRP-DJI-004',
                'cat' => 'TRP',
                'name' => 'Gimbal Stabilizer DJI RS 3 Mini',
                'brand' => 'DJI',
                'specs' => '3-Axis Motorized Gimbal, Payload 2kg, Native Vertical Shooting, Bluetooth Shutter',
                'location' => 'Lab Multimedia Gd. B Lt. 2 - Kabinet B1',
                'image' => '/images/equipment/tripod.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Stabilizer kamera 3-axis untuk pengambilan gambar bergerak (tracking shot).',
            ],

            // Laptop (4 unit: 2 ASUS ROG Zephyrus G14 + 2 Lenovo ThinkPad T14)
            [
                'code' => 'LPT-ASU-001',
                'cat' => 'LPT',
                'name' => 'Laptop ASUS ROG Zephyrus G14 Workstation',
                'brand' => 'ASUS',
                'specs' => 'AMD Ryzen 9, RAM 16GB DDR5, SSD 1TB NVMe, RTX 4060 8GB, Layar 14" QHD+ 165Hz + Charger',
                'location' => 'Lab Komputasi Gd. C Lt. 3 - Loker L1',
                'image' => '/images/equipment/laptop.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Laptop performa tinggi untuk editing video 4K, 3D rendering, dan demo AI.',
            ],
            [
                'code' => 'LPT-ASU-002',
                'cat' => 'LPT',
                'name' => 'Laptop ASUS ROG Zephyrus G14 Workstation',
                'brand' => 'ASUS',
                'specs' => 'AMD Ryzen 9, RAM 16GB DDR5, SSD 1TB NVMe, RTX 4060 8GB, Layar 14" QHD+ 165Hz + Charger',
                'location' => 'Lab Komputasi Gd. C Lt. 3 - Loker L1',
                'image' => '/images/equipment/laptop.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit kedua laptop workstation ASUS ROG Zephyrus G14.',
            ],
            [
                'code' => 'LPT-LNV-003',
                'cat' => 'LPT',
                'name' => 'Laptop Lenovo ThinkPad T14 Gen 4',
                'brand' => 'Lenovo',
                'specs' => 'Intel Core i7-1355U, RAM 16GB, SSD 512GB, Layar 14" WUXGA IPS, Windows 11 Pro + Tas',
                'location' => 'Lab Komputasi Gd. C Lt. 3 - Loker L2',
                'image' => '/images/equipment/laptop.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Laptop bisnis andal untuk operator acara, registrasi peserta, dan presentasi.',
            ],
            [
                'code' => 'LPT-LNV-004',
                'cat' => 'LPT',
                'name' => 'Laptop Lenovo ThinkPad T14 Gen 4',
                'brand' => 'Lenovo',
                'specs' => 'Intel Core i7-1355U, RAM 16GB, SSD 512GB, Layar 14" WUXGA IPS, Windows 11 Pro + Tas',
                'location' => 'Lab Komputasi Gd. C Lt. 3 - Loker L2',
                'image' => '/images/equipment/laptop.svg',
                'condition' => Equipment::CONDITION_GOOD,
                'status' => Equipment::STATUS_AVAILABLE,
                'desc' => 'Unit kedua laptop Lenovo ThinkPad T14 Gen 4.',
            ],
        ];

        $units = [];
        foreach ($equipmentRaw as $item) {
            $units[$item['code']] = Equipment::updateOrCreate(
                ['inventory_code' => $item['code']],
                [
                    'category_id' => $categories[$item['cat']]->id,
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'specifications' => $item['specs'],
                    'location' => $item['location'],
                    'description' => $item['desc'],
                    'image_path' => $item['image'],
                    'condition' => $item['condition'],
                    'operational_status' => $item['status'],
                ]
            );
        }

        // Hindari duplikasi transaksi bila seeder dijalankan berulang
        if (Loan::count() > 0) {
            return;
        }

        $today = Carbon::today();

        // 5. Contoh Transaksi yang Konsisten dengan Aturan Bisnis

        // TRANSAKSI 1: Status 'menunggu' (Belum mereservasi alat -> active_lock = null, unit tetap 'tersedia')
        $loanPending = Loan::create([
            'loan_code' => 'PMJ-202611-0001',
            'user_id' => $mhsRizky->id,
            'purpose' => 'Praktikum Sinematografi & Tata Cahaya Kelompok 3',
            'course_or_organization' => 'Mata Kuliah produksi Audio Visual',
            'lecturer_or_pic' => 'Dr. Hendra Wijaya, M.Sn.',
            'requested_at' => now()->subHours(5),
            'planned_pickup_date' => $today->copy()->addDay()->toDateString(),
            'due_date' => $today->copy()->addDays(3)->toDateString(),
            'status' => Loan::STATUS_PENDING,
        ]);
        LoanItem::create([
            'loan_id' => $loanPending->id,
            'equipment_id' => $units['CAM-SNY-001']->id,
            'active_lock' => null,
        ]);
        LoanItem::create([
            'loan_id' => $loanPending->id,
            'equipment_id' => $units['TRP-MNF-001']->id,
            'active_lock' => null,
        ]);

        // TRANSAKSI 2: Status 'disetujui' (Mereservasi unit terpilih -> active_lock = 1, unit 'direservasi')
        $loanApproved = Loan::create([
            'loan_code' => 'PMJ-202611-0002',
            'user_id' => $mhsNadia->id,
            'purpose' => 'Dokumentasi Pameran Karya Desain Komunikasi Visual',
            'course_or_organization' => 'Himpunan Mahasiswa DKV',
            'lecturer_or_pic' => 'Arif Rahman, M.Ds.',
            'requested_at' => now()->subDay(),
            'planned_pickup_date' => $today->toDateString(),
            'due_date' => $today->copy()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'approved_by' => $admin->id,
            'approved_at' => now()->subHours(3),
            'admin_notes' => 'Disetujui. Silakan ambil unit di Loket Lab Multimedia Gd. B Lt. 2 dengan membawa KTM asli.',
        ]);
        foreach (['CAM-SNY-002', 'MIC-RDE-001'] as $code) {
            LoanItem::create([
                'loan_id' => $loanApproved->id,
                'equipment_id' => $units[$code]->id,
                'active_lock' => 1,
            ]);
            $units[$code]->update(['operational_status' => Equipment::STATUS_RESERVED]);
        }

        // TRANSAKSI 3: Status 'dipinjam' dengan Pengembalian Sebagian (1 unit sudah kembali, 1 unit masih dipinjam)
        $loanPartial = Loan::create([
            'loan_code' => 'PMJ-202611-0003',
            'user_id' => $mhsRizky->id,
            'purpose' => 'Workshop Cloud Computing & Demo Aplikasi Web',
            'course_or_organization' => 'Himpunan Mahasiswa Teknik Informatika',
            'lecturer_or_pic' => 'Agus Setiawan, M.Kom.',
            'requested_at' => now()->subDays(2),
            'planned_pickup_date' => $today->copy()->subDay()->toDateString(),
            'due_date' => $today->copy()->addDays(2)->toDateString(),
            'actual_handover_at' => now()->subDay()->setTime(9, 15),
            'status' => Loan::STATUS_BORROWED,
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(2)->addHours(2),
            'handed_over_by' => $admin->id,
            'admin_notes' => 'Kabel HDMI 5m dan charger laptop lengkap saat diserahkan.',
        ]);

        // Item 3A: Masih dipinjam
        LoanItem::create([
            'loan_id' => $loanPartial->id,
            'equipment_id' => $units['PRJ-EPS-001']->id,
            'condition_on_handover' => Equipment::CONDITION_GOOD,
            'handover_notes' => 'Lengkap dengan tas, kabel HDMI, dan remote.',
            'active_lock' => 1,
        ]);
        $units['PRJ-EPS-001']->update(['operational_status' => Equipment::STATUS_BORROWED]);

        // Item 3B: Sudah dikembalikan lebih awal (Pengembalian Sebagian)
        $partialReturnedItem = LoanItem::create([
            'loan_id' => $loanPartial->id,
            'equipment_id' => $units['LPT-ASU-001']->id,
            'condition_on_handover' => Equipment::CONDITION_GOOD,
            'handover_notes' => 'Unit laptop + adaptor original 240W.',
            'active_lock' => null, // Sudah kembali
        ]);
        EquipmentReturn::create([
            'loan_item_id' => $partialReturnedItem->id,
            'processed_by' => $admin2->id,
            'returned_at' => now()->subHours(2),
            'condition_on_return' => Equipment::CONDITION_GOOD,
            'late_days' => 0,
            'return_notes' => 'Unit laptop dikembalikan lebih awal dalam kondisi sangat baik.',
        ]);
        $units['LPT-ASU-001']->update(['operational_status' => Equipment::STATUS_AVAILABLE]);

        // TRANSAKSI 4: Status 'dipinjam' dan TERLAMBAT (Overdue: due_date 3 hari lalu, unit belum kembali)
        $loanOverdue = Loan::create([
            'loan_code' => 'PMJ-202611-0004',
            'user_id' => $mhsDimas->id,
            'purpose' => 'Liputan Dokumenter Profil UKM Kampus',
            'course_or_organization' => 'Lembaga Pers Mahasiswa',
            'lecturer_or_pic' => 'Drs. Bambang Sudibyo, M.Si.',
            'requested_at' => now()->subDays(7),
            'planned_pickup_date' => $today->copy()->subDays(6)->toDateString(),
            'due_date' => $today->copy()->subDays(3)->toDateString(),
            'actual_handover_at' => now()->subDays(6)->setTime(10, 0),
            'status' => Loan::STATUS_BORROWED,
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(7)->addHours(3),
            'handed_over_by' => $admin2->id,
            'admin_notes' => 'Diserahkan lengkap dengan baterai cadangan.',
        ]);
        foreach (['CAM-SNY-003', 'MIC-RDE-002'] as $code) {
            LoanItem::create([
                'loan_id' => $loanOverdue->id,
                'equipment_id' => $units[$code]->id,
                'condition_on_handover' => Equipment::CONDITION_GOOD,
                'handover_notes' => 'Kondisi fisik mulus dan fungsi diuji normal.',
                'active_lock' => 1,
            ]);
            $units[$code]->update(['operational_status' => Equipment::STATUS_BORROWED]);
        }

        // TRANSAKSI 5: Status 'dikembalikan' (Selesai, 1 unit kembali baik, 1 unit kembali rusak_ringan -> masuk status 'perawatan')
        $loanReturned = Loan::create([
            'loan_code' => 'PMJ-202611-0005',
            'user_id' => $mhsNadia->id,
            'purpose' => 'Sidang Terbuka & Presentasi Tugas Akhir Studio',
            'course_or_organization' => 'Program Studi DKV',
            'lecturer_or_pic' => 'Arif Rahman, M.Ds.',
            'requested_at' => now()->subDays(12),
            'planned_pickup_date' => $today->copy()->subDays(10)->toDateString(),
            'due_date' => $today->copy()->subDays(8)->toDateString(),
            'actual_handover_at' => now()->subDays(10)->setTime(8, 30),
            'completed_return_at' => now()->subDays(8)->setTime(15, 45),
            'status' => Loan::STATUS_RETURNED,
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(11),
            'handed_over_by' => $admin->id,
        ]);

        $retItemGood = LoanItem::create([
            'loan_id' => $loanReturned->id,
            'equipment_id' => $units['PRJ-EPS-002']->id,
            'condition_on_handover' => Equipment::CONDITION_GOOD,
            'handover_notes' => 'Lengkap.',
            'active_lock' => null,
        ]);
        EquipmentReturn::create([
            'loan_item_id' => $retItemGood->id,
            'processed_by' => $admin->id,
            'returned_at' => now()->subDays(8)->setTime(15, 45),
            'condition_on_return' => Equipment::CONDITION_GOOD,
            'late_days' => 0,
            'return_notes' => 'Lampu proyektor dan kabel berfungsi normal.',
        ]);

        $retItemDamaged = LoanItem::create([
            'loan_id' => $loanReturned->id,
            'equipment_id' => $units['TRP-MNF-002']->id,
            'condition_on_handover' => Equipment::CONDITION_GOOD,
            'handover_notes' => 'Lengkap dengan quick release plate.',
            'active_lock' => null,
        ]);
        EquipmentReturn::create([
            'loan_item_id' => $retItemDamaged->id,
            'processed_by' => $admin->id,
            'returned_at' => now()->subDays(8)->setTime(15, 45),
            'condition_on_return' => Equipment::CONDITION_MINOR_DAMAGE,
            'late_days' => 0,
            'return_notes' => 'Tuas pengunci kaki bawah agak longgar, perlu pengencangan baut oleh teknisi lab.',
        ]);
        // Sesuai aturan bisnis: unit yang kembali dalam kondisi rusak masuk status perawatan
        $units['TRP-MNF-002']->update([
            'condition' => Equipment::CONDITION_MINOR_DAMAGE,
            'operational_status' => Equipment::STATUS_MAINTENANCE,
            'notes' => 'Catatan Pengembalian (PMJ-202611-0005): Tuas pengunci kaki bawah agak longgar, perlu pengencangan baut oleh teknisi lab.',
        ]);

        // TRANSAKSI 6: Status 'ditolak'
        $loanRejected = Loan::create([
            'loan_code' => 'PMJ-202611-0006',
            'user_id' => $mhsDimas->id,
            'purpose' => 'Pembuatan Konten Pribadi di Luar Kegiatan Kampus',
            'course_or_organization' => 'Non-Akademik',
            'lecturer_or_pic' => '-',
            'requested_at' => now()->subDays(5),
            'planned_pickup_date' => $today->copy()->subDays(4)->toDateString(),
            'due_date' => $today->copy()->subDays(2)->toDateString(),
            'status' => Loan::STATUS_REJECTED,
            'rejection_reason' => 'Fasilitas laboratorium hanya diperuntukkan bagi kegiatan akademik, praktikum perkuliahan, atau kegiatan resmi organisasi kemahasiswaan dengan dosen/pembina penanggung jawab.',
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(5)->addHours(4),
        ]);
        LoanItem::create([
            'loan_id' => $loanRejected->id,
            'equipment_id' => $units['TRP-DJI-004']->id,
            'active_lock' => null,
        ]);

        // TRANSAKSI 7: Status 'dibatalkan'
        $loanCancelled = Loan::create([
            'loan_code' => 'PMJ-202611-0007',
            'user_id' => $mhsRizky->id,
            'purpose' => 'Presentasi Seminar Proposal Skripsi',
            'course_or_organization' => 'Program Studi Teknik Informatika',
            'lecturer_or_pic' => 'Agus Setiawan, M.Kom.',
            'requested_at' => now()->subDays(4),
            'planned_pickup_date' => $today->copy()->subDays(2)->toDateString(),
            'due_date' => $today->copy()->subDays(2)->toDateString(),
            'status' => Loan::STATUS_CANCELLED,
            'cancellation_reason' => 'Dibatalkan karena ruang seminar gedung C sudah menyediakan proyektor terpasang.',
        ]);
        LoanItem::create([
            'loan_id' => $loanCancelled->id,
            'equipment_id' => $units['PRJ-EPS-003']->id,
            'active_lock' => null,
        ]);
    }
}
