<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Estadísticas Generales - WasiQhari</title>
    <style>
        body { font-family: sans-serif; padding: 20px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #e74c3c; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #e74c3c; }
        .header p { margin: 5px 0; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .btn-print { background: #e74c3c; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 14px; margin-bottom: 20px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <button onclick="window.print()" class="btn-print no-print">🖨️ Imprimir / Guardar como PDF</button>

    <div class="header">
        <h1>WasiQhari - Reporte Estadístico</h1>
        <p>Fecha de emisión: {{ $fecha }} | Generado por: {{ $usuario }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Indicador</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Total de Adultos Mayores</td><td>{{ $estadisticas['total_adultos'] ?? 0 }}</td></tr>
            <tr><td>Adultos en Riesgo Alto</td><td>{{ $estadisticas['adultos_alto_riesgo'] ?? 0 }}</td></tr>
            <tr><td>Total de Voluntarios</td><td>{{ $estadisticas['total_voluntarios'] ?? 0 }}</td></tr>
            <tr><td>Voluntarios Activos</td><td>{{ $estadisticas['voluntarios_activos'] ?? 0 }}</td></tr>
            <tr><td>Total de Visitas</td><td>{{ $estadisticas['total_visitas'] ?? 0 }}</td></tr>
            <tr><td>Visitas este Mes</td><td>{{ $estadisticas['visitas_mes'] ?? 0 }}</td></tr>
            <tr><td>Visitas esta Semana</td><td>{{ $estadisticas['visitas_semana'] ?? 0 }}</td></tr>
            <tr><td>Emergencias este Mes</td><td>{{ $estadisticas['emergencias_mes'] ?? 0 }}</td></tr>
        </tbody>
    </table>
</body>
</html>
