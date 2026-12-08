<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Personal no docente (intendencia, etc.): solo nombre y turno; sirve para sus credenciales. */
    public function up(): void
    {
        Schema::create('personal_no_docente', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('turno', 12);
            $table->timestamps();

            $table->unique(['nombre', 'turno']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_no_docente');
    }
};
