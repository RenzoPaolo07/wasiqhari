<?php
// app/Models/User.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';
    
    /**
     * ROLES DISPONIBLES EN EL SISTEMA
     */
    const ROLES = [
        'SUPER_ADMIN' => 'super_admin',
        'ADMIN_GORE' => 'admin_gore',
        'ADMIN_HOSPITAL' => 'admin_hospital',
        'MEDICO' => 'medico',
        'TRABAJADORA_SOCIAL' => 'trabajadora_social',
        'RESPONSABLE_CIAN' => 'responsable_cian',
        'VOLUNTARIO' => 'voluntario',
        'USUARIO' => 'usuario',
    ];

    /**
     * NIVELES DE ACCESO (mayor número = mayor acceso)
     */
    const ROLE_LEVELS = [
        'super_admin' => 100,
        'admin_gore' => 80,
        'admin_hospital' => 70,
        'medico' => 60,
        'trabajadora_social' => 50,
        'responsable_cian' => 40,
        'voluntario' => 30,
        'usuario' => 10,
    ];

    /**
     * PERMISOS POR ROL
     */
    const ROLE_PERMISSIONS = [
        'super_admin' => [
            'view_all', 'create', 'edit', 'delete', 'manage_users', 'manage_roles',
            'view_reports', 'manage_districts', 'manage_cian', 'manage_inventory',
            'view_vgi', 'edit_vgi', 'delete_vgi', 'manage_visits', 'manage_adults',
            'manage_volunteers', 'view_audit', 'manage_settings'
        ],
        'admin_gore' => [
            'view_all', 'view_reports', 'manage_districts', 'manage_cian',
            'view_adults', 'view_vgi', 'view_visits', 'view_reports_regional',
            'manage_inventory', 'view_volunteers'
        ],
        'admin_hospital' => [
            'view_patients', 'manage_doctors', 'view_reports',
            'view_vgi', 'edit_vgi', 'view_adults', 'view_visits',
            'manage_inventory_hospital'
        ],
        'medico' => [
            'view_patients', 'edit_patients', 'view_vgi', 'edit_vgi',
            'view_visits', 'create_prescriptions', 'view_adults',
            'view_medical_history', 'edit_medical_history'
        ],
        'trabajadora_social' => [
            'view_adults', 'edit_adults', 'view_visits', 'create_visits',
            'view_vgi', 'edit_socioeconomic', 'manage_family', 'view_reports',
            'create_adults', 'edit_visits'
        ],
        'responsable_cian' => [
            'view_adults', 'view_vgi', 'view_visits', 'create_visits',
            'manage_cases_district', 'view_reports_district',
            'view_adults_district', 'edit_adults_district'
        ],
        'voluntario' => [
            'view_adults', 'report_incidents', 'view_visits',
            'view_basic_info', 'create_incident', 'view_volunteer_dashboard'
        ],
        'usuario' => [
            'view_basic_info', 'view_public_info'
        ]
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
        'distrito',
        'dni',
        'telefono',
        'direccion',
        'foto',
        'fecha_nacimiento',
        'genero'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // ==========================================
    // RELACIONES
    // ==========================================
    
    public function voluntario()
    {
        return $this->hasOne(Voluntario::class, 'user_id');
    }

    public function adultoMayor()
    {
        return $this->hasOne(AdultoMayor::class, 'user_id');
    }

    public function visitas()
    {
        return $this->hasMany(Visita::class, 'voluntario_id');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ==========================================
    // VERIFICACIÓN DE ROLES
    // ==========================================
    
    public function hasRole($role)
    {
        return $this->role === $role;
    }

    public function isSuperAdmin()
    {
        return $this->role === self::ROLES['SUPER_ADMIN'];
    }

    public function isAdminGore()
    {
        return $this->role === self::ROLES['ADMIN_GORE'];
    }

    public function isAdminHospital()
    {
        return $this->role === self::ROLES['ADMIN_HOSPITAL'];
    }

    public function isMedico()
    {
        return $this->role === self::ROLES['MEDICO'];
    }

    public function isTrabajadoraSocial()
    {
        return $this->role === self::ROLES['TRABAJADORA_SOCIAL'];
    }

    public function isResponsableCIAN()
    {
        return $this->role === self::ROLES['RESPONSABLE_CIAN'];
    }

    public function isVoluntario()
    {
        return $this->role === self::ROLES['VOLUNTARIO'];
    }

    public function isUsuario()
    {
        return $this->role === self::ROLES['USUARIO'];
    }

    // ==========================================
    // VERIFICACIÓN DE PERMISOS
    // ==========================================
    
    public function hasPermission($permission)
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        
        $permissions = self::ROLE_PERMISSIONS[$this->role] ?? [];
        return in_array($permission, $permissions);
    }

    public function hasAnyPermission($permissions)
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    public function hasAllPermissions($permissions)
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }

    // ==========================================
    // VERIFICACIÓN DE NIVEL DE ACCESO
    // ==========================================
    
    public function hasAccessLevel($minLevel)
    {
        $currentLevel = self::ROLE_LEVELS[$this->role] ?? 0;
        return $currentLevel >= $minLevel;
    }

    // ==========================================
    // FILTROS Y UTILIDADES
    // ==========================================
    
    public function getDistritoAttribute($value)
    {
        return $value ?? null;
    }

    public function scopeByDistrito($query, $distrito)
    {
        if ($distrito) {
            return $query->where('distrito', $distrito);
        }
        return $query;
    }

    public function scopeByRole($query, $role)
    {
        if ($role) {
            return $query->where('role', $role);
        }
        return $query;
    }

    public function scopeExcludeRole($query, $role)
    {
        if ($role) {
            return $query->where('role', '!=', $role);
        }
        return $query;
    }

    // ==========================================
    // MÉTODOS PARA OBTENER DATOS DEL ROL
    // ==========================================
    
    public function getRoleName()
    {
        $names = [
            'super_admin' => 'Super Administrador',
            'admin_gore' => 'Administrador GORE',
            'admin_hospital' => 'Administrador Hospital',
            'medico' => 'Médico/Geriatra',
            'trabajadora_social' => 'Trabajadora Social',
            'responsable_cian' => 'Responsable CIAN',
            'voluntario' => 'Voluntario',
            'usuario' => 'Usuario',
        ];
        return $names[$this->role] ?? $this->role;
    }

    public function getRoleIcon()
    {
        $icons = [
            'super_admin' => 'fa-crown',
            'admin_gore' => 'fa-building',
            'admin_hospital' => 'fa-hospital',
            'medico' => 'fa-user-md',
            'trabajadora_social' => 'fa-hand-holding-heart',
            'responsable_cian' => 'fa-users-cog',
            'voluntario' => 'fa-hands-helping',
            'usuario' => 'fa-user',
        ];
        return $icons[$this->role] ?? 'fa-user';
    }

    public function getRoleColor()
    {
        $colors = [
            'super_admin' => 'danger',
            'admin_gore' => 'primary',
            'admin_hospital' => 'info',
            'medico' => 'success',
            'trabajadora_social' => 'warning',
            'responsable_cian' => 'secondary',
            'voluntario' => 'info',
            'usuario' => 'secondary',
        ];
        return $colors[$this->role] ?? 'secondary';
    }

    // ==========================================
    // MÉTODOS DE CREACIÓN
    // ==========================================
    
    public function createUser($name, $email, $password, $role, $extraData = [])
    {
        $data = array_merge([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt($password),
            'role' => $role
        ], $extraData);
        
        return $this->create($data);
    }

    public function getUserById($id)
    {
        return $this->select('id', 'name', 'email', 'role', 'created_at', 'distrito', 'dni', 'telefono')
                    ->find($id);
    }

    // ==========================================
    // VERIFICACIÓN SI PUEDE ACCEDER A UN RECURSO
    // ==========================================
    
    public function canAccessAdult($adultId)
    {
        if ($this->isSuperAdmin() || $this->isAdminGore()) {
            return true;
        }

        if ($this->isAdminHospital() || $this->isMedico() || $this->isVoluntario()) {
            return true;
        }

        $adult = AdultoMayor::find($adultId);
        if (!$adult) {
            return false;
        }

        if ($this->isTrabajadoraSocial() || $this->isResponsableCIAN()) {
            return !$this->distrito || strcasecmp((string) $adult->distrito, (string) $this->distrito) === 0;
        }

        if ($this->isUsuario()) {
            return $adult->user_id === null || (int) $adult->user_id === (int) $this->id;
        }

        return false;
    }

    public function canEditAdult($adultId)
    {
        if ($this->isSuperAdmin() || $this->isAdminGore()) {
            return true;
        }

        if ($this->isAdminHospital() || $this->isMedico()) {
            return true;
        }

        if ($this->isTrabajadoraSocial() || $this->isResponsableCIAN()) {
            $adult = AdultoMayor::find($adultId);
            return $adult && (!$this->distrito || strcasecmp((string) $adult->distrito, (string) $this->distrito) === 0);
        }

        return false;
    }

    public function canDeleteAdult($adultId)
    {
        return $this->isSuperAdmin() || $this->isAdminGore();
    }
}