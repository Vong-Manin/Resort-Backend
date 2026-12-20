<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // ឧ. V-101, S-201
            $table->string('name');
            $table->string('category')->default('Villa'); // VIP, Villa, Suite
            $table->decimal('price_per_night', 10, 2);
            $table->integer('capacity')->default(2);
            $table->string('status')->default('Available'); // Available, Occupied, Maintenance
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category'); // Spa, Dining, Tour
            $table->decimal('price', 10, 2);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->unique();
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->string('guest_name');
            $table->string('guest_email')->nullable();
            $table->date('check_in');
            $table->date('check_out');
            $table->integer('guests')->default(2);
            $table->decimal('total_amount', 10, 2);
            $table->string('status')->default('Confirmed'); // Confirmed, Checked-In, Checked-Out, Cancelled
            $table->string('payment_status')->default('Paid');
            $table->timestamps();
        });

        Schema::create('guest_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code')->unique(); // ឧ. REQ-1
            $table->string('room_code');
            $table->string('guest_name');
            $table->string('department'); // Housekeeping, Front Desk, F&B
            $table->string('priority')->default('Normal'); // Normal, High, Urgent
            $table->string('message');
            $table->string('assigned_to')->nullable();
            $table->string('status')->default('Open'); // Open, In Progress, Resolved
            $table->timestamps();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->string('department');
            $table->string('shift')->default('Morning');
            $table->decimal('salary', 10, 2)->default(0);
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->string('item_name');
            $table->string('category');
            $table->integer('quantity')->default(0);
            $table->string('unit')->default('pcs');
            $table->string('status')->default('In Stock');
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date');
            $table->string('title');
            $table->string('category'); // Dining Supplies, Maintenance, Utilities
            $table->string('vendor')->nullable();
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_email')->nullable();
            $table->string('action');
            $table->text('details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('inventory');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('guest_requests');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('services');
        Schema::dropIfExists('rooms');
    }
};
