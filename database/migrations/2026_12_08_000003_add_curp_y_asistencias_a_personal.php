<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Personal no docente con CURP (para su credencial con QR) y sus propias asistencias
     * (se registran al escanear el QR, igual que las de los alumnos) para los reportes y la gráfica.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('personal_no_docente', 'curp')) {
            Schema::table('personal_no_docente', function (Blueprint $table) {
                $table->string('curp', 30)->nullable()->unique()->after('nombre');
            });
        }

        if (!Schema::hasTable('asistencias_personal')) {
            Schema::create('asistencias_personal', function (Blueprint $table) {
                $table->id();
                $table->foreignId('personal_id')->constrained('personal_no_docente')->cascadeOnDelete();
                $table->string('estatus', 12);   // Asistencia, Retardo o Salida
                $table->timestamp('fecha_hora')->useCurrent();
                $table->timestamps();

                $table->index(['personal_id', 'fecha_hora']);
                $table->index('fecha_hora');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias_personal');

        if (Schema::hasColumn('personal_no_docente', 'curp')) {
            Schema::table('personal_no_docente', function (Blueprint $table) {
                $table->dropUnique(['curp']);
                $table->dropColumn('curp');
            });
        }
    }
};
