<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 60)->default('Nasi & Lauk')->index();
            $table->text('description')->nullable();
            $table->text('address');
            $table->string('phone', 30)->nullable();
            $table->decimal('latitude', 10, 7)->default(-5.3971400);
            $table->decimal('longitude', 10, 7)->default(105.2667900);
            $table->string('cover_image')->nullable();
            $table->decimal('rating', 3, 2)->default(4.80);
            $table->string('open_time', 10)->default('08:00');
            $table->string('close_time', 10)->default('22:00');
            $table->boolean('is_open')->default(true)->index();
            $table->boolean('is_verified')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('price');
            $table->string('category', 60)->default('Makanan Utama')->index();
            $table->string('image')->nullable();
            $table->boolean('is_available')->default(true)->index();
            $table->json('options')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('delivery_fee')->default(5000);
            $table->unsignedInteger('service_fee')->default(2000);
            $table->unsignedInteger('total_price');
            $table->text('delivery_address');
            $table->decimal('delivery_lat', 10, 7)->nullable();
            $table->decimal('delivery_lng', 10, 7)->nullable();
            $table->string('recipient_phone', 30);
            $table->text('notes')->nullable();
            $table->text('reject_reason')->nullable();
            $table->string('status', 30)->default('pending_payment')->index();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained()->nullOnDelete();
            $table->string('menu_name');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->text('notes')->nullable();
            $table->json('selected_options')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('payment_method', 30);
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('pending')->index();
            $table->string('gateway_reference')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('restaurants');
    }
};
