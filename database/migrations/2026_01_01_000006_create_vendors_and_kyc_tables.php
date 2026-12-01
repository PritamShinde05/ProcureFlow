<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('contact_name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('tax_id', 64)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->json('notification_preferences')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('organization_vendor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('kyc_status', 32)->default('PENDING');
            $table->text('rejection_reason')->nullable();
            $table->text('rating_notes')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('organization_id');
            $table->index('vendor_id');
            $table->index(['organization_id', 'kyc_status']);
            $table->unique(['organization_id', 'vendor_id']);
        });

        Schema::create('kyc_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_vendor_id')->constrained('organization_vendor')->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('original_filename');
            $table->string('file_path');
            $table->string('status', 32)->default('PENDING');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('organization_vendor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_documents');
        Schema::dropIfExists('organization_vendor');
        Schema::dropIfExists('vendors');
    }
};
