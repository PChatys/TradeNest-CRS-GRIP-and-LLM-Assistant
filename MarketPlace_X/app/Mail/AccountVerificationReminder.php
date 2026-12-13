<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AccountVerificationReminder extends Mailable
{
    use Queueable, SerializesModels;

    public $name;
    public $surname;
    public $creationDate;
    public $daysUntilDeletion;
    public $verificationUrl;

    /**
     * Create a new message instance.
     *
     * @param string $name
     * @param string $surname
     * @param string $creationDate
     * @param int $daysUntilDeletion
     * @param string $verificationUrl
     */
    public function __construct($name, $surname, $creationDate, $daysUntilDeletion , $verificationUrl)
    {
        $this->name = $name;
        $this->surname = $surname;
        $this->creationDate = $creationDate;
        $this->daysUntilDeletion = $daysUntilDeletion;
        $this->verificationUrl = $verificationUrl;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Przypomnienie o weryfikacji konta')
                    ->view('emails.account_verification_reminder')
                    ->with([
                        'name' => $this->name,
                        'surname' => $this->surname,
                        'creationDate' => $this->creationDate,
                        'daysUntilDeletion' => $this->daysUntilDeletion,
                        'verificationUrl' => $this->verificationUrl
                    ]);

                    
    }
}
