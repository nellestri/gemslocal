<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add vendor-specific fields to products table
        Schema::table('products', function (Blueprint $table) {
            // Add vendor_id if it doesn't exist
            if (!Schema::hasColumn('products', 'vendor_id')) {
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->onDelete('cascade')->after('id');
            }
            // Only add columns that don't exist
            if (!Schema::hasColumn('products', 'tags')) {
                $table->json('tags')->nullable()->after('status');
            }
            if (!Schema::hasColumn('products', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('tags');
            }
            if (!Schema::hasColumn('products', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('is_featured');
            }
            if (!Schema::hasColumn('products', 'views')) {
                $table->integer('views')->default(0)->after('is_pinned');
            }
            if (!Schema::hasColumn('products', 'favorites_count')) {
                $table->integer('favorites_count')->default(0)->after('views');
            }
            if (!Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->unique()->nullable()->after('name');
            }
            if (!Schema::hasColumn('products', 'stock_quantity')) {
                $table->integer('stock_quantity')->default(0)->after('sku');
            }
            if (!Schema::hasColumn('products', 'low_stock_threshold')) {
                $table->integer('low_stock_threshold')->default(5)->after('stock_quantity');
            }
            if (!Schema::hasColumn('products', 'weight')) {
                $table->decimal('weight', 8, 2)->nullable()->after('low_stock_threshold');
            }
            if (!Schema::hasColumn('products', 'dimensions')) {
                $table->json('dimensions')->nullable()->after('weight'); // length, width, height
            }
            if (!Schema::hasColumn('products', 'track_inventory')) {
                $table->boolean('track_inventory')->default(true)->after('dimensions');
            }
            if (!Schema::hasColumn('products', 'compare_price')) {
                $table->decimal('compare_price', 10, 2)->nullable()->after('price');
            }
            if (!Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 10, 2)->nullable()->after('compare_price');
            }
            if (!Schema::hasColumn('products', 'requires_shipping')) {
                $table->boolean('requires_shipping')->default(true)->after('cost_price');
            }
            if (!Schema::hasColumn('products', 'shipping_weight')) {
                $table->decimal('shipping_weight', 8, 2)->nullable()->after('requires_shipping');
            }
            if (!Schema::hasColumn('products', 'meta_title')) {
                $table->string('meta_title')->nullable()->after('shipping_weight');
            }
            if (!Schema::hasColumn('products', 'meta_description')) {
                $table->text('meta_description')->nullable()->after('meta_title');
            }
            if (!Schema::hasColumn('products', 'views_count')) {
                $table->integer('views_count')->default(0)->after('meta_description');
            }
            if (!Schema::hasColumn('products', 'featured_until')) {
                $table->timestamp('featured_until')->nullable()->after('views_count');
            }
            if (!Schema::hasColumn('products', 'discount_price')) {
                $table->decimal('discount_price', 10, 2)->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('products', 'discount_start')) {
                $table->date('discount_start')->nullable()->after('discount_price');
            }
            if (!Schema::hasColumn('products', 'discount_end')) {
                $table->date('discount_end')->nullable()->after('discount_start');
            }
        });

        // Add indexes to products table (separate schema call to avoid conflicts)
        Schema::table('products', function (Blueprint $table) {
            // Add indexes - Laravel will handle duplicates gracefully
            try {
                if (!$this->indexExists('products', 'products_vendor_id_is_featured_index')) {
                    $table->index(['vendor_id', 'is_featured'], 'products_vendor_id_is_featured_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }

            try {
                if (!$this->indexExists('products', 'products_vendor_id_is_pinned_index')) {
                    $table->index(['vendor_id', 'is_pinned'], 'products_vendor_id_is_pinned_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }

            try {
                if (!$this->indexExists('products', 'products_vendor_id_status_index')) {
                    $table->index(['vendor_id', 'status'], 'products_vendor_id_status_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }

            try {
                if (!$this->indexExists('products', 'products_stock_quantity_index')) {
                    $table->index('stock_quantity', 'products_stock_quantity_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
        });

        // Add vendor-specific fields to orders table
        Schema::table('orders', function (Blueprint $table) {
            // Add vendor_id if it doesn't exist
            if (!Schema::hasColumn('orders', 'vendor_id')) {
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->onDelete('cascade')->after('id');
            }
            if (!Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number')->nullable()->after('order_number');
            }
            if (!Schema::hasColumn('orders', 'customer_notes')) {
                $table->text('customer_notes')->nullable()->after('tracking_number');
            }
            if (!Schema::hasColumn('orders', 'vendor_notes')) {
                $table->text('vendor_notes')->nullable()->after('customer_notes');
            }
            if (!Schema::hasColumn('orders', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('vendor_notes');
            }
            if (!Schema::hasColumn('orders', 'delivery_method')) {
                $table->enum('delivery_method', ['pickup', 'delivery'])->default('pickup')->after('admin_notes');
            }
            if (!Schema::hasColumn('orders', 'delivery_fee')) {
                $table->decimal('delivery_fee', 8, 2)->default(0)->after('delivery_method');
            }
            if (!Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('tracking_number');
            }
            if (!Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            }
            if (!Schema::hasColumn('orders', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('delivered_at');
            }
            if (!Schema::hasColumn('orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
            }
            if (!Schema::hasColumn('orders', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            }
            if (!Schema::hasColumn('orders', 'status_history')) {
                $table->json('status_history')->nullable()->after('delivered_at');
            }
            if (!Schema::hasColumn('orders', 'shipping_cost')) {
                $table->decimal('shipping_cost', 8, 2)->default(0)->after('status_history');
            }
            if (!Schema::hasColumn('orders', 'tax_amount')) {
                $table->decimal('tax_amount', 8, 2)->default(0)->after('shipping_cost');
            }
            if (!Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 8, 2)->default(0)->after('tax_amount');
            }
            if (!Schema::hasColumn('orders', 'coupon_code')) {
                $table->string('coupon_code')->nullable()->after('discount_amount');
            }
        });

        // Add indexes to orders table
        Schema::table('orders', function (Blueprint $table) {
            try {
                if (!$this->indexExists('orders', 'orders_vendor_id_status_index')) {
                    $table->index(['vendor_id', 'status'], 'orders_vendor_id_status_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }

            try {
                if (!$this->indexExists('orders', 'orders_tracking_number_index')) {
                    $table->index('tracking_number', 'orders_tracking_number_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
        });

        // Add vendor-specific fields to users table
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['customer', 'vendor', 'admin'])->default('customer')->after('email');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('role');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('last_login_at');
            }
            if (!Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('users', 'gender')) {
                $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('gender');
            }
            if (!Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable()->after('address');
            }
            if (!Schema::hasColumn('users', 'vendor_approved_at')) {
                $table->timestamp('vendor_approved_at')->nullable()->after('email_verified_at');
            }
            if (!Schema::hasColumn('users', 'vendor_approved_by')) {
                $table->foreignId('vendor_approved_by')->nullable()->constrained('users')->onDelete('set null')->after('vendor_approved_at');
            }
            if (!Schema::hasColumn('users', 'vendor_rejection_reason')) {
                $table->text('vendor_rejection_reason')->nullable()->after('vendor_approved_by');
            }
            if (!Schema::hasColumn('users', 'last_active_at')) {
                $table->timestamp('last_active_at')->nullable()->after('email_verified_at');
            }
            if (!Schema::hasColumn('users', 'timezone')) {
                $table->string('timezone')->default('Asia/Manila')->after('last_active_at');
            }
            if (!Schema::hasColumn('users', 'preferences')) {
                $table->json('preferences')->nullable()->after('timezone');
            }
            if (!Schema::hasColumn('users', 'is_vendor_active')) {
                $table->boolean('is_vendor_active')->default(true)->after('preferences');
            }
        });

        // Add file attachments to messages table
        Schema::table('messages', function (Blueprint $table) {
            if (!Schema::hasColumn('messages', 'message_type')) {
                $table->enum('message_type', ['text', 'image', 'file', 'payment_proof'])->default('text')->after('message');
            }
            if (!Schema::hasColumn('messages', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('message_type');
            }
            if (!Schema::hasColumn('messages', 'attachment_name')) {
                $table->string('attachment_name')->nullable()->after('attachment_path');
            }
            if (!Schema::hasColumn('messages', 'attachment_size')) {
                $table->integer('attachment_size')->nullable()->after('attachment_name');
            }
            if (!Schema::hasColumn('messages', 'is_system_message')) {
                $table->boolean('is_system_message')->default(false)->after('attachment_size');
            }
            if (!Schema::hasColumn('messages', 'metadata')) {
                $table->json('metadata')->nullable()->after('is_system_message'); // Additional message data
            }
        });

        // Add indexes to messages table
        Schema::table('messages', function (Blueprint $table) {
            try {
                if (!$this->indexExists('messages', 'messages_message_type_index')) {
                    $table->index('message_type', 'messages_message_type_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
        });

        // Add vendor-specific fields to vendors table
        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'logo')) {
                $table->string('logo')->nullable()->after('description');
            }
            if (!Schema::hasColumn('vendors', 'banner')) {
                $table->string('banner')->nullable()->after('logo');
            }
            if (!Schema::hasColumn('vendors', 'operating_hours')) {
                $table->json('operating_hours')->nullable()->after('banner');
            }
            if (!Schema::hasColumn('vendors', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('banner');
            }
            if (!Schema::hasColumn('vendors', 'rating')) {
                $table->decimal('rating', 3, 2)->default(0)->after('is_featured');
            }
            if (!Schema::hasColumn('vendors', 'total_reviews')) {
                $table->integer('total_reviews')->default(0)->after('rating');
            }
            if (!Schema::hasColumn('vendors', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('total_reviews');
            }
            if (!Schema::hasColumn('vendors', 'total_sales')) {
                $table->decimal('total_sales', 12, 2)->default(0)->after('is_verified');
            }
            if (!Schema::hasColumn('vendors', 'total_revenue')) {
                $table->decimal('total_revenue', 12, 2)->default(0)->after('total_sales');
            }
            if (!Schema::hasColumn('vendors', 'last_active_at')) {
                $table->timestamp('last_active_at')->nullable()->after('total_revenue');
            }
            if (!Schema::hasColumn('vendors', 'social_links')) {
                $table->json('social_links')->nullable()->after('last_active_at');
            }
            if (!Schema::hasColumn('vendors', 'business_license')) {
                $table->string('business_license')->nullable()->after('social_links');
            }
            if (!Schema::hasColumn('vendors', 'license_expiry')) {
                $table->date('license_expiry')->nullable()->after('business_license');
            }
        });

        // Add indexes to vendors table
        Schema::table('vendors', function (Blueprint $table) {
            try {
                if (!$this->indexExists('vendors', 'vendors_rating_index')) {
                    $table->index('rating', 'vendors_rating_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }

            try {
                if (!$this->indexExists('vendors', 'vendors_is_verified_index')) {
                    $table->index('is_verified', 'vendors_is_verified_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }

            try {
                if (!$this->indexExists('vendors', 'vendors_total_sales_index')) {
                    $table->index('total_sales', 'vendors_total_sales_index');
                }
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
        });
    }

    /**
     * Check if an index exists on a table
     */
    private function indexExists(string $table, string $indexName): bool
    {
        $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);
        return !empty($indexes);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']); // Add this line
            $table->dropColumn([
                'vendor_id', // Add this to the array
                'tags', 'is_featured', 'is_pinned', 'views', 'favorites_count',
                'sku', 'stock_quantity', 'low_stock_threshold', 'weight', 'dimensions',
                'meta_title', 'meta_description', 'discount_price', 'discount_start', 'discount_end',
                'track_inventory', 'compare_price', 'cost_price', 'requires_shipping', 'shipping_weight',
                'views_count', 'featured_until'
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']); // Add this line
            $table->dropColumn([
                'vendor_id', // Add this to the array
                'tracking_number', 'customer_notes', 'vendor_notes', 'admin_notes',
                'delivery_method', 'delivery_fee', 'confirmed_at',
                'shipped_at', 'delivered_at', 'cancelled_at', 'cancellation_reason', 'status_history',
                'shipping_cost', 'tax_amount', 'discount_amount', 'coupon_code'
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['vendor_approved_by']);
            $table->dropColumn([
                'role', 'is_active', 'last_login_at', 'phone', 'date_of_birth',
                'gender', 'address', 'avatar', 'vendor_approved_at', 'vendor_approved_by',
                'vendor_rejection_reason', 'preferences', 'is_vendor_active',
                'last_active_at', 'timezone'
            ]);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn([
                'message_type', 'attachment_path', 'attachment_name', 'attachment_size',
                'is_system_message', 'metadata'
            ]);
        });

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn([
                'logo', 'banner', 'operating_hours', 'rating', 'total_reviews',
                'is_verified', 'is_featured', 'total_sales', 'total_revenue',
                'last_active_at', 'social_links', 'business_license', 'license_expiry'
            ]);
        });
    }
};
