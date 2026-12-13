<?php
namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as BaseVerifier;

class VerifyCsrfToken extends BaseVerifier
{
    protected $except = [
        'payment/notify', // Dodaj wyjątek dla trasy /payment/notify
    ];

    public function handle($request, \Closure $next)
    {
        // Sprawdź, czy sesja powinna być pominięta w przypadku powiadomienia
        if ($request->is('payment/notify')) {
            // Dodaj logikę do usunięcia sesji lub wyłączenia CSRF dla tej trasy
        }

        return parent::handle($request, $next);
    }
}