<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('rfq_id')->unique()->constrained('rfqs')->restrictOnDelete();
            $table->foreignId('rfq_quote_id')->unique()->constrained('rfq_quotes')->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('number', 64);
            $table->decimal('total', 14, 2);
            $table->string('status', 32)->default('ISSUED');
            $table->date('expected_delivery_date')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('email_status', 32)->default('PENDING');
            $table->text('email_error')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index(['organization_id', 'status']);
            $table->index(['vendor_id', 'status']);
            $table->unique(['organization_id', 'number']);
        });

        Schema::create('po_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('pr_item_id')->nullable()->constrained('pr_items')->nullOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();

            $table->index('purchase_order_id');
        });

        Schema::create('goods_receipt_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->restrictOnDelete();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('parent_grn_id')->nullable()->constrained('goods_receipt_notes')->nullOnDelete();
            $table->string('number', 64);
            $table->string('type', 32)->default('RECEIPT');
            $table->date('received_at');
            $table->text('notes')->nullable();
            $table->boolean('is_posted')->default(true);
            $table->timestamps();

            $table->index('organization_id');
            $table->index('purchase_order_id');
            $table->unique(['organization_id', 'number']);
        });

        Schema::create('grn_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grn_id')->constrained('goods_receipt_notes')->cascadeOnDelete();
            $table->foreignId('po_item_id')->constrained('po_items')->restrictOnDelete();
            $table->integer('qty_intact')->default(0);
            $table->integer('qty_damaged')->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index('grn_id');
            $table->index('po_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_items');
        Schema::dropIfExists('goods_receipt_notes');
        Schema::dropIfExists('po_items');
        Schema::dropIfExists('purchase_orders');
    }
};
