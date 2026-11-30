<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actives', function (Blueprint $table) {
            if (!Schema::hasColumn('actives', 'lat')) {
                $table->decimal('lat', 10, 7)->nullable()->after('area');
            }
            if (!Schema::hasColumn('actives', 'lng')) {
                $table->decimal('lng', 10, 7)->nullable()->after('lat');
            }
            if (!Schema::hasColumn('actives', 'cadastral_reference')) {
                $table->string('cadastral_reference', 50)->nullable()->after('lng');
            }
            if (!Schema::hasColumn('actives', 'street_view_url')) {
                $table->text('street_view_url')->nullable()->after('cadastral_reference');
            }
            if (!Schema::hasColumn('actives', 'street_view_status')) {
                $table->string('street_view_status', 32)->nullable()->after('street_view_url');
            }
            if (!Schema::hasColumn('actives', 'street_view_checked_at')) {
                $table->timestamp('street_view_checked_at')->nullable()->after('street_view_status');
            }
            if (!Schema::hasColumn('actives', 'catastro_url')) {
                $table->text('catastro_url')->nullable()->after('street_view_checked_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('actives', function (Blueprint $table) {
            $columns = [
                'catastro_url',
                'street_view_checked_at',
                'street_view_status',
                'street_view_url',
                'cadastral_reference',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('actives', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
