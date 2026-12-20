@extends('layouts.dashboard')

@section('title', 'Gestión de Usuarios - WasiQhari')

@section('content')
@php($page = 'users')
<div class="dashboard-container">
    <div class="dashboard-header">
        <div class="header-content">
            <h1>Gestión de Usuarios</h1>
            <p>Administra cuentas, roles y distritos de operación del sistema.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="content-card">
        <div class="card-header">
            <h3>Usuarios Registrados ({{ $users->count() }})</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Distrito</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>{{ $user->id }}</td>
                                <td><strong>{{ $user->name }}</strong></td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    <span class="badge bg-{{ $user->getRoleColor() }}">
                                        <i class="fas {{ $user->getRoleIcon() }}"></i> {{ $user->getRoleName() }}
                                    </span>
                                </td>
                                <td>{{ $user->distrito ?? 'No asignado' }}</td>
                                <td style="display:flex; gap:8px;">
                                    <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('¿Eliminar este usuario?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center">No hay usuarios registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
