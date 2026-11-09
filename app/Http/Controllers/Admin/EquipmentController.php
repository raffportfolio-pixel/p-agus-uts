<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $status = $request->query('status');
        $condition = $request->query('condition');

        $query = Equipment::with(['category', 'activeLoanItem.loan.user'])
            ->withCount('loanItems');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('inventory_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($categoryId) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($status && in_array($status, [
            Equipment::STATUS_AVAILABLE,
            Equipment::STATUS_RESERVED,
            Equipment::STATUS_BORROWED,
            Equipment::STATUS_MAINTENANCE,
            Equipment::STATUS_INACTIVE,
        ], true)) {
            $query->where('operational_status', $status);
        }

        if ($condition && in_array($condition, [
            Equipment::CONDITION_GOOD,
            Equipment::CONDITION_MINOR_DAMAGE,
            Equipment::CONDITION_MAJOR_DAMAGE,
        ], true)) {
            $query->where('condition', $condition);
        }

        $equipmentList = $query->orderBy('inventory_code')->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.equipment.index', [
            'equipmentList' => $equipmentList,
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'status' => $status,
                'condition' => $condition,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.equipment.form', [
            'equipment' => new Equipment([
                'condition' => Equipment::CONDITION_GOOD,
                'operational_status' => Equipment::STATUS_AVAILABLE,
            ]),
            'categories' => Category::orderBy('name')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'inventory_code' => ['required', 'string', 'max:40', 'unique:equipment,inventory_code'],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:80'],
            'specifications' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1500'],
            'condition' => ['required', Rule::in([
                Equipment::CONDITION_GOOD,
                Equipment::CONDITION_MINOR_DAMAGE,
                Equipment::CONDITION_MAJOR_DAMAGE,
            ])],
            'operational_status' => ['required', Rule::in([
                Equipment::STATUS_AVAILABLE,
                Equipment::STATUS_MAINTENANCE,
                Equipment::STATUS_INACTIVE,
            ])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.required' => 'Kategori alat wajib dipilih.',
            'inventory_code.required' => 'Kode inventaris unik wajib diisi.',
            'inventory_code.unique' => 'Kode inventaris ini sudah digunakan oleh unit lain.',
            'name.required' => 'Nama unit alat wajib diisi.',
            'image.image' => 'File unggahan harus berupa gambar.',
            'image.mimes' => 'Format gambar yang didukung: JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('equipment', 'public');
        }

        // Jika kondisi rusak berat, otomatis arahkan ke perawatan bila dipilih tersedia
        $operationalStatus = $validated['operational_status'];
        if ($validated['condition'] === Equipment::CONDITION_MAJOR_DAMAGE && $operationalStatus === Equipment::STATUS_AVAILABLE) {
            $operationalStatus = Equipment::STATUS_MAINTENANCE;
        }

        $unit = Equipment::create([
            'category_id' => (int) $validated['category_id'],
            'inventory_code' => strtoupper(trim($validated['inventory_code'])),
            'name' => trim($validated['name']),
            'brand' => ! empty($validated['brand']) ? trim($validated['brand']) : null,
            'specifications' => ! empty($validated['specifications']) ? trim($validated['specifications']) : null,
            'location' => ! empty($validated['location']) ? trim($validated['location']) : null,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'image_path' => $imagePath,
            'condition' => $validated['condition'],
            'operational_status' => $operationalStatus,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()->route('admin.equipment.index')
            ->with('success', "Unit alat {$unit->inventory_code} ({$unit->name}) berhasil ditambahkan.");
    }

    public function edit(Equipment $equipment): View
    {
        $equipment->load(['category', 'activeLoanItem.loan']);

        return view('admin.equipment.form', [
            'equipment' => $equipment,
            'categories' => Category::orderBy('name')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $isLockedByActiveLoan = $equipment->activeLoanItem()->exists();

        $allowedStatuses = $isLockedByActiveLoan
            ? [$equipment->operational_status]
            : [
                Equipment::STATUS_AVAILABLE,
                Equipment::STATUS_MAINTENANCE,
                Equipment::STATUS_INACTIVE,
            ];

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'inventory_code' => ['required', 'string', 'max:40', Rule::unique('equipment', 'inventory_code')->ignore($equipment->id)],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:80'],
            'specifications' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1500'],
            'condition' => ['required', Rule::in([
                Equipment::CONDITION_GOOD,
                Equipment::CONDITION_MINOR_DAMAGE,
                Equipment::CONDITION_MAJOR_DAMAGE,
            ])],
            'operational_status' => ['required', Rule::in($allowedStatuses)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'inventory_code.unique' => 'Kode inventaris ini sudah digunakan oleh unit lain.',
            'operational_status.in' => 'Status operasional tidak dapat diubah secara manual selama unit sedang direservasi atau dipinjam.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $imagePath = $equipment->image_path;

        if ($request->boolean('remove_image') && $imagePath && ! str_starts_with($imagePath, '/')) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath && ! str_starts_with($imagePath, '/')) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('equipment', 'public');
        }

        $operationalStatus = $validated['operational_status'];
        if (! $isLockedByActiveLoan && $validated['condition'] === Equipment::CONDITION_MAJOR_DAMAGE && $operationalStatus === Equipment::STATUS_AVAILABLE) {
            $operationalStatus = Equipment::STATUS_MAINTENANCE;
        }

        $equipment->update([
            'category_id' => (int) $validated['category_id'],
            'inventory_code' => strtoupper(trim($validated['inventory_code'])),
            'name' => trim($validated['name']),
            'brand' => ! empty($validated['brand']) ? trim($validated['brand']) : null,
            'specifications' => ! empty($validated['specifications']) ? trim($validated['specifications']) : null,
            'location' => ! empty($validated['location']) ? trim($validated['location']) : null,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'image_path' => $imagePath,
            'condition' => $validated['condition'],
            'operational_status' => $operationalStatus,
            'notes' => ! empty($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        return redirect()->route('admin.equipment.index')
            ->with('success', "Data unit {$equipment->inventory_code} berhasil diperbarui.");
    }

    /**
     * Selesaikan perawatan unit sehingga kembali ke status Tersedia dan kondisi Baik.
     */
    public function completeMaintenance(Equipment $equipment): RedirectResponse
    {
        if ($equipment->activeLoanItem()->exists()) {
            return back()->withErrors([
                'status' => 'Unit sedang terikat pada peminjaman aktif.',
            ]);
        }

        $equipment->update([
            'condition' => Equipment::CONDITION_GOOD,
            'operational_status' => Equipment::STATUS_AVAILABLE,
            'notes' => trim(($equipment->notes ? $equipment->notes . ' | ' : '') . 'Perawatan selesai pada ' . now()->format('d/m/Y H:i')),
        ]);

        return back()->with('success', "Perawatan unit {$equipment->inventory_code} selesai. Unit kini berstatus Tersedia (Kondisi Baik).");
    }

    /**
     * Nonaktifkan atau aktifkan kembali unit alat yang memiliki riwayat transaksi.
     */
    public function toggleActive(Equipment $equipment): RedirectResponse
    {
        if ($equipment->activeLoanItem()->exists()) {
            return back()->withErrors([
                'status' => "Unit {$equipment->inventory_code} tidak dapat dinonaktifkan karena sedang direservasi atau dipinjam.",
            ]);
        }

        $newStatus = $equipment->operational_status === Equipment::STATUS_INACTIVE
            ? ($equipment->condition === Equipment::CONDITION_MAJOR_DAMAGE ? Equipment::STATUS_MAINTENANCE : Equipment::STATUS_AVAILABLE)
            : Equipment::STATUS_INACTIVE;

        $equipment->update([
            'operational_status' => $newStatus,
        ]);

        $msg = $newStatus === Equipment::STATUS_INACTIVE
            ? "Unit {$equipment->inventory_code} telah dinonaktifkan (riwayat transaksi tetap tersimpan)."
            : "Unit {$equipment->inventory_code} telah diaktifkan kembali.";

        return back()->with('success', $msg);
    }

    /**
     * Aturan penghapusan konsisten:
     * Unit alat yang sudah memiliki riwayat transaksi TIDAK dihapus agar riwayat terjaga,
     * melainkan dinonaktifkan. Unit yang belum pernah memiliki riwayat dapat dihapus.
     */
    public function destroy(Equipment $equipment): RedirectResponse
    {
        if ($equipment->activeLoanItem()->exists()) {
            return back()->withErrors([
                'delete' => "Unit {$equipment->inventory_code} sedang terikat reservasi/peminjaman aktif dan tidak dapat dihapus.",
            ]);
        }

        if ($equipment->hasTransactionHistory()) {
            $equipment->update([
                'operational_status' => Equipment::STATUS_INACTIVE,
            ]);

            return redirect()->route('admin.equipment.index')
                ->with('success', "Unit {$equipment->inventory_code} memiliki riwayat peminjaman sehingga tidak dihapus secara permanen, melainkan diubah menjadi Nonaktif demi menjaga integritas riwayat transaksi.");
        }

        if ($equipment->image_path && ! str_starts_with($equipment->image_path, '/')) {
            Storage::disk('public')->delete($equipment->image_path);
        }

        $code = $equipment->inventory_code;
        $equipment->delete();

        return redirect()->route('admin.equipment.index')
            ->with('success', "Unit {$code} (tanpa riwayat transaksi) berhasil dihapus.");
    }
}
