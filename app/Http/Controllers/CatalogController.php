<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $status = $request->query('status');
        $condition = $request->query('condition');

        $query = Equipment::with(['category', 'activeLoanItem.loan'])
            ->where('operational_status', '!=', Equipment::STATUS_INACTIVE);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('inventory_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('specifications', 'like', "%{$search}%")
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

        $equipmentList = $query
            ->orderByRaw("CASE WHEN operational_status = 'tersedia' THEN 0 WHEN operational_status = 'direservasi' THEN 1 WHEN operational_status = 'dipinjam' THEN 2 ELSE 3 END")
            ->orderBy('inventory_code')
            ->paginate(9)
            ->withQueryString();

        $categories = Category::withCount([
            'equipment as available_count' => fn (Builder $q) => $q->where('operational_status', Equipment::STATUS_AVAILABLE),
        ])->orderBy('name')->get();

        $availableTotal = Equipment::where('operational_status', Equipment::STATUS_AVAILABLE)->count();

        return view('catalog.index', [
            'equipmentList' => $equipmentList,
            'categories' => $categories,
            'availableTotal' => $availableTotal,
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'status' => $status,
                'condition' => $condition,
            ],
        ]);
    }

    public function show(Equipment $equipment): View
    {
        $equipment->load([
            'category',
            'activeLoanItem.loan.user',
            'loanItems' => fn ($q) => $q->with(['loan.user', 'returnRecord'])->latest()->limit(8),
        ]);

        // Unit sejenis pada kategori yang sama
        $siblingUnits = Equipment::where('category_id', $equipment->category_id)
            ->where('id', '!=', $equipment->id)
            ->where('operational_status', '!=', Equipment::STATUS_INACTIVE)
            ->orderBy('inventory_code')
            ->limit(6)
            ->get();

        return view('catalog.show', [
            'equipment' => $equipment,
            'siblingUnits' => $siblingUnits,
        ]);
    }
}

