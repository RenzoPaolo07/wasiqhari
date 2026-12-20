<?php
// routes/web.php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ErrorController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\VgiController;
use App\Http\Controllers\AIController;
use App\Http\Controllers\Api\IoTController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

// --- RUTAS PÚBLICAS ---
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/services', [HomeController::class, 'services'])->name('services');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

// IoT (vista protegida + endpoint de dispositivo con token)
Route::get('/iot/paciente/{id}', [IoTController::class, 'mostrarPaciente'])->middleware('auth')->name('iot.paciente');
Route::post('/alerta-iot', [IoTController::class, 'recibirAlerta'])
    ->middleware(['iot.token', 'throttle:60,1'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

// --- RUTAS DE AUTENTICACIÓN ---
Route::get('/login', [UserController::class, 'login'])->name('login');
Route::get('/register', [UserController::class, 'register'])->name('register');
Route::post('/login', [UserController::class, 'authenticate']);
Route::post('/register', [UserController::class, 'store']);
Route::post('/logout', [UserController::class, 'logout'])->name('logout');

// ==========================================
// RUTAS PROTEGIDAS (TODOS LOS AUTENTICADOS)
// ==========================================
Route::middleware(['auth'])->group(function () {
    
    // Dashboard principal
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Perfil y Configuración
    Route::get('/profile', [UserController::class, 'profile'])->name('profile');
    Route::post('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
    Route::get('/dashboard/settings', [DashboardController::class, 'settings'])->name('settings');

    // IA
    Route::post('/ai/chat', [AIController::class, 'chat'])->name('ai.chat.process');
    Route::get('/dashboard/ai', [DashboardController::class, 'ai'])->name('ai');

    // Notificaciones
    Route::get('/notifications/mark-read', [DashboardController::class, 'markNotificationsRead'])->name('notifications.read');

    // ==========================================
    // RUTAS PARA ADULTOS MAYORES
    // ==========================================
    Route::prefix('dashboard/adultos')->group(function () {
        // Listar adultos
        Route::get('/', [DashboardController::class, 'adultos'])->name('adultos');
        
        // Ver adulto
        Route::get('/{adulto}', [DashboardController::class, 'show'])->name('adultos.show');
        
        // Evolución
        Route::get('/{adulto}/evolucion', [DashboardController::class, 'evolucionAdulto'])->name('adultos.evolucion');
        
        // Credencial
        Route::get('/{adulto}/credencial', [ReporteController::class, 'credencialAdulto'])->name('adultos.credencial');
        
        // VGI
        Route::get('/{id}/vgi', [VgiController::class, 'show'])->name('adultos.vgi');
        Route::post('/{id}/vgi/store', [VgiController::class, 'store'])->name('adultos.vgi.store');
        
        // CRUD
        Route::middleware(['permission:edit_adults'])->group(function () {
            Route::get('/{adulto}/edit', [DashboardController::class, 'editAdulto'])->name('adultos.edit');
            Route::put('/{adulto}', [DashboardController::class, 'update'])->name('adultos.update');
            Route::post('/', [DashboardController::class, 'storeAdulto'])->name('adultos.store');
        });
        
        Route::middleware(['permission:delete'])->group(function () {
            Route::delete('/{adulto}', [DashboardController::class, 'destroy'])->name('adultos.destroy');
        });
    });

    // ==========================================
    // RUTAS PARA VOLUNTARIOS
    // ==========================================
    Route::prefix('dashboard/voluntarios')->group(function () {
        Route::get('/', [DashboardController::class, 'voluntarios'])->name('voluntarios');
        Route::get('/{voluntario}', [DashboardController::class, 'showVoluntario'])->name('voluntarios.show');
        Route::get('/{voluntario}/credencial', [ReporteController::class, 'credencialVoluntario'])->name('voluntarios.credencial');
        
        Route::middleware(['permission:manage_volunteers'])->group(function () {
            Route::put('/{voluntario}', [DashboardController::class, 'updateVoluntario'])->name('voluntarios.update');
            Route::delete('/{voluntario}', [DashboardController::class, 'destroyVoluntario'])->name('voluntarios.destroy');
        });
    });

    // ==========================================
    // RUTAS PARA VISITAS
    // ==========================================
    Route::prefix('dashboard/visitas')->group(function () {
        Route::get('/', [DashboardController::class, 'visitas'])->name('visitas');
        
        Route::middleware(['permission:create_visits'])->group(function () {
            Route::get('/create', [DashboardController::class, 'createVisita'])->name('visitas.create');
            Route::post('/', [DashboardController::class, 'storeVisita'])->name('visitas.store');
        });
        
        Route::get('/{visita}', [DashboardController::class, 'showVisita'])->name('visitas.show');
        
        Route::middleware(['permission:edit_visits'])->group(function () {
            Route::put('/{visita}', [DashboardController::class, 'updateVisita'])->name('visitas.update');
            Route::delete('/{visita}', [DashboardController::class, 'destroyVisita'])->name('visitas.destroy');
        });
        
        Route::post('/{visita}/comentarios', [DashboardController::class, 'storeComentario'])->name('visitas.comentarios.store');
    });

    // ==========================================
    // RUTAS PARA INVENTARIO
    // ==========================================
    Route::prefix('dashboard/inventario')->group(function () {
        Route::get('/', [DashboardController::class, 'inventario'])->name('inventario');
        Route::get('/{item}', [DashboardController::class, 'showInventario'])->name('inventario.show');
        
        Route::middleware(['permission:manage_inventory'])->group(function () {
            Route::post('/', [DashboardController::class, 'storeInventario'])->name('inventario.store');
            Route::put('/{item}', [DashboardController::class, 'updateInventario'])->name('inventario.update');
            Route::delete('/{item}', [DashboardController::class, 'destroyInventario'])->name('inventario.destroy');
        });
    });

    // ==========================================
    // REPORTES Y CALENDARIO
    // ==========================================
    Route::get('/dashboard/reportes', [DashboardController::class, 'reporters'])->name('reportes');
    Route::get('/dashboard/calendario', [DashboardController::class, 'calendario'])->name('calendario');
    Route::get('/api/eventos-calendario', [DashboardController::class, 'getEventosCalendario'])->name('api.calendario');

    // ==========================================
    // RUTAS DE REPORTES EXCEL
    // ==========================================
    Route::get('/reportes/exportar/general', [ReporteController::class, 'exportarGeneralExcel'])->name('reportes.excel.general');
    Route::get('/reportes/exportar/visitas', [ReporteController::class, 'exportarVisitasExcel'])->name('reportes.excel.visitas');
    Route::get('/reportes/exportar/voluntarios', [ReporteController::class, 'exportarVoluntariosExcel'])->name('reportes.excel.voluntarios');
    Route::get('/reportes/imprimir/{tipo}', [ReporteController::class, 'imprimirReporte'])->name('reportes.imprimir');

    // ==========================================
    // RUTAS SOLO PARA SUPER_ADMIN Y ADMIN_GORE
    // ==========================================
    Route::middleware(['role:super_admin,admin_gore'])->prefix('admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('admin.users');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::get('/dashboard/auditoria', [DashboardController::class, 'auditoria'])->name('auditoria');
        Route::get('/reports/regional', [ReporteController::class, 'regional'])->name('admin.reports.regional');
    });

    // ==========================================
    // RUTAS PARA ADMIN_HOSPITAL Y MEDICO
    // ==========================================
    Route::middleware(['role:admin_hospital,medico'])->prefix('hospital')->group(function () {
        Route::get('/pacientes', [DashboardController::class, 'adultos'])->name('hospital.pacientes');
        Route::get('/pacientes/{adulto}', [DashboardController::class, 'show'])->name('hospital.pacientes.show');
        Route::put('/pacientes/{adulto}', [DashboardController::class, 'update'])->name('hospital.pacientes.update');
        Route::get('/pacientes/{id}/vgi', [VgiController::class, 'show'])->name('hospital.vgi.show');
        Route::post('/pacientes/{id}/vgi/store', [VgiController::class, 'store'])->name('hospital.vgi.store');
        Route::get('/visitas', [DashboardController::class, 'visitas'])->name('hospital.visitas');
        Route::get('/visitas/{visita}', [DashboardController::class, 'showVisita'])->name('hospital.visitas.show');
    });

    // ==========================================
    // RUTAS PARA TRABAJADORA_SOCIAL
    // ==========================================
    Route::middleware(['role:trabajadora_social'])->prefix('social')->group(function () {
        Route::get('/adultos', [DashboardController::class, 'adultos'])->name('social.adultos.index');
        Route::get('/adultos/{adulto}', [DashboardController::class, 'show'])->name('social.adultos.show');
        Route::put('/adultos/{adulto}', [DashboardController::class, 'update'])->name('social.adultos.update');
        Route::get('/adultos/{adulto}/evolucion', [DashboardController::class, 'evolucionAdulto'])->name('social.adultos.evolucion');
        Route::get('/adultos/{adulto}/credencial', [ReporteController::class, 'credencialAdulto'])->name('social.adultos.credencial');
        Route::get('/visitas', [DashboardController::class, 'visitas'])->name('social.visitas.index');
        Route::get('/visitas/create', [DashboardController::class, 'createVisita'])->name('social.visitas.create');
        Route::post('/visitas', [DashboardController::class, 'storeVisita'])->name('social.visitas.store');
        Route::post('/visitas/{visita}/comentarios', [DashboardController::class, 'storeComentario'])->name('social.visitas.comentarios.store');
    });

    // ==========================================
    // RUTAS PARA RESPONSABLE_CIAN
    // ==========================================
    Route::middleware(['role:responsable_cian'])->prefix('cian')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'cianDashboard'])->name('cian.dashboard');
        Route::get('/casos', [DashboardController::class, 'adultos'])->name('cian.casos');
        Route::get('/casos/{adulto}', [DashboardController::class, 'show'])->name('cian.casos.show');
        Route::put('/casos/{adulto}', [DashboardController::class, 'update'])->name('cian.casos.update');
        Route::get('/visitas', [DashboardController::class, 'visitas'])->name('cian.visitas');
        Route::get('/visitas/create', [DashboardController::class, 'createVisita'])->name('cian.visitas.create');
        Route::post('/visitas', [DashboardController::class, 'storeVisita'])->name('cian.visitas.store');
    });

    // ==========================================
    // RUTAS PARA VOLUNTARIOS
    // ==========================================
    Route::middleware(['role:voluntario'])->prefix('voluntario')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'voluntarioDashboard'])->name('voluntario.dashboard');
        Route::get('/adultos', [DashboardController::class, 'adultos'])->name('voluntario.adultos.index');
        Route::get('/adultos/{adulto}', [DashboardController::class, 'show'])->name('voluntario.adultos.show');
        Route::get('/visitas', [DashboardController::class, 'visitas'])->name('voluntario.visitas');
        Route::get('/visitas/{visita}', [DashboardController::class, 'showVisita'])->name('voluntario.visitas.show');
        Route::post('/incidencias', [DashboardController::class, 'storeIncidente'])->name('voluntario.incidencias.store');
    });

    // ==========================================
    // RUTAS PARA USUARIOS BÁSICOS
    // ==========================================
    Route::middleware(['role:usuario'])->prefix('usuario')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'usuarioDashboard'])->name('usuario.dashboard');
        Route::get('/adultos', [DashboardController::class, 'adultos'])->name('usuario.adultos.index');
        Route::get('/adultos/{adulto}', [DashboardController::class, 'show'])->name('usuario.adultos.show');
        Route::get('/visitas', [DashboardController::class, 'visitas'])->name('usuario.visitas');
        Route::get('/visitas/{visita}', [DashboardController::class, 'showVisita'])->name('usuario.visitas.show');
    });
});

