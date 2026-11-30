<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAcademyCourseViewsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('academy_course_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('academy_students')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
            $table->timestamp('viewed_at')->useCurrent();
            $table->integer('progress_percentage')->default(0); // 0-100
            $table->integer('last_position')->default(0); // En segundos
            $table->timestamps();

            $table->index('student_id');
            $table->index('course_id');
            $table->index('viewed_at');
            $table->index(['student_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('academy_course_views');
    }
}

