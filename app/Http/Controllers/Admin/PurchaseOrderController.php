<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\GoodsReceipt;
use App\Models\Institution;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Services\StockService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        $orders = PurchaseOrder::with(['supplier', 'campus', 'items', 'receipts'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('order_date')
            ->paginate(25)
            ->withQueryString();

        return view('admin.purchase-orders.index', [
            'orders' => $orders,
            'approvedRequests' => PurchaseRequest::where('status', 'approved')->latest()->get(),
            'suppliers' => Supplier::where('status', 'active')->orderBy('name')->get(),
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(['id', 'name_en']),
        ]);
    }

    public function create(): View
    {
        $data = $this->formData(null);
        $data['selectedRequestId'] = request('pr');

        return view('admin.purchase-orders.form', $data);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $order = DB::transaction(function () use ($data, $request) {
            $order = PurchaseOrder::create([
                'institution_id' => Institution::currentId(),
                'campus_id' => $data['campus_id'] ?? null,
                'purchase_request_id' => $data['purchase_request_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'po_no' => $this->nextPoNo(),
                'order_date' => $data['order_date'],
                'expected_on' => $data['expected_on'] ?? null,
                'total_poisha' => 0,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $total = 0;
            foreach ($data['items'] as $line) {
                $qty = (float) $line['qty'];
                $unit = Money::toPoisha($line['unit_price']);
                $lineTotal = (int) round($qty * $unit);
                $total += $lineTotal;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'inventory_item_id' => $line['inventory_item_id'] ?? null,
                    'description' => $line['description'],
                    'qty' => $qty,
                    'unit_poisha' => $unit,
                    'total_poisha' => $lineTotal,
                ]);
            }
            $order->update(['total_poisha' => $total]);

            if ($order->purchase_request_id) {
                PurchaseRequest::whereKey($order->purchase_request_id)->update(['status' => 'converted']);
            }

            return $order;
        });

        Audit::record('purchase_order.create', $order, null, $order->only(['po_no', 'supplier_id', 'total_poisha']), $order->campus_id);

        return redirect()->route('admin.purchase-orders.edit', $order)->with('status', 'Purchase order created.');
    }

    public function edit(PurchaseOrder $order): View
    {
        $order->load(['items.inventoryItem', 'supplier', 'receipts']);

        return view('admin.purchase-orders.form', $this->formData($order));
    }

    public function update(Request $request, PurchaseOrder $order): RedirectResponse
    {
        abort_unless($order->status === 'draft', 422, 'Only draft orders can be edited.');

        $data = $this->validated($request);

        DB::transaction(function () use ($data, $order) {
            $order->items()->delete();
            $total = 0;
            foreach ($data['items'] as $line) {
                $qty = (float) $line['qty'];
                $unit = Money::toPoisha($line['unit_price']);
                $lineTotal = (int) round($qty * $unit);
                $total += $lineTotal;

                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'inventory_item_id' => $line['inventory_item_id'] ?? null,
                    'description' => $line['description'],
                    'qty' => $qty,
                    'unit_poisha' => $unit,
                    'total_poisha' => $lineTotal,
                ]);
            }
            $order->update([
                'campus_id' => $data['campus_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'order_date' => $data['order_date'],
                'expected_on' => $data['expected_on'] ?? null,
                'total_poisha' => $total,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        Audit::record('purchase_order.update', $order, null, $order->only(['po_no', 'total_poisha']), $order->campus_id);

        return redirect()->route('admin.purchase-orders.edit', $order)->with('status', 'Purchase order updated.');
    }

    public function send(PurchaseOrder $order): RedirectResponse
    {
        abort_unless($order->status === 'draft', 422, 'Only draft orders can be sent.');

        $order->update(['status' => 'sent']);

        Audit::record('purchase_order.send', $order, null, ['status' => 'sent'], $order->campus_id);

        return back()->with('status', 'Order marked as sent.');
    }

    public function destroy(PurchaseOrder $order): RedirectResponse
    {
        abort_unless($order->status === 'draft', 422, 'Only draft orders can be deleted.');

        $order->delete();

        Audit::record('purchase_order.delete', $order, $order->only(['po_no']), null, $order->campus_id);

        return redirect()->route('admin.purchase-orders.index')->with('status', 'Order deleted.');
    }

    public function receive(Request $request, PurchaseOrder $order): RedirectResponse
    {
        abort_unless(in_array($order->status, ['sent', 'partial']), 422, 'Order is not awaiting receipt.');

        $order->load('items');
        $data = $request->validate([
            'received_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Determine received qty per item (default = remaining)
        $lines = [];
        $allComplete = true;
        foreach ($order->items as $item) {
            $remaining = (float) $item->qty - (float) $item->received_qty;
            $recv = isset($data['qty'][$item->id]) && $data['qty'][$item->id] !== ''
                ? (float) $data['qty'][$item->id] : $remaining;
            $recv = min($recv, $remaining);
            if ($recv <= 0) {
                $allComplete = false;
                continue;
            }
            $lines[] = [
                'po_item_id' => $item->id,
                'inventory_item_id' => $item->inventory_item_id,
                'description' => $item->description,
                'qty' => $recv,
                'unit_poisha' => $item->unit_poisha,
            ];
            if ($recv < $remaining) {
                $allComplete = false;
            }
        }

        abort_if(empty($lines), 422, 'Nothing to receive — all quantities already received.');

        DB::transaction(function () use ($lines, $data, $order, $request) {
            $receipt = GoodsReceipt::create([
                'institution_id' => Institution::currentId(),
                'purchase_order_id' => $order->id,
                'campus_id' => $order->campus_id,
                'received_on' => $data['received_on'],
                'lines' => $lines,
                'status' => 'posted',
                'notes' => $data['notes'] ?? null,
                'received_by' => $request->user()->id,
            ]);

            foreach ($lines as $line) {
                $poItem = PurchaseOrderItem::findOrFail($line['po_item_id']);
                $poItem->increment('received_qty', $line['qty']);

                if ($line['inventory_item_id']) {
                    $invItem = InventoryItem::find($line['inventory_item_id']);
                    if ($invItem) {
                        StockService::move(
                            $invItem, (float) $line['qty'], 'in',
                            $order->campus_id, null, 'goods_receipt', $receipt->id,
                            'GRN against '.$order->po_no, $request->user()->id
                        );
                    }
                }
            }

            $fullyReceived = $order->items()->get()->every(
                fn ($i) => (float) $i->received_qty >= (float) $i->qty
            );
            $order->update(['status' => $fullyReceived ? 'received' : 'partial']);
        });

        Audit::record('purchase_order.receive', $order, null, ['status' => $order->fresh()->status], $order->campus_id);

        return back()->with('status', 'Goods received — stock updated.');
    }

    private function formData(?PurchaseOrder $order): array
    {
        return [
            'order' => $order,
            'suppliers' => Supplier::where('status', 'active')->orderBy('name')->get(),
            'campuses' => Campus::where('status', 'active')->orderBy('name_en')->get(['id', 'name_en']),
            'items' => InventoryItem::where('status', 'active')->orderBy('item_no')->get(['id', 'item_no', 'name_en', 'unit']),
            'approvedRequests' => PurchaseRequest::where('status', 'approved')->latest()->get(),
            'selectedRequestId' => null,
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'campus_id' => ['nullable', 'exists:campuses,id'],
            'purchase_request_id' => ['nullable', 'exists:purchase_requests,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_on' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.inventory_item_id' => ['nullable', 'exists:inventory_items,id'],
            'items.*.description' => ['required', 'string', 'max:191'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);
    }

    private function nextPoNo(): string
    {
        $prefix = 'PO-'.now()->format('Y').'-';
        $last = PurchaseOrder::where('po_no', 'like', $prefix.'%')
            ->orderByDesc('po_no')->lockForUpdate()->value('po_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
