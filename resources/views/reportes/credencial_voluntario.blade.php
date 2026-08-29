{{-- resources/views/reportes/credencial_voluntario.blade.php --}}

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credencial - {{ $voluntario->user->name ?? 'Voluntario' }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f0f2f5;
        }
        .credencial {
            max-width: 400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            border: 2px solid #27ae60;
        }
        .header {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            letter-spacing: 2px;
        }
        .header .subtitle {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 5px;
        }
        .body {
            padding: 20px;
            text-align: center;
        }
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #27ae60;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            border: 4px solid #1a6d3b;
        }
        .info {
            text-align: left;
            margin: 15px 0;
        }
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .info-item .label {
            font-weight: bold;
            color: #555;
            font-size: 12px;
        }
        .info-item .value {
            color: #2c3e50;
            font-size: 14px;
        }
        .badge-estado {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-estado.activo { background: #27ae60; color: white; }
        .badge-estado.inactivo { background: #e74c3c; color: white; }
        .badge-estado.pendiente { background: #f39c12; color: white; }
        .footer {
            background: #27ae60;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 11px;
        }
        .footer .wasiqhari {
            font-size: 16px;
            font-weight: bold;
        }
        @media print {
            body { background: white; padding: 0; }
            .credencial { box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>
<body>
    <div class="credencial">
        <div class="header">
            <h1>WASI QHARI</h1>
            <div class="subtitle">"Voluntario - Solidaridad en Acción"</div>
        </div>
        
        <div class="body">
            <div class="avatar">
                {{ strtoupper(substr($voluntario->user->name ?? 'V', 0, 1)) }}
            </div>
            
            <h2>{{ $voluntario->user->name ?? 'Voluntario' }}</h2>
            
            <div class="info">
                <div class="info-item">
                    <span class="label">Email</span>
                    <span class="value">{{ $voluntario->user->email ?? 'No registrado' }}</span>
                </div>
                <div class="info-item">
                    <span class="label">Teléfono</span>
                    <span class="value">{{ $voluntario->telefono ?? 'No registrado' }}</span>
                </div>
                <div class="info-item">
                    <span class="label">Distrito</span>
                    <span class="value">{{ ucfirst($voluntario->user->distrito ?? 'No registrado') }}</span>
                </div>
                <div class="info-item">
                    <span class="label">Estado</span>
                    <span class="value">
                        <span class="badge-estado {{ strtolower($voluntario->estado ?? 'activo') }}">
                            {{ $voluntario->estado ?? 'Activo' }}
                        </span>
                    </span>
                </div>
                <div class="info-item">
                    <span class="label">Disponibilidad</span>
                    <span class="value">{{ $voluntario->disponibilidad ?? 'Flexible' }}</span>
                </div>
                <div class="info-item">
                    <span class="label">Fecha Registro</span>
                    <span class="value">{{ $voluntario->fecha_registro ? $voluntario->fecha_registro->format('d/m/Y') : 'No registrada' }}</span>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <div class="wasiqhari">🌟 WasiQhari 🌟</div>
            <div style="margin-top: 5px; font-size: 10px; opacity: 0.7;">
                <i class="fas fa-hands-helping" style="color: #f1c40f;"></i> 
                Gracias por tu servicio voluntario
            </div>
            <div style="margin-top: 5px; font-size: 9px; opacity: 0.5;">
                {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 30px; background: #27ae60; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">
            🖨️ Imprimir Credencial
        </button>
        <button onclick="window.close()" style="padding: 10px 30px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin-left: 10px;">
            ✖ Cerrar
        </button>
    </div>
</body>
</html>