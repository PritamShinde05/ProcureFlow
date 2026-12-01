<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rfqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('purchase_requisition_id')->unique()->constrained('purchase_requisitions')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('number', 64);
            $table->string('title');
            $table->text('specifications')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->timestamp('deadline_at');
            $table->unsignedTinyInteger('deadline_extended_count')->default(0);
            $table->string('status', 32)->default('DRAFT');
            $table->text('award_justification')->nullable();
            $table->timestamp('awarded_at')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index(['organization_id', 'status', 'deadline_at']);
            $table->index(['status', 'deadline_at']);
            $table->unique(['organization_id', 'number']);
        });

        Schema::create('rfq_vendor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->timestamp('invited_at')->useCurrent();
            $table->timestamps();

            $table->unique(['rfq_id', 'vendor_id']);
            $table->index('vendor_id');
        });

        Schema::create('rfq_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_id')->constrained('rfqs')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->decimal('total', 14, 2);
            $table->unsignedInteger('delivery_days');
            $table->unsignedInteger('validity_days')->default(30);
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('SUBMITTED');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['rfq_id', 'vendor_id']);
            $table->index(['rfq_id', 'status']);
            $table->index('vendor_id');
        });

        Schema::create('rfq_quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rfq_quote_id')->constrained('rfq_quotes')->cascadeOnDelete();
            $table->foreignId('pr_item_id')->constrained('pr_items')->restrictOnDelete();
            $table->decimal('unit_price', 14, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 14, 2);
            $table->timestamps();

            $table->unique(['rfq_quote_id', 'pr_item_id']);
            $table->index('rfq_quote_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfq_quote_items');
        Schema::dropIfExists('rfq_quotes');
        Schema::dropIfExists('rfq_vendor');
        Schema::dropIfExists('rfqs');
    }
};
