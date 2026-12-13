<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AccountDeletionNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $name;
    public $surname;
    public $email;
    public $creationDate;

    /**
     * Tworzy nową wiadomość e-mail.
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
     * Buduje wiadomość e-mail.
     *
     * @return \Illuminate\Mail\Mailable
     */
    public function build()
    {
        return $this->view('emails.account_deletion')
                    ->subject('Twoje konto zostało usunięte');
    }
}
