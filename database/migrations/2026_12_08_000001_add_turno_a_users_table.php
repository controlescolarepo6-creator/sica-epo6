<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turno al que queda limitada una cuenta de Control Escolar.
     *  - NULL        = Secretario Escolar: ve y administra los dos turnos (es la cuenta control.escolar@epo6.edu.mx de siempre).
     *  - Matutino    = Encargado de Control Escolar del turno matutino.
     *  - Vespertino  = Encargado de Control Escolar del turno vespertino.
     * Las demás cuentas (director, subdirector, orientador) lo dejan vacío.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('turno', 12)->nullable()->after('rol');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('turno');
        });
    }
};
