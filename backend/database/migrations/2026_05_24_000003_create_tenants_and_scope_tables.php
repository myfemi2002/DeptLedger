<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code')->unique();
            $table->string('status')->default('active');
            $table->string('contact_email')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'email']);
            $table->index(['tenant_id', 'role_id']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'name']);
        });

        Schema::table('money_received', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'transaction_id']);
            $table->index(['tenant_id', 'status', 'date_received']);
        });

        Schema::table('deductions', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'transaction_id']);
            $table->index(['tenant_id', 'status', 'date']);
        });

        Schema::table('approvals', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'status']);
        });

        Schema::table('ledger_entries', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'entry_date']);
        });

        Schema::table('receipts', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'uploaded_by']);
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['tenant_id', 'created_at']);
        });

        Schema::table('settings', function (Blueprint $table): void {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'key']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'created_at']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('receipts', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'uploaded_by']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('ledger_entries', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'entry_date']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'status']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('deductions', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'transaction_id']);
            $table->dropIndex(['tenant_id', 'status', 'date']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('money_received', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'transaction_id']);
            $table->dropIndex(['tenant_id', 'status', 'date_received']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'name']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['tenant_id', 'email']);
            $table->dropIndex(['tenant_id', 'role_id']);
            $table->dropForeign(['tenant_id']);
        });

        Schema::dropIfExists('tenants');
    }
};
