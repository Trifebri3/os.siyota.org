<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            if (! Schema::hasColumn('programs', 'public_cover_photo_path')) {
                $table->string('public_cover_photo_path')->nullable()->after('status');
            }
            if (! Schema::hasColumn('programs', 'public_gallery')) {
                $table->json('public_gallery')->nullable()->after('public_cover_photo_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $cols = array_filter(
                ['public_cover_photo_path', 'public_gallery'],
                fn ($c) => Schema::hasColumn('programs', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
