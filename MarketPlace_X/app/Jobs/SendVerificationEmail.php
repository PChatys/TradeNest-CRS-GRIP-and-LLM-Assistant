<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;
use App\Mail\AccountVerificationReminder;
use App\Models\User;

class SendVerificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;

    /**
     * Tworzy nowe zadanie.
     *
     * @param User $user
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Wykonuje zadanie.
     *
     * @return void
     */
    public function handle()
    {
        // Generowanie linku weryfikacyjnego
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify', // Nazwa trasy do weryfikacji e-maila
            Carbon::now()->addMinutes(config('auth.verification.expire', 60)), // Czas ważności linku z konfiguracji
            [
                'id' => $this->user->getKey(),
                'hash' => sha1($this->user->getEmailForVerification()),
            ]
        );

        // Pobieranie informacji o użytkowniku i jego profilu (klient/sprzedawca)
        $userInformation = $this->user->loadMissing(['client', 'seller' , 'employee']);
        $userProfile = $userInformation->client ?? $userInformation->seller ?? $userInformation->employee;

        if (!$userProfile) {
            logger('Nie znaleziono profilu użytkownika dla ID: ' . $this->user->id);
            return;
        }

        // Przygotowanie danych do e-maila
        $name = $userProfile->name;
        $surname = $userProfile->surname;
        $creationDate = $this->user->created_at->format('Y-m-d');
        $deletionDeadline = $this->user->created_at->addDays(3); 
        $daysUntilDeletion = round(max(0, Carbon::now()->diffInDays($deletionDeadline, false))); 

        // // Logowanie informacji o wysyłce
        // logger('Wysyłanie przypomnienia o weryfikacji konta do: ' . $this->user->email);
        // logger('Szczegóły: ' . json_encode([
        //     'name' => $name,
        //     'surname' => $surname,
        //     'creation_date' => $creationDate,
        //     'days_until_deletion' => $daysUntilDeletion,
        //     'verification_url' => $verificationUrl,
        // ]));

        // Wysyłanie e-maila
        Mail::to($this->user->email)->send(
            new AccountVerificationReminder(
                $name,
                $surname,
                $creationDate,
                $daysUntilDeletion,
                $verificationUrl
            )
        );
    }
}
