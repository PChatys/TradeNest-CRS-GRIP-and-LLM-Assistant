<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;


class CheckAuthEmployeeRedirect
{
     /**
     * Obsługuje przychodzące zapytanie.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Sprawdzamy, czy użytkownik jest zalogowany
        if (!Auth::check()) {
            return $this->generateErrorResponse(
                403, 
                'Odmowa dostępu', 
                'Nie masz uprawnień do dostępu do tego zasobu. Musisz być zalogowany.'
            );
        }

        // Pobieramy ID zalogowanego użytkownika
        $userId = Auth::id();

        // Sprawdzamy, czy użytkownik istnieje w tabeli clients
        if (!Employee::where('user_id', $userId)->exists()) {
            return $this->generateErrorResponse(
                404,
                'Odmowa dostępu do zasobu',
                'Nie masz uprawnień do dostępu do tego zasobu.'
            );
        }

        // Jeśli użytkownik jest zalogowany i istnieje w tabeli clients, kontynuujemy zapytanie
        return $next($request);
    }

    /**
     * Generuje jednolitą odpowiedź błędu.
     *
     * @param  int  $code
     * @param  string  $message
     * @param  string  $details
     * @return \Illuminate\Http\JsonResponse
     */
    protected function generateErrorResponse(int $code, string $message, string $details)
    {
        return response()->json([
            'status' => 'error',
            'code' => $code,
            'message' => $message,
            'details' => $details,
        ], $code);
    }
}
