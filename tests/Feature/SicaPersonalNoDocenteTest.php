<?php

namespace Tests\Feature;

use App\Models\AsistenciaPersonal;
use App\Models\PersonalNoDocente;
use App\Models\User;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SicaPersonalNoDocenteTest extends TestCase
{
    use RefreshDatabase;

    private const CURP_A = 'GOLA800101HMCMPN01';
    private const CURP_B = 'PEMR850505MMCRZS02';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(UsuarioSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cuenta(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    public function test_los_dos_encargados_entran_con_prepa06(): void
    {
        foreach (['encargado.matutino@epo6.edu.mx' => 'Matutino', 'encargado.vespertino@epo6.edu.mx' => 'Vespertino'] as $correo => $turno) {
            $u = User::where('email', $correo)->firstOrFail();
            $this->assertSame('control', $u->rol);
            $this->assertSame($turno, $u->turno);

            $this->postJson('/auth/login', ['email' => $correo, 'password' => 'prepa06'])->assertOk()->assertJson(['ok' => true]);
            $this->postJson('/auth/logout');
        }
    }

    public function test_sube_nombre_y_curp_y_rechaza_curp_mal_escrita(): void
    {
        $r = $this->cuenta('encargado.matutino@epo6.edu.mx')->postJson('/api/sica/personal', [
            'turno' => 'Vespertino',   // un Encargado siempre guarda en SU turno
            'personal' => [
                ['nombre' => 'GOMEZ LOPEZ ANA', 'curp' => strtolower(self::CURP_A)],
                ['nombre' => 'PEREZ MARTINEZ ROSA', 'curp' => 'CORTA123'],
                ['nombre' => 'SIN CURP JUAN', 'curp' => ''],
            ],
        ])->assertOk();

        $this->assertSame(2, $r->json('nuevos'));
        $this->assertCount(1, $r->json('rechazados'));
        $this->assertSame('Matutino', PersonalNoDocente::where('curp', self::CURP_A)->value('turno'));
        $this->assertNull(PersonalNoDocente::where('nombre', 'SIN CURP JUAN')->value('curp'));

        // Subir otra vez no duplica: la CURP identifica a la persona y se actualiza su nombre
        $r2 = $this->cuenta('encargado.matutino@epo6.edu.mx')->postJson('/api/sica/personal', [
            'personal' => [['nombre' => 'GOMEZ LOPEZ ANA MARIA', 'curp' => self::CURP_A]],
        ])->assertOk();
        $this->assertSame(1, $r2->json('actualizados'));
        $this->assertSame(2, PersonalNoDocente::count());

        $lista = $this->cuenta('encargado.matutino@epo6.edu.mx')->getJson('/api/sica/personal')->assertOk()->json('personal');
        $this->assertSame(self::CURP_A, collect($lista)->firstWhere('nombre', 'GOMEZ LOPEZ ANA MARIA')['curp']);
    }

    public function test_cada_encargado_solo_ve_su_turno_y_el_secretario_los_dos(): void
    {
        PersonalNoDocente::create(['nombre' => 'MATUTINO UNO', 'curp' => self::CURP_A, 'turno' => 'Matutino']);
        PersonalNoDocente::create(['nombre' => 'VESPERTINO UNO', 'curp' => self::CURP_B, 'turno' => 'Vespertino']);

        $this->assertCount(1, $this->cuenta('encargado.vespertino@epo6.edu.mx')->getJson('/api/sica/personal')->json('personal'));
        $this->assertCount(2, $this->cuenta('control.escolar@epo6.edu.mx')->getJson('/api/sica/personal')->json('personal'));

        $id = PersonalNoDocente::where('turno', 'Matutino')->value('id');
        $this->cuenta('encargado.vespertino@epo6.edu.mx')->deleteJson('/api/sica/personal/' . $id)->assertStatus(403);
        $this->assertSame(2, PersonalNoDocente::count());
    }

    public function test_director_no_puede_ver_ni_cambiar_el_personal(): void
    {
        $this->cuenta('director@epo6.edu.mx')->getJson('/api/sica/personal')->assertStatus(403);
        $this->cuenta('director@epo6.edu.mx')->getJson('/api/sica/personal/reporte')->assertStatus(403);
    }

    public function test_escanear_el_qr_registra_entrada_y_salida_y_el_reporte_lo_muestra(): void
    {
        $ana = PersonalNoDocente::create(['nombre' => 'GOMEZ LOPEZ ANA', 'curp' => self::CURP_A, 'turno' => 'Matutino']);
        PersonalNoDocente::create(['nombre' => 'PEREZ MARTINEZ ROSA', 'curp' => self::CURP_B, 'turno' => 'Matutino']);
        $enc = 'encargado.matutino@epo6.edu.mx';

        // 08:00 (martes): pasó la hora de entrada del turno (07:10) -> Retardo. Se escanea con el código del QR, sin mostrar la CURP.
        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00', config('app.timezone')));
        $qr = \App\Http\Controllers\ControlEscolarController::codigoQr(self::CURP_A);
        $r = $this->cuenta($enc)->postJson('/api/sica/sync', ['accion' => 'registrar_asistencia', 'datos' => ['qr' => $qr]])->assertOk();
        $this->assertSame('Entrada', $r->json('modo'));
        $this->assertSame('Retardo', $r->json('estatus'));
        $this->assertTrue($r->json('alumno.personal'));

        // Mostrar la credencial otra vez no cambia la entrada
        $this->cuenta($enc)->postJson('/api/sica/sync', ['accion' => 'registrar_asistencia', 'datos' => ['qr' => $qr]])->assertStatus(409);

        // 14:05: es la salida
        Carbon::setTestNow(Carbon::parse('2026-12-08 14:05:00', config('app.timezone')));
        $r = $this->cuenta($enc)->postJson('/api/sica/sync', ['accion' => 'registrar_asistencia', 'datos' => ['curp' => self::CURP_A]])->assertOk();
        $this->assertSame('Salida', $r->json('modo'));
        $this->assertSame(2, AsistenciaPersonal::where('personal_id', $ana->id)->count());

        $rep = $this->cuenta($enc)->getJson('/api/sica/personal/reporte?periodo=dia&fecha=2026-12-08')->assertOk()->json();
        $this->assertSame(2, $rep['personas']);
        $this->assertSame(1, $rep['totales']['retardos']);
        $this->assertSame(0, $rep['totales']['asistencias']);
        $this->assertSame(1, $rep['totales']['faltas']);   // Rosa no escaneó ese día (hubo clases porque Ana sí vino)
        $filaAna = collect($rep['filas'])->firstWhere('nombre', 'GOMEZ LOPEZ ANA');
        $this->assertSame(['08:00', '14:05', 'Retardo'], [$filaAna['entrada'], $filaAna['salida'], $filaAna['estatus']]);
        // Retardo por entrada (08:00 contra 07:10 = 50 min) y por salida (14:05 está dentro de la tolerancia = 0); datos para las gráficas en porcentaje
        $this->assertSame([50, 0], [$filaAna['ret_entrada'], $filaAna['ret_salida']]);
        $this->assertSame(['ok' => 0, 'ret_entrada' => 1, 'ret_salida' => 0, 'base' => 2],
            collect($rep['totales'])->only(['ok', 'ret_entrada', 'ret_salida', 'base'])->all());

        // Semana (lunes a domingo) y mes: 7 y 31 días, el fin de semana y los días sin registros no cuentan como falta
        $sem = $this->cuenta($enc)->getJson('/api/sica/personal/reporte?periodo=semana&fecha=2026-12-08')->assertOk()->json();
        $this->assertSame('2026-12-07', $sem['desde']);
        $this->assertSame('2026-12-13', $sem['hasta']);
        $this->assertCount(7, $sem['por_dia']);
        $this->assertSame(1, $sem['totales']['faltas']);
        $mes = $this->cuenta($enc)->getJson('/api/sica/personal/reporte?periodo=mes&fecha=2026-12-08')->assertOk()->json();
        $this->assertCount(31, $mes['por_dia']);
        $this->assertSame(2, count($mes['filas']));
    }

    public function test_un_encargado_no_registra_ni_ve_el_personal_del_otro_turno(): void
    {
        PersonalNoDocente::create(['nombre' => 'VESPERTINO UNO', 'curp' => self::CURP_B, 'turno' => 'Vespertino']);

        $this->cuenta('encargado.matutino@epo6.edu.mx')
            ->postJson('/api/sica/sync', ['accion' => 'registrar_asistencia', 'datos' => ['curp' => self::CURP_B]])->assertStatus(403);

        $rep = $this->cuenta('encargado.matutino@epo6.edu.mx')->getJson('/api/sica/personal/reporte?turno=Vespertino')->assertOk()->json();
        $this->assertSame('Matutino', $rep['turno']);
        $this->assertSame(0, $rep['personas']);
    }

    public function test_un_qr_desconocido_sigue_dando_no_encontrado(): void
    {
        $this->cuenta('control.escolar@epo6.edu.mx')
            ->postJson('/api/sica/sync', ['accion' => 'registrar_asistencia', 'datos' => ['curp' => 'XXXX000000XXXXXX00']])->assertStatus(404);
    }

    public function test_se_corrige_el_nombre_y_la_curp_de_la_credencial(): void
    {
        $ana = PersonalNoDocente::create(['nombre' => 'GOMEZ LOPEZ ANA', 'curp' => self::CURP_A, 'turno' => 'Matutino']);
        $rosa = PersonalNoDocente::create(['nombre' => 'PEREZ MARTINEZ ROSA', 'curp' => self::CURP_B, 'turno' => 'Vespertino']);
        $mat = 'encargado.matutino@epo6.edu.mx';

        // Corrige la CURP (en minúsculas y con espacios: se normaliza) y el nombre
        $r = $this->cuenta($mat)->putJson("/api/sica/personal/{$ana->id}", ['nombre' => '  GOMEZ  LOPEZ ANA MARIA ', 'curp' => ' gola800101mmcmpn09 '])->assertOk();
        $this->assertSame('GOLA800101MMCMPN09', $r->json('persona.curp'));
        $this->assertSame('GOMEZ LOPEZ ANA MARIA', $ana->fresh()->nombre);

        // CURP incompleta, repetida o quitada: no se guarda
        $this->cuenta($mat)->putJson("/api/sica/personal/{$ana->id}", ['nombre' => 'GOMEZ LOPEZ ANA MARIA', 'curp' => 'CORTA'])->assertStatus(422);
        $this->cuenta($mat)->putJson("/api/sica/personal/{$ana->id}", ['nombre' => 'GOMEZ LOPEZ ANA MARIA', 'curp' => self::CURP_B])->assertStatus(422);
        $this->cuenta($mat)->putJson("/api/sica/personal/{$ana->id}", ['nombre' => 'GOMEZ LOPEZ ANA MARIA', 'curp' => ''])->assertStatus(422);

        // El Encargado matutino no edita al personal del vespertino; el Secretario sí
        $this->cuenta($mat)->putJson("/api/sica/personal/{$rosa->id}", ['nombre' => 'PEREZ ROSA', 'curp' => self::CURP_B])->assertStatus(403);
        $this->cuenta('control.escolar@epo6.edu.mx')->putJson("/api/sica/personal/{$rosa->id}", ['nombre' => 'PEREZ ROSA', 'curp' => self::CURP_B])->assertOk();
    }
}
