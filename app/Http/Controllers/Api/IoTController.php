<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AdultoMayor;
use App\Models\ActivityLog;
use App\Models\Visita;
use App\Models\Voluntario;
use App\Notifications\NuevaEmergencia;
use Illuminate\Support\Facades\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log; // ✅ IMPORTANTE: Agregar esta línea para corregir el error "Undefined type 'Log'"

class IoTController extends Controller
{
    /**
     * Buscar paciente por DNI, dispositivo_id o ID numérico sin usar columnas inexistentes.
     */
    private function buscarPaciente($identificador): ?AdultoMayor
    {
        return AdultoMayor::where('dni', $identificador)
            ->orWhere('dispositivo_id', $identificador)
            ->when(is_numeric($identificador), fn($q) => $q->orWhere('id', (int) $identificador))
            ->first();
    }

    /**
     * Obtener estado del paciente (para ESP32)
     */
    public function obtenerEstado($pacienteId)
    {
        $paciente = $this->buscarPaciente($pacienteId);

        if (!$paciente) {
            return response()->json([
                'success' => false,
                'error' => 'Paciente no encontrado',
                'dni_buscado' => $pacienteId
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $paciente->id,
                'paciente_id' => $paciente->dispositivo_id ?? $paciente->id,
                'nombres' => $paciente->nombres,
                'apellidos' => $paciente->apellidos,
                'nombre' => trim($paciente->nombres . ' ' . $paciente->apellidos),
                'dni' => $paciente->dni,
                'telefono' => $paciente->telefono,
                'direccion' => $paciente->direccion,
                'nivel_riesgo' => $paciente->nivel_riesgo ?? 'desconocido',
                'alertas_activas' => (bool) ($paciente->alertas_activas ?? false),
                'ultima_visita' => $paciente->visitas()->latest()->first()?->created_at
            ]
        ]);
    }

