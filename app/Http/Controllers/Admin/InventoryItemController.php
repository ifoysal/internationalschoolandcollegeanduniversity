<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Institution;
use App\Models\InventoryItem;
use App\Models\StockAdjustment;
use App\Models\StockIssue;
use App\Models\StockReturn;
use App\Services\StockService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function index(): View
    {
        $items = InventoryItem::with('stocks.campus')
            ->withCount('stocks')
            ->when(request('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('item_no', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")
                ->orWhere('name_bn', 'like', "%{$term}%")))
            ->when(request('category'), fn ($q, $cat) => $q->where('category', $cat))
            ->orderBy('item_no')
            ->paginate(25)
            ->withQueryString();

        $lowStock = InventoryItem::with('stocks')
            ->whereNotNull('min_stock')->where('status', 'active')->get()
            ->filter(fn ($i) => StockService::totalOnHand($i) < (float) $i->min_stock);

        return view('admin.inventory-items.index', [
            'items' => $items,
            'categories' => InventoryItem::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'lowStock' => $lowStock,
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(['id', 'name_en']),
            'openIssues' => StockIssue::with('item')->whereIn('status', ['issued', 'partially_returned'])->latest('issued_on')->limit(50)->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory-items.form', ['item' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $cost = $data['unit_cost'] ?? null;
        unset($data['unit_cost']);
        $item = InventoryItem::create($data + [
            'institution_id' => Institution::currentId(),
            'unit_cost_poisha' => $cost !== null && $cost !== '' ? Money::toPoisha($cost) : null,
        ]);

        Audit::record('inventory_item.create', $item, null, $item->only(['item_no', 'name_en', 'status']), null);

        return redirect()->route('admin.inventory-items.index')->with('status', 'Item created.');
    }

    public function edit(InventoryItem $item): View
    {
        return view('admin.inventory-items.form', ['item' => $item]);
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        $old = $item->only(['item_no', 'name_en', 'name_bn', 'category', 'unit', 'min_stock', 'status']);
        $data = $this->validated($request);
        $cost = $data['unit_cost'] ?? null;
        unset($data['unit_cost']);
        $item->update($data + [
            'unit_cost_poisha' => $cost !== null && $cost !== '' ? Money::toPoisha($cost) : null,
        ]);

        Audit::record('inventory_item.update', $item, $old, $item->only(array_keys($old)), null);

        return redirect()->route('admin.inventory-items.index')->with('status', 'Item updated.');
    }

    public function destroy(InventoryItem $item): RedirectResponse
    {
        abort_if(StockService::totalOnHand($item) > 0, 422, 'Cannot delete an item with stock on hand. Adjust stock to zero first.');

        $item->delete();

        Audit::record('inventory_item.delete', $item, $item->only(['item_no']), null, null);

        return redirect()->route('admin.inventory-items.index')->with('status', 'Item deleted.');
    }

    public function adjust(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'qty_change' => ['required', 'numeric', 'not_in:0'],
            'reason' => ['required', 'string', 'max:191'],
            'adjusted_on' => ['nullable', 'date'],
        ]);

        $item = InventoryItem::findOrFail($data['inventory_item_id']);

        DB::transaction(function () use ($data, $item, $request) {
            StockAdjustment::create([
                'inventory_item_id' => $item->id,
                'campus_id' => $data['campus_id'] ?? null,
                'qty_change' => $data['qty_change'],
                'reason' => $data['reason'],
                'adjusted_on' => $data['adjusted_on'] ?? now()->toDateString(),
                'recorded_by' => $request->user()->id,
            ]);

            StockService::move(
                $item, (float) $data['qty_change'], 'adjustment',
                $data['campus_id'] ?? null, null, 'stock_adjustment', null,
                $data['reason'], $request->user()->id
            );
        });

        Audit::record('stock.adjust', $item, null, ['qty_change' => $data['qty_change'], 'reason' => $data['reason']], $data['campus_id'] ?? null);

        return back()->with('status', 'Stock adjusted.');
    }

    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'exists:inventory_items,id'],
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'issued_to' => ['required', 'string', 'max:191'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'purpose' => ['nullable', 'string', 'max:191'],
            'issued_on' => ['nullable', 'date'],
        ]);

        $item = InventoryItem::findOrFail($data['inventory_item_id']);

        if (StockService::totalOnHand($item) < (float) $data['qty']) {
            return back()->withErrors(['qty' => 'Insufficient stock on hand.'])->withInput();
        }

        $issue = DB::transaction(function () use ($data, $item, $request) {
            $issue = StockIssue::create([
                'institution_id' => Institution::currentId(),
                'inventory_item_id' => $item->id,
                'campus_id' => $data['campus_id'] ?? null,
                'issued_to' => $data['issued_to'],
                'qty' => $data['qty'],
                'purpose' => $data['purpose'] ?? null,
                'issued_on' => $data['issued_on'] ?? now()->toDateString(),
                'status' => 'issued',
            ]);

            StockService::move(
                $item, -(float) $data['qty'], 'out',
                $data['campus_id'] ?? null, null, 'stock_issue', $issue->id,
                $data['purpose'] ?? 'Stock issue', $request->user()->id
            );

            return $issue;
        });

        Audit::record('stock.issue', $issue, null, $issue->only(['inventory_item_id', 'qty', 'issued_to']), $data['campus_id'] ?? null);

        return back()->with('status', 'Stock issued.');
    }

    public function returnStock(Request $request, StockIssue $issue): RedirectResponse
    {
        abort_unless(in_array($issue->status, ['issued', 'partially_returned']), 422, 'This issue cannot accept returns.');

        $data = $request->validate([
            'qty' => ['required', 'numeric', 'gt:0'],
            'returned_on' => ['nullable', 'date'],
            'condition_note' => ['nullable', 'string', 'max:500'],
        ]);

        $outstanding = (float) $issue->qty - (float) $issue->returned_qty;
        if ((float) $data['qty'] > $outstanding) {
            return back()->withErrors(['qty' => 'Return quantity exceeds outstanding amount.'])->withInput();
        }

        DB::transaction(function () use ($data, $issue, $request) {
            StockReturn::create([
                'stock_issue_id' => $issue->id,
                'qty' => $data['qty'],
                'returned_on' => $data['returned_on'] ?? now()->toDateString(),
                'condition_note' => $data['condition_note'] ?? null,
                'received_by' => $request->user()->id,
            ]);

            $issue->returned_qty = round((float) $issue->returned_qty + (float) $data['qty'], 2);
            $issue->status = $issue->returned_qty >= (float) $issue->qty ? 'returned' : 'partially_returned';
            $issue->save();

            StockService::move(
                $issue->item, (float) $data['qty'], 'in',
                $issue->campus_id, null, 'stock_return', $issue->id,
                'Return against issue', $request->user()->id
            );
        });

        Audit::record('stock.return', $issue, null, ['qty' => $data['qty']], $issue->campus_id);

        return back()->with('status', 'Stock returned.');
    }

    private function validated(Request $request): array
    {
        $item = $request->route('item');

        return $request->validate([
            'item_no' => [
                'required', 'string', 'max:40',
                Rule::unique('inventory_items', 'item_no')
                    ->where('institution_id', $request->user()->institution_id)
                    ->ignore($item?->id),
            ],
            'name_en' => ['required', 'string', 'max:191'],
            'name_bn' => ['nullable', 'string', 'max:191'],
            'category' => ['nullable', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
