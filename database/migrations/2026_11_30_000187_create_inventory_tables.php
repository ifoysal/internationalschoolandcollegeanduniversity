<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Fixed assets ----
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->foreignUlid('parent_id')->nullable()->constrained('asset_categories')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('asset_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('asset_no', 40);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('serial_no')->nullable();
            $table->date('purchase_date')->nullable();
            $table->unsignedBigInteger('purchase_price_poisha')->nullable();
            $table->date('warranty_expiry_on')->nullable();
            $table->string('condition', 20)->default('good'); // new, good, fair, poor
            $table->string('status', 20)->default('active')->index(); // active, in_use, maintenance, retired, disposed
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'asset_no'], 'assets_inst_no_unique');
        });

        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignUlid('assignee_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->date('assigned_on');
            $table->date('expected_return_on')->nullable();
            $table->date('returned_on')->nullable();
            $table->string('status', 20)->default('active')->index(); // active, returned, lost
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_maintenance', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('type', 20)->default('repair'); // inspection, repair, servicing
            $table->string('description');
            $table->unsignedBigInteger('cost_poisha')->nullable();
            $table->string('vendor')->nullable();
            $table->date('maintained_on');
            $table->date('next_due_on')->nullable();
            $table->string('status', 20)->default('completed'); // open, completed
            $table->foreignUlid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ---- Stock items (created before procurement so PO items can reference them) ----
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('item_no', 40);
            $table->string('name_en');
            $table->string('name_bn')->nullable();
            $table->string('category')->nullable();
            $table->string('unit', 30)->default('pcs');
            $table->decimal('min_stock', 10, 2)->nullable();
            $table->unsignedBigInteger('unit_cost_poisha')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'item_no'], 'invitems_inst_no_unique');
        });

        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->decimal('qty_on_hand', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['inventory_item_id', 'campus_id', 'location'], 'invstocks_item_loc_unique');
        });

        // ---- Procurement ----
        Schema::create('suppliers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('tin', 30)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pr_no', 40);
            $table->text('purpose')->nullable();
            $table->json('items')->nullable(); // [{description, qty, unit}] requested lines
            $table->string('status', 20)->default('submitted')->index(); // submitted, approved, rejected, converted
            $table->foreignUlid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'pr_no'], 'preqs_inst_no_unique');
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('purchase_request_id')->nullable()->constrained('purchase_requests')->nullOnDelete();
            $table->foreignUlid('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('po_no', 40);
            $table->date('order_date');
            $table->date('expected_on')->nullable();
            $table->unsignedBigInteger('total_poisha')->default(0);
            $table->string('status', 20)->default('draft')->index(); // draft, sent, partial, received, cancelled
            $table->text('notes')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['institution_id', 'po_no'], 'pos_inst_no_unique');
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignUlid('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
            $table->string('description');
            $table->decimal('qty', 10, 2);
            $table->decimal('received_qty', 10, 2)->default(0);
            $table->unsignedBigInteger('unit_poisha')->default(0);
            $table->unsignedBigInteger('total_poisha')->default(0);
            $table->timestamps();

            $table->index(['purchase_order_id'], 'po_items_po_idx');
        });

        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->date('received_on');
            $table->json('lines')->nullable(); // [{item_id|description, qty, unit_poisha}]
            $table->string('status', 20)->default('posted'); // posted, cancelled
            $table->text('notes')->nullable();
            $table->foreignUlid('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // ---- Stock ledger & transactions ----
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // in, out, adjustment
            $table->decimal('qty', 12, 2); // signed: +in, -out
            $table->string('ref_type')->nullable(); // goods_receipt, stock_issue, stock_return, stock_adjustment, purchase_order
            $table->string('ref_id', 26)->nullable();
            $table->string('note')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['inventory_item_id', 'created_at'], 'stockmv_item_date_idx');
        });

        Schema::create('stock_issues', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('issued_to');
            $table->decimal('qty', 12, 2);
            $table->decimal('returned_qty', 12, 2)->default(0);
            $table->string('purpose')->nullable();
            $table->date('issued_on');
            $table->string('status', 20)->default('issued')->index(); // issued, partially_returned, returned, cancelled
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_returns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('stock_issue_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 12, 2);
            $table->date('returned_on');
            $table->text('condition_note')->nullable();
            $table->foreignUlid('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('qty_change', 12, 2); // signed
            $table->string('reason');
            $table->date('adjusted_on');
            $table->foreignUlid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_returns');
        Schema::dropIfExists('stock_issues');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('asset_maintenance');
        Schema::dropIfExists('asset_assignments');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_categories');
    }
};
