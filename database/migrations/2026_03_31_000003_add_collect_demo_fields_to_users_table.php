<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nom')) {
                $table->string('nom')->nullable();
            }

            if (! Schema::hasColumn('users', 'postnom')) {
                $table->string('postnom')->nullable();
            }

            if (! Schema::hasColumn('users', 'code')) {
                $table->string('code')->nullable()->unique();
            }

            if (! Schema::hasColumn('users', 'api_token')) {
                $table->string('api_token', 80)->nullable()->unique();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['api_token', 'code', 'postnom', 'nom'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
