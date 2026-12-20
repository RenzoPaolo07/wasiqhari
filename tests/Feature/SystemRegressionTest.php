<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AdultoMayor;
use App\Models\User;
use App\Models\Visita;
use App\Models\Voluntario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SystemRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'super_admin', string $distrito = 'Cusco'): User
    {
        return User::create([
            'name' => 'Test ' . $role,
            'email' => $role . uniqid() . '@wasiqhari.test',
            'password' => 'password123',
            'role' => $role,
            'distrito' => $distrito,
        ]);
    }

    private function createAdulto(array $overrides = []): AdultoMayor
    {
        return AdultoMayor::create(array_merge([
            'fecha_registro' => now(),
            'dni' => (string) rand(10000000, 99999999),
            'apellidos' => 'Quispe',
            'nombres' => 'Martina',
            'sexo' => 'F',
            'fecha_nacimiento' => '1945-05-10',
            'edad' => 80,
            'direccion' => 'Av. El Sol 123',
            'distrito' => 'Cusco',
            'zona_ubicacion' => 'Centro',
            'lee_escribe' => 'Si',
            'nivel_estudio' => 'Primaria',
            'apoyo_familiar' => 'Poco',
            'estado_abandono' => 'Parcial',
            'telefono' => '984123456',
            'estado_salud' => 'Regular',
            'actividad_calle' => 'Otro',
            'nivel_riesgo' => 'Alto',
            'dispositivo_id' => 'ESP32-' . rand(100, 999),
        ], $overrides));
    }

    public function test_admin_users_views_and_role_update_work(): void
    {
        $admin = $this->createUser('super_admin');
        $target = $this->createUser('usuario');

        $this->actingAs($admin)->get(route('admin.users'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.users.edit', $target->id))->assertStatus(200);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $target->id), [
            'name' => 'Usuario Actualizado',
            'email' => $target->email,
            'role' => 'medico',
            'distrito' => 'Wanchaq',
        ]);

        $response->assertRedirect(route('admin.users'));
        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'name' => 'Usuario Actualizado',
            'role' => 'medico',
            'distrito' => 'Wanchaq',
        ]);
    }

    public function test_visitas_create_store_no_duplicate_and_destroy_work(): void
    {
        Http::fake();
        $admin = $this->createUser('super_admin');
        $volUser = $this->createUser('voluntario');
        $voluntario = Voluntario::create([
            'user_id' => $volUser->id,
            'telefono' => '984111222',
            'estado' => 'Activo',
            'disponibilidad' => 'Flexible',
            'fecha_registro' => now(),
        ]);
        $adulto = $this->createAdulto();

        // Ensure /dashboard/visitas/create is not shadowed by /{visita}
        $this->actingAs($admin)->get(route('visitas.create'))->assertStatus(200);

        // Ensure storeVisita creates exactly 1 visita and 1 activity log
        $this->actingAs($admin)->post(route('visitas.store'), [
            'adulto_id' => $adulto->id,
            'voluntario_id' => $voluntario->id,
            'fecha_visita' => now()->format('Y-m-d H:i:s'),
            'tipo_visita' => 'Acompañamiento',
            'estado_fisico' => 'Bueno',
            'estado_emocional' => 'Estable',
            'emergencia' => false,
            'observaciones' => 'Todo tranquilo',
        ])->assertRedirect(route('visitas'));

        $this->assertEquals(1, Visita::count());
        $this->assertEquals(1, ActivityLog::where('modulo', 'Visitas')->count());

        $visita = Visita::first();
        $this->actingAs($admin)->delete(route('visitas.destroy', $visita->id))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals(0, Visita::count());
    }

    public function test_adultos_edit_and_role_dashboards_work(): void
    {
        $admin = $this->createUser('super_admin');
        $cian = $this->createUser('responsable_cian', 'Cusco');
        $vol = $this->createUser('voluntario');
        $usuario = $this->createUser('usuario');
        $adulto = $this->createAdulto();

        $this->actingAs($admin)->get(route('adultos.edit', $adulto->id))->assertStatus(200);
        $this->actingAs($cian)->get(route('cian.dashboard'))->assertStatus(200);
        $this->actingAs($vol)->get(route('voluntario.dashboard'))->assertStatus(200);
        $this->actingAs($usuario)->get(route('usuario.dashboard'))->assertStatus(200);

        $this->actingAs($vol)->post(route('voluntario.incidencias.store'), [
            'adulto_id' => $adulto->id,
            'observaciones' => 'Caída leve en patio',
        ])->assertRedirect(route('voluntario.visitas'));

        $this->assertDatabaseHas('visitas', [
            'adulto_id' => $adulto->id,
            'emergencia' => 1,
        ]);
    }

    public function test_iot_endpoints_work_without_codigo_or_activity_log_errors(): void
    {
        config(['services.iot.token' => 'esp32-secret-token']);

        $volUser = $this->createUser('voluntario');
        Voluntario::create([
            'user_id' => $volUser->id,
            'estado' => 'Activo',
            'disponibilidad' => 'Flexible',
            'fecha_registro' => now(),
        ]);
        $adulto = $this->createAdulto(['dni' => '44556677', 'dispositivo_id' => 'ESP32-01']);

        // Dispositivos sin token son rechazados
        $this->getJson('/api/iot/estado/ESP32-01')->assertStatus(401);
        $this->postJson('/alerta-iot', ['paciente_id' => '44556677'])->assertStatus(401);

        // Dispositivos con token válido funcionan
        $this->withHeader('X-IOT-TOKEN', 'esp32-secret-token')
            ->getJson('/api/iot/estado/ESP32-01')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->withHeader('X-IOT-TOKEN', 'esp32-secret-token')
            ->postJson('/alerta-iot', [
                'paciente_id' => '44556677',
                'tipo_alerta' => 'caida',
                'caida' => true,
                'fuerza_g' => 3.2,
            ])->assertStatus(201)->assertJsonPath('status', 'emergencia');

        // Rutas de lectura IoT requieren usuario autenticado
        $this->getJson('/api/iot/alertas-recientes')->assertStatus(401);
        $this->getJson('/api/iot/pacientes')->assertStatus(401);
        $this->get('/iot/paciente/' . $adulto->id)->assertRedirect(route('login'));

        $admin = $this->createUser('super_admin');
        $this->actingAs($admin)->getJson('/api/iot/alertas-recientes')->assertStatus(200);
        $this->actingAs($admin)->getJson('/api/iot/pacientes')->assertStatus(200);
        $this->actingAs($admin)->get('/api/iot/exportar-excel')->assertStatus(200);
        $this->actingAs($admin)->get('/iot/paciente/' . $adulto->id)->assertStatus(200);

        // Auditoria should render even with IoT logs where user_id is null
        $this->actingAs($admin)->get(route('auditoria'))->assertStatus(200);
    }

    public function test_district_scoping_and_contact_form_work(): void
    {
        $cianCusco = $this->createUser('responsable_cian', 'Cusco');
        $socialCusco = $this->createUser('trabajadora_social', 'Cusco');

        $adultoCusco = $this->createAdulto(['nombres' => 'AnaCusco', 'distrito' => 'Cusco']);
        $adultoWanchaq = $this->createAdulto(['nombres' => 'PedroWanchaq', 'distrito' => 'Wanchaq']);

        // Listado solo muestra su distrito
        $this->actingAs($cianCusco)->get(route('adultos'))
            ->assertStatus(200)
            ->assertSee('AnaCusco')
            ->assertDontSee('PedroWanchaq');

        // Acceso/edición fuera de distrito devuelve 403
        $this->actingAs($cianCusco)->get(route('cian.casos.show', $adultoCusco->id))->assertStatus(200);
        $this->actingAs($cianCusco)->get(route('cian.casos.show', $adultoWanchaq->id))->assertStatus(403);
        $this->actingAs($socialCusco)->put(route('social.adultos.update', $adultoWanchaq->id), [
            'nombres' => 'Hack',
        ])->assertStatus(403);

        // Formulario de contacto guarda el mensaje en BD
        $this->postJson(route('contact.submit'), [
            'name' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'phone' => '984000111',
            'subject' => 'volunteer',
            'message' => 'Quiero apoyar como voluntario los fines de semana.',
        ])->assertStatus(201)->assertJson(['success' => true]);

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'juan@example.com',
            'subject' => 'volunteer',
        ]);
    }

    public function test_reportes_and_security_routes_work(): void
    {
        $admin = $this->createUser('super_admin');
        $volUser = $this->createUser('voluntario');
        $voluntario = Voluntario::create([
            'user_id' => $volUser->id,
            'estado' => 'Activo',
            'disponibilidad' => 'Flexible',
            'fecha_registro' => now(),
        ]);
        $adulto = $this->createAdulto();

        $this->actingAs($admin)->get(route('admin.reports.regional'))->assertStatus(200);
        $this->actingAs($admin)->get(route('reportes.imprimir', ['tipo' => 'estadisticas']))->assertStatus(200);
        $this->actingAs($admin)->get(route('voluntarios.credencial', $voluntario->id))->assertStatus(200);

        // VGI store should persist sociodemographic fields to vgi_evaluaciones without failing
        $this->actingAs($admin)->post(route('adultos.vgi.store', $adulto->id), [
            'fecha_evaluacion' => now()->format('Y-m-d'),
            'hora_evaluacion' => '10:30',
            'lugar_nacimiento' => 'Cusco',
            'grupo_sanguineo' => 'O+',
            'religion' => 'Católica',
            'vive_con' => 'Familia',
        ])->assertRedirect(route('adultos.vgi', $adulto->id));

        $this->assertDatabaseHas('vgi_evaluaciones', [
            'adulto_mayor_id' => $adulto->id,
            'lugar_nacimiento' => 'Cusco',
            'grupo_sanguineo' => 'O+',
        ]);
    }

    public function test_maintenance_routes_require_admin_authentication(): void
    {
        $this->get('/update-system')->assertRedirect(route('login'));
        $this->get('/fix-storage')->assertRedirect(route('login'));

        $vol = $this->createUser('voluntario');
        $this->actingAs($vol)->get('/update-system')->assertStatus(403);
        $this->actingAs($vol)->get('/fix-storage')->assertStatus(403);
    }
}
