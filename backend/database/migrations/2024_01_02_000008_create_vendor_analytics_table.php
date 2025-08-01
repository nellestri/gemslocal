<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->integer('views')->default(0);
            $table->integer('product_views')->default(0);
            $table->integer('orders_count')->default(0);
            $table->decimal('revenue', 12, 2)->default(0);
            $table->integer('new_customers')->default(0);
            $table->integer('messages_received')->default(0);
            $table->integer('products_added')->default(0);
            $table->json('hourly_data')->nullable(); // Store hourly breakdown
            $table->json('traffic_sources')->nullable(); // Store traffic source data
            $table->timestamps();
            
            $table->unique(['vendor_id', 'date']);
            $table->index(['vendor_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_analytics');
    }
};
