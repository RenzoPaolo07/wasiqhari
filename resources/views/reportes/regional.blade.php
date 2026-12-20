@extends('layouts.dashboard')

@section('title', 'Reporte Regional - WasiQhari')

@section('content')
@php($page = 'regional')
<div class="dashboard-container">
    <div class="dashboard-header">
        <div class="header-content">
            <h1>Reporte Regional por Distrito</h1>
            <p>Consolidado regional de adultos mayores y niveles de riesgo.</p>
        </div>
    </div>

    <div class="stats-grid mb-4">
        <div class="stat-card">
            <div class="stat-info">
                <h3>{{ $estadisticas['total_adultos'] ?? 0 }}</h3>
                <p>Total Beneficiarios</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>{{ $estadisticas['adultos_alto_riesgo'] ?? 0 }}</h3>
                <p>Casos Riesgo Alto</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>{{ $estadisticas['voluntarios_activos'] ?? 0 }}</h3>
                <p>Voluntarios Activos</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>{{ $estadisticas['visitas_mes'] ?? 0 }}</h3>
                <p>Visitas este Mes</p>
            </div>
        </div>
    </div>

    <div class="content-card">
        <div class="card-header">
            <h3>Distribución por Distrito</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Distrito</th>
                            <th>Total Adultos</th>
                            <th>Riesgo Alto</th>
                            <th>Riesgo Medio</th>
                            <th>Riesgo Bajo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($distritos as $d)
                            <tr>
                                <td><strong>{{ $d->distrito }}</strong></td>
                                <td>{{ $d->total_adultos }}</td>
                                <td><span class="badge bg-danger">{{ $d->alto_riesgo }}</span></td>
                                <td><span class="badge bg-warning text-dark">{{ $d->medio_riesgo }}</span></td>
                                <td><span class="badge bg-success">{{ $d->bajo_riesgo }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">Sin datos regionales registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
