<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('guest')->after('password');
            }
            if (! Schema::hasColumn('users', 'provider')) {
                $table->string('provider')->default('local')->after('role');
            }
            if (! Schema::hasColumn('users', 'two_fa_enabled')) {
                $table->boolean('two_fa_enabled')->default(false)->after('provider');
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('two_fa_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = ['role', 'provider', 'two_fa_enabled', 'is_active'];
            $existing = array_filter($columns, fn ($col) => Schema::hasColumn('users', $col));

            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
