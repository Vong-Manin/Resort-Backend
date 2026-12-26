<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('tier')->nullable()->after('category');
            $table->string('badge')->nullable()->after('tier');
            $table->unsignedTinyInteger('beds')->default(1)->after('capacity');
            $table->string('bed')->nullable()->after('beds');
            $table->unsignedInteger('size')->default(0)->after('bed'); // m²
            $table->decimal('rating', 2, 1)->default(0.0)->after('price_per_night');
            $table->string('view')->nullable()->after('rating');
            $table->json('amenities')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn([
                'tier',
                'badge',
                'beds',
                'bed',
                'size',
                'rating',
                'view',
                'amenities',
            ]);
        });
    }
};
