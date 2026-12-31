<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->nullable()->unique();   // INV-2026-000001
            $table->foreignId('quote_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft');          // draft / sent / partially_paid / paid / cancelled
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('trip_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_email');
            $table->string('customer_phone', 40)->nullable();
            $table->string('customer_country', 80)->nullable();
            $table->unsignedTinyInteger('adults')->default(2);
            $table->unsignedTinyInteger('children')->default(0);
            $table->date('travel_start')->nullable();
            $table->date('travel_end')->nullable();
            $table->json('items')->nullable();                       // [{description, quantity, unit_price}]
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->date('issue_date')->nullable();
            $table->date('due_date')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('show_bank_details')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
