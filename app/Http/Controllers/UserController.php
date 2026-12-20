<?php
// app/Http/Controllers/UserController.php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Voluntario;
use App\Models\Visita;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    // Mostrar formulario de login
    public function login()
    {
        return view('user.login', ['title' => 'Iniciar Sesión', 'page' => 'login']);
    }

    // Mostrar formulario de registro
    public function register()
    {
        return view('user.register', ['title' => 'Registrarse', 'page' => 'register']);
    }

    // Procesar registro
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', 'in:voluntario,familiar,organizacion'],
            'phone' => ['nullable', 'string', 'max:20'],
            'terms' => ['required', 'accepted'],
        ], [
            'role.required' => 'Por favor selecciona cómo quieres participar.',
            'role.in' => 'Rol no válido.',
            'terms.required' => 'Debes aceptar los términos y condiciones.',
            'terms.accepted' => 'Debes aceptar los términos y condiciones para registrarte.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Mapear roles públicos a roles del sistema
        $roleMap = [
            'voluntario' => User::ROLES['VOLUNTARIO'],
            'familiar' => User::ROLES['USUARIO'],
            'organizacion' => User::ROLES['RESPONSABLE_CIAN'],
        ];

        // Crear usuario
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $roleMap[$request->role] ?? User::ROLES['USUARIO'],
            'telefono' => $request->phone,
        ]);

        // Si es voluntario, crear registro en tabla voluntarios
        if ($request->role === 'voluntario') {
            Voluntario::create([
                'user_id' => $user->id,
                'telefono' => $request->phone,
                'estado' => 'Activo',
                'disponibilidad' => 'Flexible',
                'fecha_registro' => now()
            ]);
        }

        // Autenticar usuario
        Auth::login($user);

        // Redirigir según rol
        return $this->redirectBasedOnRole($user);
    }

    // Procesar login
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            
            $user = Auth::user();
            
            // Redirigir según rol
            return $this->redirectBasedOnRole($user);
        }

        return back()->withErrors([
            'email' => 'Las credenciales no coinciden con nuestros registros.',
        ])->onlyInput('email');
    }

    // Redirigir según el rol del usuario
    private function redirectBasedOnRole($user)
    {
        $roleRoutes = [
            'super_admin' => ['route' => 'dashboard', 'message' => 'Bienvenido Super Administrador'],
            'admin_gore' => ['route' => 'dashboard', 'message' => 'Bienvenido Administrador GORE'],
            'admin_hospital' => ['route' => 'dashboard', 'message' => 'Bienvenido Administrador Hospital'],
            'medico' => ['route' => 'dashboard', 'message' => 'Bienvenido Médico/Geriatra'],
            'trabajadora_social' => ['route' => 'dashboard', 'message' => 'Bienvenida Trabajadora Social'],
            'responsable_cian' => ['route' => 'dashboard', 'message' => 'Bienvenido Responsable CIAN'],
            'voluntario' => ['route' => 'dashboard', 'message' => 'Bienvenido Voluntario'],
            'usuario' => ['route' => 'dashboard', 'message' => 'Bienvenido a WasiQhari'],
        ];

        $redirect = $roleRoutes[$user->role] ?? ['route' => 'dashboard', 'message' => 'Bienvenido a WasiQhari'];
        
        return redirect()->route($redirect['route'])->with('success', $redirect['message']);
    }

    // Cerrar sesión
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    // Perfil de usuario
    public function profile()
    {
        $user = Auth::user();
        $voluntario = null;
        
        // Variables de Gamificación
        $nivel = 'Novato';
        $puntos = 0;
        $proxNivel = 50;

        if ($user->role === 'voluntario') {
            $voluntario = Voluntario::where('user_id', $user->id)->first();
            
            if ($voluntario) {
                $visitasCount = Visita::where('voluntario_id', $voluntario->id)->count();
                $puntos = $visitasCount * 10;
                
                if ($puntos >= 200) {
                    $nivel = 'Leyenda';
                    $proxNivel = 500;
                } elseif ($puntos >= 100) {
                    $nivel = 'Experto';
                    $proxNivel = 200;
                } elseif ($puntos >= 50) {
                    $nivel = 'Comprometido';
                    $proxNivel = 100;
                } else {
                    $nivel = 'Novato';
                    $proxNivel = 50;
                }
            }
        }

        return view('user.profile', compact('user', 'voluntario', 'nivel', 'puntos', 'proxNivel'));
    }

    // Actualizar perfil
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'telefono' => ['nullable', 'string', 'max:20'],
            'distrito' => ['nullable', 'string', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Actualizar avatar si se sube
        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'telefono' => $request->telefono,
            'distrito' => $request->distrito,
            'direccion' => $request->direccion,
        ]);

        return redirect()->back()
            ->with('success', 'Perfil actualizado exitosamente.');
    }

    // Listar usuarios (solo para admins)
    public function index()
    {
        $users = User::all();
        return view('admin.users.index', compact('users'));
    }

    // Editar usuario (solo para admins)
    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('admin.users.edit', compact('user'));
    }

    // Actualizar usuario (solo para admins)
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $id],
            'role' => ['required', 'string', 'in:' . implode(',', array_values(User::ROLES))],
            'distrito' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'distrito' => $request->distrito,
        ]);

        return redirect()->route('admin.users')
            ->with('success', 'Usuario actualizado exitosamente.');
    }

    // Eliminar usuario (solo para admins)
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        // No permitir eliminar el último super admin
        if ($user->isSuperAdmin() && User::where('role', 'super_admin')->count() <= 1) {
            return redirect()->back()
                ->with('error', 'No se puede eliminar el último Super Administrador.');
        }

        $user->delete();

        return redirect()->route('admin.users')
            ->with('success', 'Usuario eliminado exitosamente.');
    }
}