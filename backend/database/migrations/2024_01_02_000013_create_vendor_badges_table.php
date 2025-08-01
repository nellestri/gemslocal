<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_badges', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('icon')->nullable(); // Icon class or image path
            $table->string('color')->default('#3B82F6'); // Badge color
            $table->json('criteria'); // Conditions to earn this badge
            $table->boolean('is_active')->default(true);
            $table->boolean('is_automatic')->default(true); // Auto-assign or manual
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_badges');
    }
};