// ==========================================
// RUTAS DE MANTENIMIENTO
// ==========================================

Route::middleware(['auth', 'role:super_admin,admin_gore'])->group(function () {
    Route::get('/update-system', function () {
        try {
            Artisan::call('migrate', ['--force' => true]);
            $migracion = Artisan::output();
            Artisan::call('optimize:clear');
            $cache = Artisan::output();
            try {
                Artisan::call('storage:link');
                $storage = Artisan::output();
            } catch (\Exception $e) {
                $storage = "El storage ya estaba linkeado.";
            }
            return "
                <div style='font-family: sans-serif; padding: 20px;'>
                    <h1 style='color: green;'>¡Sistema Actualizado con Éxito! 🚀</h1>
                    <p>Las columnas faltantes se han creado en la base de datos.</p>
                    <hr>
                    <h3>Detalle de Migraciones:</h3>
                    <pre style='background: #f4f4f4; padding: 10px;'>$migracion</pre>
                    <hr>
                    <h3>Caché:</h3>
                    <pre style='background: #f4f4f4; padding: 10px;'>$cache</pre>
                    <br>
                    <a href='/dashboard' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Volver al Panel</a>
                </div>
            ";
        } catch (\Exception $e) {
            return "<h1 style='color: red;'>❌ Error Crítico</h1><pre>" . $e->getMessage() . "</pre>";
        }
    });

    Route::get('/fix-storage', function () {
        $targetFolder = storage_path('app/public');
        $linkFolder = public_path('storage');
        if (file_exists($linkFolder)) { @unlink($linkFolder); }
        try {
            symlink($targetFolder, $linkFolder);
            return '¡ÉXITO! 📸 El puente de imágenes ha sido reparado.';
        } catch (\Exception $e) {
            return 'ERROR: ' . $e->getMessage();
        }
    });
});

Route::get('/iot-dashboard', function () {
    return view('dashboard.iot-dashboard');
})->middleware('auth')->name('iot.dashboard');

Route::middleware(['iot.token', 'throttle:60,1'])->group(function () {
    Route::post('/iot-alerta', [IoTController::class, 'recibirAlerta']);
    Route::get('/iot-estado/{pacienteId}', [IoTController::class, 'obtenerEstado']);
});

Route::middleware('auth')->group(function () {
    Route::get('/test-iot', function() {
        return response()->json(['status' => 'ok', 'message' => 'Web route works!']);
    });
    Route::get('/iot-test', function() {
        return response()->json(['status' => 'ok', 'message' => 'Test endpoint funciona']);
    });
});

// Ruta de Fallback (Error 404)
Route::fallback([ErrorController::class, 'notFound']);