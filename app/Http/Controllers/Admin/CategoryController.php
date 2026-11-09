<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $categories = Category::withCount([
            'equipment',
            'equipment as available_equipment_count' => fn (Builder $q) => $q->where('operational_status', Equipment::STATUS_AVAILABLE),
            'equipment as borrowed_equipment_count' => fn (Builder $q) => $q->whereIn('operational_status', [Equipment::STATUS_RESERVED, Equipment::STATUS_BORROWED]),
        ])
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code_prefix', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'editingCategory' => $request->filled('edit') ? Category::find($request->query('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'code_prefix' => ['required', 'string', 'max:10', 'alpha_num'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori alat wajib diisi.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
            'code_prefix.required' => 'Kode prefiks inventaris wajib diisi (contoh: CAM, PRJ).',
        ]);

        Category::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'code_prefix' => strtoupper(trim($validated['code_prefix'])),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori '{$validated['name']}' berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'code_prefix' => ['required', 'string', 'max:10', 'alpha_num'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori alat wajib diisi.',
            'name.unique' => 'Nama kategori sudah digunakan oleh kategori lain.',
            'code_prefix.required' => 'Kode prefiks inventaris wajib diisi.',
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'code_prefix' => strtoupper(trim($validated['code_prefix'])),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori '{$category->name}' berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->equipment()->exists()) {
            return back()->withErrors([
                'delete' => "Kategori '{$category->name}' tidak dapat dihapus karena masih memiliki unit alat terdaftar. Pindahkan atau kelola unit alat terlebih dahulu.",
            ]);
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori '{$name}' berhasil dihapus.");
    }
}
