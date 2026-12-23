<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('google_id')->nullable()->unique()->after('email');
            $table->string('avatar_path')->nullable()->after('google_id');
            $table->string('phone', 32)->nullable()->after('avatar_path');
            $table->text('bio')->nullable()->after('phone');
            $table->char('qr_token', 64)->nullable()->unique()->after('bio');
            $table->string('membership_status', 32)->default('invited')->index()->after('qr_token');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex(['membership_status']);
            $table->dropColumn([
                'google_id',
                'avatar_path',
                'phone',
                'bio',
                'qr_token',
                'membership_status',
            ]);
        });
    }
};
