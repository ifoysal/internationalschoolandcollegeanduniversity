<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('institution_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 40);
            $table->foreignUlid('payment_gateway_id')->nullable()->constrained('payment_gateways')->nullOnDelete();
            $table->nullableUlidMorphs('payable'); // invoice etc.
            $table->string('idempotency_key', 80)->nullable();
            $table->bigInteger('amount_poisha');
            $table->string('currency', 3)->default('BDT');
            $table->string('status', 20)->default('initiated')->index(); // initiated/pending/paid/failed/cancelled/expired/refunded
            $table->string('gateway_payment_id')->nullable();
            $table->string('gateway_txn_id')->nullable();
            $table->json('payload')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignUlid('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['gateway', 'gateway_payment_id']);
            $table->unique(['idempotency_key']);
            $table->index(['institution_id', 'status']);
        });

        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 40);
            $table->string('event_id', 120)->nullable();
            $table->boolean('signature_ok')->default(false);
            $table->json('payload')->nullable();
            $table->boolean('processed')->default(false);
            $table->text('error')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'event_id']);
            $table->index(['payment_transaction_id', 'processed']);
        });

        Schema::table('sms_logs', function (Blueprint $table) {
            $table->string('purpose', 30)->nullable()->after('status')->index(); // otp/transactional/promotional
        });
    }

    public function down(): void
    {
        Schema::table('sms_logs', function (Blueprint $table) {
            $table->dropColumn('purpose');
        });
        Schema::dropIfExists('payment_callbacks');
        Schema::dropIfExists('payment_transactions');
    }
};
