@extends('layouts.dashboard')

@section('title', $title ?? 'Editar Adulto Mayor')

@section('content')
<div class="dashboard-container">
    <div class="dashboard-header">
        <div class="header-content">
            <h1>Editar Adulto Mayor</h1>
            <p>{{ $adulto->nombres }} {{ $adulto->apellidos }}</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('adultos') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <div class="content-card">
        <div class="card-body">
            <form action="{{ route('adultos.update', $adulto->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombres *</label>
                        <input type="text" name="nombres" class="form-control" value="{{ old('nombres', $adulto->nombres) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Apellidos *</label>
                        <input type="text" name="apellidos" class="form-control" value="{{ old('apellidos', $adulto->apellidos) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">DNI</label>
                        <input type="text" name="dni" maxlength="8" class="form-control" value="{{ old('dni', $adulto->dni) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Distrito *</label>
                        <input type="text" name="distrito" class="form-control" value="{{ old('distrito', $adulto->distrito) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Teléfono</label>
                        <input type="text" name="telefono" class="form-control" value="{{ old('telefono', $adulto->telefono) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Dirección</label>
                        <input type="text" name="direccion" class="form-control" value="{{ old('direccion', $adulto->direccion) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Estado de Salud</label>
                        <select name="estado_salud" class="form-control">
                            @foreach(['Bueno', 'Regular', 'Malo', 'Critico'] as $estado)
                                <option value="{{ $estado }}" {{ old('estado_salud', $adulto->estado_salud) === $estado ? 'selected' : '' }}>{{ $estado }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nivel de Riesgo</label>
                        <select name="nivel_riesgo" class="form-control">
                            @foreach(['Bajo', 'Medio', 'Alto'] as $riesgo)
                                <option value="{{ $riesgo }}" {{ old('nivel_riesgo', $adulto->nivel_riesgo) === $riesgo ? 'selected' : '' }}>{{ $riesgo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Observaciones</label>
                        <textarea name="observaciones" rows="3" class="form-control">{{ old('observaciones', $adulto->observaciones) }}</textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Actualizar Datos
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
