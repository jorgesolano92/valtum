<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRequiresAcademyCourseIdToAuctionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->foreignId('requires_academy_course_id')->nullable()->after('id')->constrained('academy_courses')->onDelete('set null');
            $table->index('requires_academy_course_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('auctions', function (Blueprint $table) {
            $table->dropForeign(['requires_academy_course_id']);
            $table->dropIndex(['requires_academy_course_id']);
            $table->dropColumn('requires_academy_course_id');
        });
    }
}

