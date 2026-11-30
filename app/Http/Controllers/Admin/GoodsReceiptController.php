<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function index(): View
    {
        $receipts = GoodsReceipt::with(['order.supplier', 'order.items', 'campus', 'receiver'])
            ->when(request('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('received_on')
            ->paginate(25)
            ->withQueryString();

        return view('admin.goods-receipts.index', compact('receipts'));
    }
}
