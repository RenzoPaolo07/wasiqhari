<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyIotToken
{
    /**
     * Valida el token compartido de dispositivos IoT (ESP32) cuando está configurado
     * o cuando la aplicación se ejecuta en producción.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) config('services.iot.token', '');

        if ($expectedToken === '') {
            if (app()->environment('production')) {
                return response()->json([
                    'success' => false,
                    'error' => 'IOT_DEVICE_TOKEN no configurado en el servidor.',
                ], 503);
            }

            return $next($request);
        }

        $providedToken = (string) (
            $request->header('X-IOT-TOKEN')
            ?? $request->bearerToken()
            ?? $request->input('iot_token', '')
        );

        if ($providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'success' => false,
                'error' => 'Dispositivo IoT no autorizado.',
            ], 401);
        }

        return $next($request);
    }
}
