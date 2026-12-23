<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'core_user_id')) {
                $table->uuid('core_user_id')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('users', 'yota_id')) {
                $table->string('yota_id', 30)->nullable()->unique()->after('core_user_id');
            }
            if (! Schema::hasColumn('users', 'keycloak_sub')) {
                $table->string('keycloak_sub', 100)->nullable()->unique()->after('yota_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['core_user_id', 'yota_id', 'keycloak_sub']);
        });
    }
};
