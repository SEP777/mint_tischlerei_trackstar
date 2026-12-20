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
        Schema::create('text_template_user', function (Blueprint $table) {
            // Welcher Benutzer hat welchen Textbaustein zuletzt wann verwendet (eine Zeile pro Paar).
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('text_template_id')->constrained()->cascadeOnDelete();
            $table->timestamp('used_at');
            $table->primary(['user_id', 'text_template_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('text_template_user');
    }
};
