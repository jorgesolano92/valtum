<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAcademyCourseMaterialsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('academy_course_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('academy_courses')->onDelete('cascade');
            $table->string('file_name'); // Nombre original del archivo
            $table->string('file_path'); // Ruta donde se guardó el archivo
            $table->string('file_type')->nullable(); // Tipo MIME del archivo
            $table->string('file_extension')->nullable(); // Extensión del archivo (pdf, doc, jpg, etc.)
            $table->unsignedBigInteger('file_size')->nullable(); // Tamaño en bytes
            $table->string('display_name')->nullable(); // Nombre para mostrar (opcional)
            $table->text('description')->nullable(); // Descripción del material (opcional)
            $table->integer('order')->default(0); // Orden de visualización
            $table->timestamps();
            $table->softDeletes();

            $table->index('course_id');
            $table->index('order');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('academy_course_materials');
    }
}

