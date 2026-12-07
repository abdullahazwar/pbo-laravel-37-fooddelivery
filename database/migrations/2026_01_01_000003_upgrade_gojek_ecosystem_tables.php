<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_suspended')->default(false)->after('is_verified')->index();
            $table->decimal('rating', 3, 2)->default(5.00)->after('is_suspended');
            $table->string('vehicle_plate', 30)->nullable()->after('rating');
            $table->timestamp('last_gps_at')->nullable()->after('vehicle_plate');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(50)->after('is_available');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('tip_amount')->default(0)->after('service_fee');
            $table->unsignedInteger('discount_amount')->default(0)->after('tip_amount');
            $table->string('voucher_code', 40)->nullable()->after('discount_amount');
            $table->unsignedInteger('merchant_commission')->default(0)->after('total_price');
            $table->unsignedInteger('driver_commission')->default(0)->after('merchant_commission');
            $table->string('escrow_status', 25)->default('pending')->after('driver_commission')->index();
            $table->foreignId('offered_courier_id')->nullable()->after('courier_id')->constrained('users')->nullOnDelete();
            $table->timestamp('offer_expires_at')->nullable()->after('offered_courier_id');
            $table->timestamp('merchant_deadline_at')->nullable()->after('offer_expires_at');
            $table->timestamp('food_ready_at')->nullable()->after('merchant_deadline_at');
            $table->timestamp('picked_up_at')->nullable()->after('food_ready_at');
            $table->timestamp('delivered_at')->nullable()->after('picked_up_at');
            $table->timestamp('settled_at')->nullable()->after('delivered_at');
            $table->string('pickup_proof_photo', 500)->nullable()->after('settled_at');
            $table->string('delivery_proof_photo', 500)->nullable()->after('pickup_proof_photo');
            $table->decimal('courier_lat', 10, 7)->nullable()->after('delivery_lng');
            $table->decimal('courier_lng', 10, 7)->nullable()->after('courier_lat');
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('value', 255);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 120);
            $table->string('discount_type', 20)->default('fixed'); // fixed | percentage
            $table->unsignedInteger('discount_value');
            $table->unsignedInteger('max_discount')->nullable();
            $table->unsignedInteger('min_order')->default(0);
            $table->unsignedInteger('quota')->default(100);
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40)->index();
            $table->string('actor_role', 30);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('timestamp')->useCurrent();
            $table->text('note')->nullable();
        });

        Schema::create('driver_dispatch_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('OFFERED')->index(); // OFFERED | ACCEPTED | REJECTED | EXPIRED
            $table->decimal('distance_km', 6, 2)->default(0);
            $table->timestamp('offered_at')->useCurrent();
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('courier_location_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamp('recorded_at')->useCurrent();
        });

        Schema::create('order_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 20);
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->cascadeOnDelete();
            $table->string('system_key', 40)->nullable()->unique(); // PLATFORM_ESCROW | PLATFORM_REVENUE
            $table->bigInteger('balance')->default(0);
            $table->timestamps();
        });

        Schema::create('wallet_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('journal_id', 40)->index();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('direction', 10); // CREDIT | DEBIT
            $table->string('entry_type', 40)->index();
            $table->unsignedBigInteger('amount');
            $table->bigInteger('balance_before');
            $table->bigInteger('balance_after');
            $table->string('description', 255);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 60);
            $table->string('account_number', 50);
            $table->string('account_holder', 120);
            $table->string('status', 20)->default('COMPLETED');
            $table->string('reference_code', 40)->unique();
            $table->timestamps();
        });

        Schema::create('order_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('restaurant_rating');
            $table->text('restaurant_comment')->nullable();
            $table->unsignedTinyInteger('courier_rating')->nullable();
            $table->text('courier_comment')->nullable();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 60);
            $table->text('description');
            $table->string('evidence_photo', 500)->nullable();
            $table->string('status', 30)->default('OPEN')->index(); // OPEN | RESOLVED_REFUND | RESOLVED_RELEASE
            $table->string('previous_order_status', 40);
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('order_reviews');
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('wallet_ledgers');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('order_messages');
        Schema::dropIfExists('courier_location_logs');
        Schema::dropIfExists('driver_dispatch_offers');
        Schema::dropIfExists('order_status_logs');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('platform_settings');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('offered_courier_id');
            $table->dropColumn([
                'tip_amount',
                'discount_amount',
                'voucher_code',
                'merchant_commission',
                'driver_commission',
                'escrow_status',
                'offer_expires_at',
                'merchant_deadline_at',
                'food_ready_at',
                'picked_up_at',
                'delivered_at',
                'settled_at',
                'pickup_proof_photo',
                'delivery_proof_photo',
                'courier_lat',
                'courier_lng',
            ]);
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['stock']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_suspended',
                'rating',
                'vehicle_plate',
                'last_gps_at',
            ]);
        });
    }
};
