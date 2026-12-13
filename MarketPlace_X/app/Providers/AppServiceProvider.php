<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use OpenPayU_Configuration;
use Illuminate\Support\Facades\Artisan;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new MailMessage)
                ->subject('Potwierdź Adres E-mail')
                ->line('Kliknij w przycisk aby dokonać poprawnej weryfikacji konta')
                ->action('Weryfkuj adres', $url);
        });


        OpenPayU_Configuration::setEnvironment(config('payu.environment')); // sandbox lub secure
        OpenPayU_Configuration::setMerchantPosId(config('payu.pos_id'));
        OpenPayU_Configuration::setSignatureKey(config('payu.md5'));
        OpenPayU_Configuration::setOauthClientId(config('payu.client_id'));
        OpenPayU_Configuration::setOauthClientSecret(config('payu.client_secret'));

    }

    
}
