<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckGameMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!MaintenanceService::isEnabled()) {
            return $next($request);
        }

        // Always allow GM/Admin, login/logout, APK game routes, and static info/download
        if (
            Auth::check() && Auth::user()->isAdmin()
        ) {
            return $next($request);
        }

        if (
            $request->is('login', 'logout', 'admin*', 'game*', '*/game*', 'app_update*', 'gamedata*', 'ninja*', 'heroes*')
        ) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'maintenance' => true,
                'message' => MaintenanceService::getMessage(),
            ], 503);
        }

        return response()->view('maintenance', [
            'maintenanceMessage' => MaintenanceService::getMessage(),
            'maintenanceState' => MaintenanceService::getState(),
        ], 503);
    }
}

