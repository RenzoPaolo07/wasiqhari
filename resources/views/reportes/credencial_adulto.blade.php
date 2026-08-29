<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credencial - {{ $adulto->nombres }} {{ $adulto->apellidos }}</title>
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
            border: 2px solid #2c3e50;
        }
        .header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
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
            background: #3498db;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            border: 4px solid #2c3e50;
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
        .qr-code {
            margin: 15px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .qr-code img {
            max-width: 100px;
        }
        .footer {
            background: #2c3e50;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 11px;
        }
        .footer .wasiqhari {
            font-size: 16px;
            font-weight: bold;
            color: #3498db;
        }
        .badge-riesgo {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-riesgo.alto { background: #e74c3c; color: white; }
        .badge-riesgo.medio { background: #f39c12; color: white; }
        .badge-riesgo.bajo { background: #27ae60; color: white; }
        .badge-riesgo.muy-bajo { background: #2ecc71; color: white; }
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
            <div class="subtitle">"Cuidando a nuestros adultos mayores"</div>
        </div>
        
        <div class="body">
            <div class="avatar">
                {{ strtoupper(substr($adulto->nombres ?? 'A', 0, 1)) }}{{ strtoupper(substr($adulto->apellidos ?? 'M', 0, 1)) }}
            </div>
            
            <h2>{{ $adulto->nombres }} {{ $adulto->apellidos }}</h2>
            
            <div class="info">
                <div class="info-item">
                    <span class="label">DNI</span>
                    <span class="value">{{ $adulto->dni ?? 'No registrado' }}</span>
                </div>
                <div class="info-item">
                    <span class="label">Edad</span>
                    <span class="value">{{ $adulto->edad ?? 'No registrada' }} años</span>
                </div>
                <div class="info-item">
                    <span class="label">Distrito</span>
                    <span class="value">{{ ucfirst($adulto->distrito ?? 'No registrado') }}</span>
                </div>
                <div class="info-item">
                    <span class="label">Nivel de Riesgo</span>
                    <span class="value">
                        <span class="badge-riesgo {{ strtolower($adulto->nivel_riesgo ?? 'bajo') }}">
                            {{ $adulto->nivel_riesgo ?? 'Bajo' }}
                        </span>
                    </span>
                </div>
                <div class="info-item">
                    <span class="label">Teléfono</span>
                    <span class="value">{{ $adulto->telefono ?? 'No registrado' }}</span>
                </div>
            </div>
            
            <div class="qr-code">
                <div style="font-size: 12px; color: #555; margin-bottom: 5px;">
                    <i class="fas fa-qrcode"></i> Escanea para más información
                </div>
                <div style="background: white; padding: 10px; display: inline-block; border-radius: 5px;">
                    {{-- Aquí puedes poner un código QR si lo deseas --}}
                    <div style="width: 80px; height: 80px; background: #ddd; margin: 0 auto;"></div>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <div class="wasiqhari">🌟 WasiQhari 🌟</div>
            <div style="margin-top: 5px; font-size: 10px; opacity: 0.7;">
                <i class="fas fa-heart" style="color: #e74c3c;"></i> 
                Cuidando con amor a nuestros adultos mayores
            </div>
            <div style="margin-top: 5px; font-size: 9px; opacity: 0.5;">
                {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>
    
    <div style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 30px; background: #2c3e50; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px;">
            🖨️ Imprimir Credencial
        </button>
        <button onclick="window.close()" style="padding: 10px 30px; background: #95a5a6; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; margin-left: 10px;">
            ✖ Cerrar
        </button>
    </div>
</body>
</html>