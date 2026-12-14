<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inversiones privadas / no listadas: ocultas en listados publicos, accesibles solo con el
 * enlace  /inversiones/<link_rewrite>?key=<private_key>.
 */
class AddPrivateLinkFieldsToAuctionsTable extends Migration
{
    public function up()
    {
        Schema::table('auctions', function (Blueprint $table) {
            if (!Schema::hasColumn('auctions', 'is_private')) {
                $table->boolean('is_private')->default(false)->index();
            }
            if (!Schema::hasColumn('auctions', 'private_key')) {
                $table->string('private_key', 64)->nullable()->unique();
            }
        });
    }

    public function down()
    {
        Schema::table('auctions', function (Blueprint $table) {
            if (Schema::hasColumn('auctions', 'private_key')) {
                $table->dropUnique(['private_key']);
                $table->dropColumn('private_key');
            }
            if (Schema::hasColumn('auctions', 'is_private')) {
                $table->dropIndex(['is_private']);
                $table->dropColumn('is_private');
            }
        });
    }
}
