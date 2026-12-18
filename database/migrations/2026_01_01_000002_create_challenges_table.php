<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 100);
            $table->string('difficulty', 20)->default('beginner');
            $table->text('description');
            $table->text('learning_objectives')->nullable();
            $table->text('instructions');
            $table->text('educational_explanation')->nullable();
            $table->text('defensive_explanation')->nullable();
            $table->text('remediation_guidance')->nullable();
            $table->unsignedInteger('points')->default(10);
            $table->string('flag_hash', 64);
            $table->boolean('is_active')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'difficulty']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenges');
    }
};
