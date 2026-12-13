<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Seller;

class CheckAuthEmployee_AND_SellerRedirect
{
    /**
     * Handles an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Checking if the user is authenticated
        if (!Auth::check()) {
            return $this->generateErrorResponse(
                403, 
                'Odmowa dostępu', 
                'Nie masz uprawnień do dostępu do tego zasobu. Musisz być zalogowany.'
            );
        }

        $userId = Auth::id();

        // Check if the user is a seller or an employee
        $isSeller = Seller::where('user_id', $userId)->exists();
        $isEmployee = Employee::where('user_id', $userId)->exists();

        if (!$isSeller && !$isEmployee) {
            return $this->generateErrorResponse(
                404,
                'Odmowa dostępu do zasobu',
                'Nie masz uprawnień do dostępu do tego zasobu. Musisz być sprzedawcą lub pracownikiem.'
            );
        }

        // If the user is authenticated and is a seller or an employee, continue with the request
        return $next($request);
    }

    /**
     * Generates a uniform error response.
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
