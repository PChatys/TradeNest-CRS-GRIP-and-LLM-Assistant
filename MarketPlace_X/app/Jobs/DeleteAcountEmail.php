<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccountDeletionNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class DeleteAcountEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $name;
    protected $surname;
    protected $email;
    protected $creationDate;

    /**
     * Tworzy nowe zadanie.
     *
     * @param string $name
     * @param string $surname
     * @param string $email
     * @param string $creationDate
     */
    public function __construct($name, $surname, $email, $creationDate)
    {
        $this->name = $name;
        $this->surname = $surname;
        $this->email = $email;
        $this->creationDate = $creationDate;
    }

    /**
     * Wykonuje zadanie.
     *
     * @return void
     */
    public function handle()
    {
        // Wysyłanie e-maila
        Mail::to($this->email)->send(new AccountDeletionNotification(
            $this->name, 
            $this->surname, 
            $this->email, 
            $this->creationDate
        ));
    }
}
