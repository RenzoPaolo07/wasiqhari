@extends('layouts.dashboard')

@section('title', $title ?? 'Registrar Visita')

@section('content')
<div class="dashboard-container">
    <div class="dashboard-header">
        <div class="header-content">
            <h1>Registrar Nueva Visita</h1>
            <p>Completa los datos de la visita domiciliaria.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('visitas') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="content-card">
        <div class="card-body">
            <form action="{{ route('visitas.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Adulto Mayor *</label>
                        <select name="adulto_id" class="form-control" required>
                            <option value="">Selecciona...</option>
                            @foreach($adultos as $adulto)
                                <option value="{{ $adulto->id }}" {{ old('adulto_id') == $adulto->id ? 'selected' : '' }}>
                                    {{ $adulto->nombres }} {{ $adulto->apellidos }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Voluntario *</label>
                        <select name="voluntario_id" class="form-control" required>
                            <option value="">Selecciona...</option>
                            @foreach($voluntarios as $voluntario)
                                <option value="{{ $voluntario->id }}" {{ old('voluntario_id') == $voluntario->id ? 'selected' : '' }}>
                                    {{ $voluntario->user->name ?? 'Voluntario #' . $voluntario->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha y Hora *</label>
                        <input type="datetime-local" name="fecha_visita" class="form-control" value="{{ old('fecha_visita', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tipo de Visita</label>
                        <select name="tipo_visita" class="form-control">
                            @foreach(['Acompañamiento', 'Entrega de alimentos', 'Atención médica', 'Apoyo emocional', 'Otro'] as $tipo)
                                <option value="{{ $tipo }}" {{ old('tipo_visita') === $tipo ? 'selected' : '' }}>{{ $tipo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Emergencia</label>
                        <select name="emergencia" class="form-control">
                            <option value="0" {{ old('emergencia') == '0' ? 'selected' : '' }}>No</option>
                            <option value="1" {{ old('emergencia') == '1' ? 'selected' : '' }}>Sí</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Estado Físico</label>
                        <select name="estado_fisico" class="form-control">
                            @foreach(['Bueno', 'Regular', 'Malo', 'Crítico'] as $estado)
                                <option value="{{ $estado }}" {{ old('estado_fisico', 'Regular') === $estado ? 'selected' : '' }}>{{ $estado }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Estado Emocional</label>
                        <select name="estado_emocional" class="form-control">
                            @foreach(['Estable', 'Triste', 'Ansioso', 'Eufórico', 'Deprimido'] as $emocion)
                                <option value="{{ $emocion }}" {{ old('estado_emocional', 'Estable') === $emocion ? 'selected' : '' }}>{{ $emocion }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" rows="3" class="form-control">{{ old('observaciones') }}</textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Visita
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
