<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class MoveRequiresAcademyCourseIdFromAuctionsToActivesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Agregar el campo a actives
        Schema::table('actives', function (Blueprint $table) {
            $table->boolean('requires_academy_access')->default(false)->after('id');
            $table->index('requires_academy_access');
        });

        // Migrar datos de auctions a actives (si un auction tiene requires_academy_course_id, su active debe tener requires_academy_access = true)
        DB::statement('
            UPDATE actives 
            SET requires_academy_access = 1 
            WHERE id IN (
                SELECT DISTINCT active_id 
                FROM auctions 
                WHERE requires_academy_course_id IS NOT NULL
            )
        ');

        // Eliminar el campo de auctions
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropForeign(['requires_academy_course_id']);
            $table->dropIndex(['requires_academy_course_id']);
            $table->dropColumn('requires_academy_course_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Restaurar el campo en auctions
        Schema::table('auctions', function (Blueprint $table) {
            $table->foreignId('requires_academy_course_id')->nullable()->after('id')->constrained('academy_courses')->onDelete('set null');
            $table->index('requires_academy_course_id');
        });

        // Eliminar el campo de actives
        Schema::table('actives', function (Blueprint $table) {
            $table->dropIndex(['requires_academy_access']);
            $table->dropColumn('requires_academy_access');
        });
    }
}

