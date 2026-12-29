<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add inventory, capacity, and Cloudinary public_id columns to services
        Schema::table('services', function (Blueprint $table) {
            $table->string('unit_type', 20)->default('dish')->after('category'); // dish, table, rental, slot
            $table->unsignedInteger('stock_quantity')->default(0)->after('unit_type');
            $table->unsignedInteger('capacity_per_unit')->default(1)->after('stock_quantity');
            $table->string('image_public_id')->nullable()->after('image');
        });

        // 2. Add avatar_public_id to users
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_public_id')->nullable()->after('avatar');
        });

        // 3. Create packages table (Fixed Packages)
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image', 500)->nullable();
            $table->string('image_public_id')->nullable();
            $table->decimal('original_price', 10, 2)->default(0.00);
            $table->decimal('package_price', 10, 2)->default(0.00);
            $table->unsignedInteger('nights')->default(1);
            $table->unsignedInteger('max_guests')->default(2);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // 4. Create package_items table (links rooms and services to a package)
        Schema::create('package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
            $table->string('item_type', 20); // 'room' or 'service'
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->index(['item_type', 'item_id']);
        });

        // 5. Add user_id and package_id to reservations
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('booking_code')->constrained('users')->onDelete('set null');
            $table->foreignId('package_id')->nullable()->after('room_id')->constrained('packages')->onDelete('set null');
        });

        // 6. Add user_id, reservation_id, and total_amount to service_bookings
        Schema::table('service_bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('code')->constrained('users')->onDelete('set null');
            $table->foreignId('reservation_id')->nullable()->after('user_id')->constrained('reservations')->onDelete('set null');
            $table->decimal('total_amount', 10, 2)->default(0.00)->after('staff_name');
        });

        // 7. Create service_booking_items table (for multi-item cart orders)
        Schema::create('service_booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_booking_id')->constrained('service_bookings')->onDelete('cascade');
            $table->foreignId('service_id')->constrained('services')->onDelete('restrict');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2); // Price snapshot at booking time
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_booking_items');

        Schema::table('service_bookings', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['reservation_id']);
            $table->dropColumn(['user_id', 'reservation_id', 'total_amount']);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['package_id']);
            $table->dropColumn(['user_id', 'package_id']);
        });

        Schema::dropIfExists('package_items');
        Schema::dropIfExists('packages');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_public_id');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['unit_type', 'stock_quantity', 'capacity_per_unit', 'image_public_id']);
        });
    }
};
