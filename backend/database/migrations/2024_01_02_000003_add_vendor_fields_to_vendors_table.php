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
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'logo')) {
                $table->string('logo')->nullable()->after('description');
            }
            if (!Schema::hasColumn('vendors', 'banner')) {
                $table->string('banner')->nullable()->after('logo');
            }
            if (!Schema::hasColumn('vendors', 'phone')) {
                $table->string('phone')->nullable()->after('banner');
            }
            if (!Schema::hasColumn('vendors', 'address')) {
                $table->text('address')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('vendors', 'city')) {
                $table->string('city')->nullable()->after('address');
            }
            if (!Schema::hasColumn('vendors', 'province')) {
                $table->string('province')->nullable()->after('city');
            }
            if (!Schema::hasColumn('vendors', 'postal_code')) {
                $table->string('postal_code')->nullable()->after('province');
            }
            if (!Schema::hasColumn('vendors', 'website')) {
                $table->string('website')->nullable()->after('postal_code');
            }
            if (!Schema::hasColumn('vendors', 'social_media')) {
                $table->json('social_media')->nullable()->after('website');
            }
            if (!Schema::hasColumn('vendors', 'business_hours')) {
                $table->json('business_hours')->nullable()->after('social_media');
            }
            if (!Schema::hasColumn('vendors', 'rating')) {
                $table->decimal('rating', 3, 2)->default(0)->after('business_hours');
            }
            if (!Schema::hasColumn('vendors', 'total_reviews')) {
                $table->integer('total_reviews')->default(0)->after('rating');
            }
            if (!Schema::hasColumn('vendors', 'total_sales')) {
                $table->integer('total_sales')->default(0)->after('total_reviews');
            }
            if (!Schema::hasColumn('vendors', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('total_sales');
            }
            if (!Schema::hasColumn('vendors', 'subscription_type')) {
                $table->enum('subscription_type', ['free', 'basic', 'premium'])->default('free')->after('is_featured');
            }
            if (!Schema::hasColumn('vendors', 'subscription_expires_at')) {
                $table->timestamp('subscription_expires_at')->nullable()->after('subscription_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $columns = [
                'logo', 'banner', 'phone', 'address', 'city', 'province',
                'postal_code', 'website', 'social_media', 'business_hours',
                'rating', 'total_reviews', 'total_sales', 'is_featured',
                'subscription_type', 'subscription_expires_at'
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('vendors', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
