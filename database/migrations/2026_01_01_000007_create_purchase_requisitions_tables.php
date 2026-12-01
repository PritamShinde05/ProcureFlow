<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('number', 64);
            $table->string('title');
            $table->text('justification');
            $table->string('status', 32)->default('DRAFT');
            $table->decimal('total', 14, 2)->default(0.00);
            $table->unsignedSmallInteger('fiscal_year');
            $table->unsignedTinyInteger('fiscal_quarter');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'department_id', 'status']);
            $table->index(['organization_id', 'fiscal_year', 'fiscal_quarter'], 'pr_org_quarter_idx');
            $table->unique(['organization_id', 'number']);
        });

        Schema::create('pr_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_requisition_id')->constrained('purchase_requisitions')->cascadeOnDelete();
            $table->string('description');
            $table->text('specifications')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('est_unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();

            $table->index('purchase_requisition_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pr_items');
        Schema::dropIfExists('purchase_requisitions');
    }
};
