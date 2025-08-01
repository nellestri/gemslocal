<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->boolean('vacation_mode')->default(false);
            $table->text('vacation_message')->nullable();
            $table->date('vacation_start')->nullable();
            $table->date('vacation_end')->nullable();
            $table->boolean('auto_approve_orders')->default(false);
            $table->integer('processing_time_days')->default(1);
            $table->boolean('email_notifications')->default(true);
            $table->boolean('sms_notifications')->default(false);
            $table->json('notification_preferences')->nullable(); // Detailed notification settings
            $table->decimal('minimum_order_amount', 10, 2)->default(0);
            $table->boolean('allow_cod')->default(true);
            $table->boolean('allow_online_payment')->default(true);
            $table->text('terms_and_conditions')->nullable();
            $table->text('return_policy')->nullable();
            $table->timestamps();
            
            $table->unique('vendor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_settings');
    }
};
