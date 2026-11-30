<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\GoodsReceiptController;
use App\Http\Controllers\Admin\InventoryItemController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\PurchaseRequestController;
use App\Http\Controllers\Admin\SupplierController;
        // Inventory (Phase 9).
        Route::middleware('permission:inventory.view')->group(function () {
            Route::get('/inventory-items', [InventoryItemController::class, 'index'])->name('inventory-items.index');
            Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
            Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
            Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
            Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
            Route::get('/goods-receipts', [GoodsReceiptController::class, 'index'])->name('goods-receipts.index');
        });
        Route::middleware('permission:inventory.manage')->group(function () {
            Route::get('/inventory-items/create', [InventoryItemController::class, 'create'])->name('inventory-items.create');
            Route::post('/inventory-items', [InventoryItemController::class, 'store'])->name('inventory-items.store');
            Route::get('/inventory-items/{item}/edit', [InventoryItemController::class, 'edit'])->name('inventory-items.edit');
            Route::put('/inventory-items/{item}', [InventoryItemController::class, 'update'])->name('inventory-items.update');
            Route::delete('/inventory-items/{item}', [InventoryItemController::class, 'destroy'])->name('inventory-items.destroy');
            Route::post('/inventory-items/adjust', [InventoryItemController::class, 'adjust'])->name('inventory-items.adjust');
            Route::post('/inventory-items/issue', [InventoryItemController::class, 'issue'])->name('inventory-items.issue');
            Route::post('/stock-issues/{issue}/return', [InventoryItemController::class, 'returnStock'])->name('stock-issues.return');
            Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
            Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
            Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->name('assets.edit');
            Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
            Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
            Route::post('/asset-categories', [AssetController::class, 'storeCategory'])->name('asset-categories.store');
            Route::delete('/asset-categories/{category}', [AssetController::class, 'destroyCategory'])->name('asset-categories.destroy');
            Route::post('/assets/{asset}/assignments', [AssetController::class, 'storeAssignment'])->name('assets.assignments.store');
            Route::post('/assets/{asset}/assignments/{assignment}/return', [AssetController::class, 'returnAssignment'])->name('assets.assignments.return');
            Route::post('/assets/{asset}/maintenance', [AssetController::class, 'storeMaintenance'])->name('assets.maintenance.store');
            Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
            Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
        });
        Route::middleware('permission:inventory.purchase')->group(function () {
            Route::post('/purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
            Route::post('/purchase-requests/{pr}/decide', [PurchaseRequestController::class, 'decide'])->name('purchase-requests.decide');
            Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
            Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
            Route::get('/purchase-orders/{order}/edit', [PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
            Route::put('/purchase-orders/{order}', [PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
            Route::delete('/purchase-orders/{order}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
            Route::post('/purchase-orders/{order}/send', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
            Route::post('/purchase-orders/{order}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        });
