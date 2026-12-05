<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actives', function (Blueprint $table) {
            if (!Schema::hasColumn('actives', 'catastro_foto_url')) {
                $table->text('catastro_foto_url')->nullable()->after('catastro_url');
            }
            if (!Schema::hasColumn('actives', 'catastro_foto_status')) {
                $table->string('catastro_foto_status', 32)->nullable()->after('catastro_foto_url');
            }
            if (!Schema::hasColumn('actives', 'catastro_foto_checked_at')) {
                $table->timestamp('catastro_foto_checked_at')->nullable()->after('catastro_foto_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('actives', function (Blueprint $table) {
            foreach (['catastro_foto_checked_at', 'catastro_foto_status', 'catastro_foto_url'] as $column) {
                if (Schema::hasColumn('actives', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
