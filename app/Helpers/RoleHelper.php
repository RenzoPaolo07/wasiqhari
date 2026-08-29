<?php
// app/Helpers/RoleHelper.php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;

class RoleHelper
{
    public static function userHasRole($role)
    {
        if (!Auth::check()) return false;
        return Auth::user()->hasRole($role);
    }

    public static function userHasPermission($permission)
    {
        if (!Auth::check()) return false;
        return Auth::user()->hasPermission($permission);
    }

    public static function userCanAccessAdult($adultId)
    {
        if (!Auth::check()) return false;
        return Auth::user()->canAccessAdult($adultId);
    }

    public static function userCanEditAdult($adultId)
    {
        if (!Auth::check()) return false;
        return Auth::user()->canEditAdult($adultId);
    }

    public static function userCanDeleteAdult($adultId)
    {
        if (!Auth::check()) return false;
        return Auth::user()->canDeleteAdult($adultId);
    }

    public static function getCurrentUserRole()
    {
        if (!Auth::check()) return null;
        return Auth::user()->role;
    }

    public static function getRoleName()
    {
        if (!Auth::check()) return null;
        return Auth::user()->getRoleName();
    }

    public static function getRoleIcon()
    {
        if (!Auth::check()) return null;
        return Auth::user()->getRoleIcon();
    }

    public static function getRoleColor()
    {
        if (!Auth::check()) return null;
        return Auth::user()->getRoleColor();
    }

    public static function isSuperAdmin()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isSuperAdmin();
    }

    public static function isAdminGore()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isAdminGore();
    }

    public static function isAdminHospital()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isAdminHospital();
    }

    public static function isMedico()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isMedico();
    }

    public static function isTrabajadoraSocial()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isTrabajadoraSocial();
    }

    public static function isResponsableCIAN()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isResponsableCIAN();
    }

    public static function isVoluntario()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isVoluntario();
    }

    public static function isUsuario()
    {
        if (!Auth::check()) return false;
        return Auth::user()->isUsuario();
    }
}