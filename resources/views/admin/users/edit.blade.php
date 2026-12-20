@extends('layouts.dashboard')

@section('title', 'Editar Usuario - WasiQhari')

@section('content')
@php($page = 'users')
<div class="dashboard-container">
    <div class="dashboard-header">
        <div class="header-content">
            <h1>Editar Usuario</h1>
            <p>Actualiza la información y permisos de {{ $user->name }}.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('admin.users') }}" class="btn btn-secondary">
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
            <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label">Nombre Completo *</label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo Electrónico *</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="mb-3">
                    <label for="role" class="form-label">Rol *</label>
                    <select id="role" name="role" class="form-control" required>
                        @foreach(\App\Models\User::ROLES as $roleValue)
                            <option value="{{ $roleValue }}" {{ old('role', $user->role) === $roleValue ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $roleValue)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="distrito" class="form-label">Distrito</label>
                    <input type="text" id="distrito" name="distrito" class="form-control" value="{{ old('distrito', $user->distrito) }}" placeholder="Ej: Cusco, Wanchaq...">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
