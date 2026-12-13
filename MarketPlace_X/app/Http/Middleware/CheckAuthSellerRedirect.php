<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Seller;

class CheckAuthSellerRedirect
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
        // Check if the user is authenticated
        if (!Auth::check()) {
            return $this->generateErrorResponse(
                403, 
                'Odmowa dostępu', 
                'Nie masz uprawnień do dostępu do tego zasobu. Musisz być zalogowany.'
            );
        }

       
        $userId = Auth::id();

        // Check if the user is a seller
        if (!Seller::where('user_id', $userId)->exists()) {
            return $this->generateErrorResponse(
                404,
                'Odmowa dostępu do zasobu',
                'Nie masz uprawnień do dostępu do tego zasobu.'
            );
        }
        //If the user is authenticated and is a seller, continue with the request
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
