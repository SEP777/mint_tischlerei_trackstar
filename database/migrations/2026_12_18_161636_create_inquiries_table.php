<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            // Kunde
            $table->string('customer_name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            // Anfrage
            $table->string('channel'); // telefon, email, website, whatsapp, persoenlich
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('status')->default('neu');
            // Wer kümmert sich, und was passiert als Nächstes?
            $table->foreignId('employee_id')->nullable()->constrained(); // null = niemand zuständig
            $table->string('next_step');
            $table->date('due_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