    /**
     * Recibir alerta del ESP32 (unificado con lógica de emergencia)
     */
    public function recibirAlerta(Request $request)
    {
        try {
            // Validar los datos recibidos
            $datos = $request->validate([
                'paciente_id' => 'required|string',
                'tipo_alerta' => 'nullable|string',
                'pulso' => 'nullable|integer',
                'oxigeno' => 'nullable|integer',
                'temperatura' => 'nullable|numeric',
                'sos' => 'boolean',
                'caida' => 'boolean',
                'ubicacion' => 'nullable|string',
                'timestamp' => 'nullable|date',
                'fuerza_g' => 'nullable|numeric',
                'accel_x' => 'nullable|numeric',
                'accel_y' => 'nullable|numeric',
                'accel_z' => 'nullable|numeric',
                'humedad' => 'nullable|numeric',
                'distancia' => 'nullable|numeric',
                'luz' => 'nullable|numeric'
            ]);

            // 🔍 LOG: Registrar en el archivo de Laravel para depuración
            Log::info('📡 Petición recibida en /alerta-iot', $datos);

            // Buscar el paciente
            $paciente = $this->buscarPaciente($datos['paciente_id']);

            if (!$paciente) {
                return response()->json([
                    'success' => false,
                    'error' => 'Paciente no encontrado',
                    'dni_buscado' => $datos['paciente_id']
                ], 404);
            }

            // Evaluar si es una emergencia
            $esEmergencia = false;
            $motivo = [];

            // Verificar botón SOS
            if (isset($datos['sos']) && $datos['sos'] === true) {
                $esEmergencia = true;
                $motivo[] = 'Botón SOS presionado';
            }

            // Verificar caída
            if (isset($datos['caida']) && $datos['caida'] === true) {
                $esEmergencia = true;
                $motivo[] = 'Detección de caída';
            }

            // Verificar pulso anómalo
            if (isset($datos['pulso']) && ($datos['pulso'] > 120 || $datos['pulso'] < 50)) {
                $esEmergencia = true;
                $motivo[] = 'Pulso anómalo: ' . $datos['pulso'] . ' bpm';
            }

            // Verificar oxígeno bajo
            if (isset($datos['oxigeno']) && $datos['oxigeno'] < 90) {
                $esEmergencia = true;
                $motivo[] = 'Oxígeno bajo: ' . $datos['oxigeno'] . '%';
            }

            // Verificar tipo de alerta
            if (isset($datos['tipo_alerta']) && in_array($datos['tipo_alerta'], ['caida', 'panico', 'sos', 'emergencia'])) {
                $esEmergencia = true;
                if (empty($motivo)) {
                    $motivo[] = 'Alerta tipo: ' . $datos['tipo_alerta'];
                }
            }

            // Verificar fuerza G (impacto)
            if (isset($datos['fuerza_g']) && $datos['fuerza_g'] > 2.5) {
                $esEmergencia = true;
                if (!in_array('Detección de caída', $motivo)) {
                    $motivo[] = 'Impacto detectado (fuerza G: ' . $datos['fuerza_g'] . 'g)';
                }
            }

            // Registrar en activity_logs (usando columnas reales de la tabla)
            ActivityLog::create([
                'user_id' => null,
                'accion' => $esEmergencia ? 'EMERGENCIA_IOT' : 'LECTURA_SENSOR',
                'modulo' => 'IoT',
                'descripcion' => json_encode([
                    'paciente_id' => $paciente->id,
                    'paciente_nombre' => $paciente->nombres . ' ' . $paciente->apellidos,
                    'datos' => $datos,
                    'motivo_emergencia' => $motivo,
                    'tipo_alerta' => $datos['tipo_alerta'] ?? null,
                    'fuerza_g' => $datos['fuerza_g'] ?? null,
                    'fuente' => 'ESP32',
                    'ip' => $request->ip(),
                    'timestamp' => now()->toISOString()
                ]),
            ]);

            // Si es emergencia, notificar y crear visita
            if ($esEmergencia) {
                $voluntarioUser = Voluntario::with('user')->first()?->user ?? User::first();
                $visita = null;

                if ($voluntarioUser) {
                    $visita = Visita::create([
                        'adulto_id' => $paciente->id,
                        'voluntario_id' => $voluntarioUser->id,
                        'fecha_visita' => now(),
                        'tipo_visita' => 'Atención médica',
                        'estado_emocional' => 'Ansioso',
                        'estado_fisico' => 'Crítico',
                        'observaciones' => 'Emergencia IoT: ' . implode(', ', $motivo),
                        'emergencia' => true,
                    ]);

                    $usuariosNotificar = User::whereIn('role', [
                        User::ROLES['SUPER_ADMIN'],
                        User::ROLES['ADMIN_GORE'],
                        User::ROLES['ADMIN_HOSPITAL'],
                        User::ROLES['MEDICO'],
                        User::ROLES['VOLUNTARIO'],
                    ])->get();

                    if ($usuariosNotificar->isNotEmpty()) {
                        Notification::send($usuariosNotificar, new NuevaEmergencia($visita));
                    }
                }

                return response()->json([
                    'success' => true,
                    'status' => 'emergencia',
                    'mensaje' => 'Alerta de emergencia registrada',
                    'motivos' => $motivo,
                    'paciente' => $paciente->nombres . ' ' . $paciente->apellidos,
                    'visita_id' => $visita?->id
                ], 201);
            }

            // Si no es emergencia, solo registrar lectura
            return response()->json([
                'success' => true,
                'status' => 'ok',
                'mensaje' => 'Lectura registrada exitosamente',
                'paciente' => $paciente->nombres . ' ' . $paciente->apellidos,
                'data_recibida' => $datos
            ], 200);

        } catch (\Exception $e) {
            Log::error('❌ Error en recibirAlerta: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    /**
     * Recibir datos de sensores del dispositivo IoT
     */
    public function recibirDatosSensores(Request $request)
    {
        try {
            $request->validate([
                'paciente_id' => 'required|string',
                'temperatura' => 'nullable|numeric',
                'humedad' => 'nullable|numeric',
                'distancia' => 'nullable|numeric',
                'luz' => 'nullable|numeric',
                'fuerza_g' => 'nullable|numeric',
                'accel_x' => 'nullable|numeric',
                'accel_y' => 'nullable|numeric',
                'accel_z' => 'nullable|numeric'
            ]);
            
            // Buscar el paciente por DNI, dispositivo_id o ID
            $paciente = $this->buscarPaciente($request->paciente_id);
            
            if (!$paciente) {
                return response()->json(['error' => 'Paciente no encontrado'], 404);
            }
            
            // Actualizar los datos del paciente
            $paciente->ultima_lectura_iot = [
                'temperatura' => $request->temperatura,
                'humedad' => $request->humedad,
                'distancia' => $request->distancia,
                'luz' => $request->luz,
                'fuerza_g' => $request->fuerza_g,
                'acelerometro' => [
                    'x' => $request->accel_x,
                    'y' => $request->accel_y,
                    'z' => $request->accel_z
                ],
                'timestamp' => now()->toISOString()
            ];
            $paciente->ultimo_contacto_iot = now();
            $paciente->save();
            
            // Registrar en activity_logs
            ActivityLog::create([
                'user_id' => null,
                'accion' => 'LECTURA_SENSORES',
                'modulo' => 'IoT',
                'descripcion' => json_encode([
                    'paciente_id' => $paciente->id,
                    'paciente' => $paciente->nombres . ' ' . $paciente->apellidos,
                    'sensores' => $request->all()
                ])
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Datos recibidos correctamente'
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Error en recibirDatosSensores: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener últimas alertas
     */
    public function ultimasAlertas()
    {
        $alertas = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function($log) {
                $detalles = json_decode($log->descripcion, true);
                $paciente = AdultoMayor::find($detalles['paciente_id'] ?? null);
                
                return [
                    'id' => $log->id,
                    'tipo_alerta' => $detalles['tipo_alerta'] ?? ($detalles['datos']['sos'] ?? false ? 'SOS' : ($detalles['datos']['caida'] ?? false ? 'CAÍDA' : 'SENSOR')),
                    'fuerza_g' => $detalles['fuerza_g'] ?? $detalles['datos']['fuerza_g'] ?? 0,
                    'paciente' => $paciente ? $paciente->nombres . ' ' . $paciente->apellidos : 'Desconocido',
                    'timestamp' => $log->created_at
                ];
            });
        
        return response()->json($alertas);
    }

    /**
     * Resumen IoT
     */
    public function resumenIoT()
    {
        $hoy = now()->startOfDay();
        
        return response()->json([
            'dispositivos_activos' => AdultoMayor::where('alertas_activas', true)->count(),
            'alertas_hoy' => ActivityLog::where('accion', 'EMERGENCIA_IOT')
                ->where('created_at', '>=', $hoy)->count(),
            'pacientes_riesgo' => AdultoMayor::where('nivel_riesgo', 'Alto')->count(),
            'total_pacientes' => AdultoMayor::count()
        ]);
    }

    /**
     * Alertas recientes (con datos completos)
     */
    public function alertasRecientes()
    {
        $alertas = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function($log) {
                $detalles = json_decode($log->descripcion, true) ?: [];
                $datos = $detalles['datos'] ?? [];
                $motivo = $detalles['motivo_emergencia'] ?? [];
                $adulto = isset($detalles['paciente_id']) ? AdultoMayor::find($detalles['paciente_id']) : null;
                
                return [
                    'id' => $log->id,
                    'tipo_alerta' => ($datos['sos'] ?? false) ? 'SOS' : (($datos['caida'] ?? false) ? 'CAÍDA' : ($detalles['tipo_alerta'] ?? 'SENSOR')),
                    'fuerza_g' => $datos['fuerza_g'] ?? $detalles['fuerza_g'] ?? 0,
                    'motivos' => $motivo,
                    'paciente' => $adulto ? $adulto->nombres . ' ' . $adulto->apellidos : ($detalles['paciente_nombre'] ?? 'Desconocido'),
                    'dispositivo_id' => $adulto ? ($adulto->dispositivo_id ?? $adulto->id) : 'N/A',
                    'timestamp' => $log->created_at,
                    'es_nueva' => $log->created_at > now()->subMinutes(1)
                ];
            });
        
        return response()->json($alertas);
    }

    /**
     * Pacientes con dispositivos
     */
    public function pacientesConDispositivos()
    {
        $pacientes = AdultoMayor::visibleTo(auth()->user())
            ->whereNotNull('dispositivo_id')
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json($pacientes);
    }

    /**
     * Estadísticas de alertas (última semana)
     */
    public function estadisticasAlertas()
    {
        $alertasPorDia = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(created_at) as fecha, COUNT(*) as total')
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();
        
        // Obtener todas las alertas para estadísticas adicionales
        $alertas = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->where('created_at', '>=', now()->subDays(7))
            ->get();
        
        // Contar tipos de alertas
        $caidas = 0;
        $sos = 0;
        $detecciones = 0;
        
        foreach ($alertas as $alerta) {
            $detalles = json_decode($alerta->descripcion, true);
            $datos = $detalles['datos'] ?? [];
            
            if (isset($datos['caida']) && $datos['caida'] === true) {
                $caidas++;
            } elseif (isset($datos['sos']) && $datos['sos'] === true) {
                $sos++;
            } elseif (isset($detalles['tipo_alerta']) && $detalles['tipo_alerta'] === 'caida') {
                $caidas++;
            } elseif (isset($detalles['tipo_alerta']) && in_array($detalles['tipo_alerta'], ['panico', 'sos'])) {
                $sos++;
            } else {
                $detecciones++;
            }
        }
        
        // Si no hay categorías específicas, distribuir equitativamente
        if ($caidas == 0 && $sos == 0 && $detecciones > 0) {
            $detecciones = $alertas->count();
        }
        
        $labels = [];
        $valores = [];
        
        for ($i = 6; $i >= 0; $i--) {
            $fecha = now()->subDays($i)->format('Y-m-d');
            $labels[] = now()->subDays($i)->format('d/m');
            $valores[] = $alertasPorDia->firstWhere('fecha', $fecha)->total ?? 0;
        }
        
        return response()->json([
            'labels' => $labels,
            'valores' => $valores,
            'caidas' => $caidas,
            'sos' => $sos,
            'detecciones' => $detecciones,
            'total_semana' => $alertas->count()
        ]);
    }

    /**
     * Ubicaciones de pacientes
     */
    public function ubicacionesPacientes()
    {
        $pacientes = AdultoMayor::visibleTo(auth()->user())
            ->whereNotNull('lat')
            ->whereNotNull('lon')
            ->get(['id', 'nombres', 'apellidos', 'dni', 'lat', 'lon', 'nivel_riesgo', 'direccion']);
        
        return response()->json($pacientes);
    }

    /**
     * Mostrar paciente en vista web
     */
    public function mostrarPaciente($id)
    {
        $paciente = $this->buscarPaciente($id);
        if (!$paciente) {
            abort(404);
        }

        if (auth()->check() && !auth()->user()->canAccessAdult($paciente->id)) {
            abort(403, 'No tienes permiso para ver este paciente.');
        }

        $alertas = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->latest()
            ->take(50)
            ->get()
            ->filter(function ($log) use ($paciente) {
                $detalles = json_decode($log->descripcion, true);
                return isset($detalles['paciente_id']) && (int) $detalles['paciente_id'] === (int) $paciente->id;
            })
            ->take(10)
            ->values();
        
        return view('iot.paciente', compact('paciente', 'alertas'));
    }

    /**
     * Exportar alertas y dispositivos IoT en CSV (compatible con Excel)
     */
    public function exportarExcel()
    {
        $fileName = 'reporte_iot_' . date('Y-m-d_H-i') . '.csv';
        $alertas = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->latest()
            ->limit(500)
            ->get();

        return response()->streamDownload(function () use ($alertas) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, ['ID', 'Fecha', 'Paciente', 'Tipo Alerta', 'Fuerza G', 'Motivos'], ';');

            foreach ($alertas as $alerta) {
                $detalles = json_decode($alerta->descripcion, true) ?: [];
                $datos = $detalles['datos'] ?? [];
                $tipo = ($datos['sos'] ?? false) ? 'SOS' : (($datos['caida'] ?? false) ? 'CAÍDA' : ($detalles['tipo_alerta'] ?? 'SENSOR'));
                fputcsv($file, [
                    $alerta->id,
                    $alerta->created_at?->format('d/m/Y H:i:s'),
                    $detalles['paciente_nombre'] ?? 'Desconocido',
                    $tipo,
                    $datos['fuerza_g'] ?? $detalles['fuerza_g'] ?? 0,
                    implode(', ', $detalles['motivo_emergencia'] ?? []),
                ], ';');
            }
            fclose($file);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Dashboard IoT
     */
    public function dashboard()
    {
        $totalDispositivos = AdultoMayor::whereNotNull('dispositivo_id')->count();
        $alertasHoy = ActivityLog::where('accion', 'EMERGENCIA_IOT')
            ->whereDate('created_at', today())->count();
        $alertasTotales = ActivityLog::where('accion', 'EMERGENCIA_IOT')->count();
        
        return view('dashboard.iot-dashboard', compact('totalDispositivos', 'alertasHoy', 'alertasTotales'));
    }

    /**
     * Datos de sensores en tiempo real (simulación)
     */
    public function datosSensores()
    {
        return response()->json([
            'acelerometro' => ['x' => 0.1, 'y' => 0.2, 'z' => 0.95, 'fuerza' => 1.0],
            'temperatura' => 24.5,
            'humedad' => 55,
            'distancia' => 120,
            'luz' => 450,
            'timestamp' => now()
        ]);
    }

    /**
     * Simular datos del Arduino
     */
    public function simularArduino()
    {
        // Obtener el último registro de activity_logs del ESP32
        $ultimoLog = ActivityLog::where('accion', 'LECTURA_SENSOR')
            ->orWhere('accion', 'LECTURA_SENSORES')
            ->latest()
            ->first();

        if ($ultimoLog) {
            $descripcion = json_decode($ultimoLog->descripcion, true);
            $paciente = AdultoMayor::find($descripcion['paciente_id'] ?? null);

            return response()->json([
                'estado' => 'conectado',
                'ultima_lectura' => $ultimoLog->created_at,
                'sensores' => [
                    'temperatura' => $descripcion['datos']['temperatura'] ?? $descripcion['temperatura'] ?? rand(200, 300) / 10,
                    'humedad' => $descripcion['datos']['humedad'] ?? $descripcion['humedad'] ?? rand(400, 800) / 10,
                    'distancia' => $descripcion['datos']['distancia'] ?? $descripcion['distancia'] ?? rand(10, 150),
                    'luz' => $descripcion['datos']['luz'] ?? $descripcion['luz'] ?? rand(100, 900),
                    'acelerometro' => [
                        'x' => $descripcion['datos']['accel_x'] ?? $descripcion['accel_x'] ?? rand(-100, 100) / 100,
                        'y' => $descripcion['datos']['accel_y'] ?? $descripcion['accel_y'] ?? rand(-100, 100) / 100,
                        'z' => $descripcion['datos']['accel_z'] ?? $descripcion['accel_z'] ?? rand(80, 120) / 100
                    ],
                    'sos' => str_contains($descripcion['datos']['tipo_alerta'] ?? '', 'panico') ? true : false,
                    'impacto' => ($descripcion['datos']['fuerza_g'] ?? 0) > 2.5 ? true : false,
                    'paciente' => $paciente ? $paciente->nombres . ' ' . $paciente->apellidos : null
                ],
                'timestamp' => now()->toISOString()
            ]);
        }

        // Si no hay datos, devolver simulación
        return response()->json([
            'estado' => 'conectado',
            'ultima_lectura' => now(),
            'sensores' => [
                'temperatura' => rand(200, 300) / 10,
                'humedad' => rand(400, 800) / 10,
                'distancia' => rand(10, 150),
                'luz' => rand(100, 900),
                'acelerometro' => [
                    'x' => rand(-100, 100) / 100,
                    'y' => rand(-100, 100) / 100,
                    'z' => rand(80, 120) / 100
                ],
                'sos' => false,
                'impacto' => false
            ],
            'timestamp' => now()->toISOString()
        ]);
    }
    
    /**
     * Obtener los últimos datos reales del ESP32
     */
    public function datosReales()
    {
        try {
            // Buscar el último registro de actividad del ESP32
            $ultimoLog = ActivityLog::where('accion', 'LECTURA_SENSOR')
                ->orWhere('accion', 'LECTURA_SENSORES')
                ->orderBy('created_at', 'desc')
                ->first();

            // Si no hay datos, devolver un estado "sin datos"
            if (!$ultimoLog) {
                return response()->json([
                    'estado' => 'sin_datos',
                    'mensaje' => 'No hay datos del ESP32 aún. Esperando primera conexión...'
                ]);
            }

            // Decodificar la descripción (JSON)
            $descripcion = json_decode($ultimoLog->descripcion, true);

            // Si no se pudo decodificar, usar un arreglo vacío
            if (!is_array($descripcion)) {
                $descripcion = [];
            }

            // Buscar el paciente
            $paciente = null;
            if (isset($descripcion['paciente_id'])) {
                $paciente = AdultoMayor::find($descripcion['paciente_id']);
            }

            // Extraer datos del sensor (con valores por defecto)
            $datos = $descripcion['datos'] ?? $descripcion;

            // Construir respuesta
            return response()->json([
                'estado' => 'conectado',
                'ultima_lectura' => $ultimoLog->created_at,
                'paciente' => $paciente ? $paciente->nombres . ' ' . $paciente->apellidos : 'Desconocido',
                'sensores' => [
                    'temperatura' => isset($datos['temperatura']) ? (float)$datos['temperatura'] : null,
                    'humedad' => isset($datos['humedad']) ? (float)$datos['humedad'] : null,
                    'distancia' => isset($datos['distancia']) ? (int)$datos['distancia'] : null,
                    'luz' => isset($datos['luz']) ? (int)$datos['luz'] : null,
                    'fuerza_g' => isset($datos['fuerza_g']) ? (float)$datos['fuerza_g'] : null,
                    'acelerometro' => [
                        'x' => isset($datos['accel_x']) ? (float)$datos['accel_x'] : 0,
                        'y' => isset($datos['accel_y']) ? (float)$datos['accel_y'] : 0,
                        'z' => isset($datos['accel_z']) ? (float)$datos['accel_z'] : 0
                    ],
                    'sos' => isset($datos['tipo_alerta']) && 
                            in_array($datos['tipo_alerta'], ['panico', 'sos', 'emergencia']) ? true : false,
                    'impacto' => isset($datos['fuerza_g']) && $datos['fuerza_g'] > 2.5 ? true : false
                ],
                'timestamp' => now()->toISOString(),
                'debug' => [  // Esto te ayudará a depurar
                    'log_id' => $ultimoLog->id,
                    'descripcion_original' => $ultimoLog->descripcion
                ]
            ]);

        } catch (\Exception $e) {
            // Registrar el error en el log de Laravel
            Log::error('❌ Error en datosReales: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'estado' => 'error',
                'mensaje' => 'Error al procesar los datos',
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ], 500);
        }
    }
}