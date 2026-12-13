<?php
namespace App\Mail;

use App\Models\Detail_Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class OrderSummary extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $productsBySeller;  // Dodanie zmiennej
    public $order_status;
    public $order_save_status;

    /**
     * Create a new message instance.
     *
     * @param Detail_Order $order
     * @param $productsBySeller
     * @param $order_status
     * @param $order_save_status
     */
    public function __construct(Detail_Order $order, $productsBySeller, $order_status , $order_save_status)
    {
        $this->order = $order;
        $this->productsBySeller = $productsBySeller;  // Przypisanie zmiennej
        $this->order_status = $order_status;
        $this->order_save_status = $order_save_status;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // Utworzenie wiadomości e-mail

        $message = $this->with([
            'order' => $this->order,
            'productsBySeller' => $this->productsBySeller,
            'order_status_save' => $this->order_status,
        ]);
    
        $orderId = $this->order->order_id;  // Zmienna zawierająca numer zamówienia

    
        switch (mb_strtolower(trim($this->order_save_status), 'UTF-8')) {
                case 'oczekuje na płatność':  // Zrobione
                    $message = $message->subject("Oczekiwanie na płatność - Nr: {$orderId}")
                                       ->view('emails.order_retry_payment');
                    break;
            
                case 'płatność za pobraniem':  // Zrobione
                        $message = $message->subject("Twoje zamówienie zostało przyjęte do realizacji - Nr: {$orderId}")
                                       ->view('emails.order_summary');
                    break;
                    
                case 'zamówienie opłacone': // Zrobione  ( oczekuje na potwierdzenie)
                    $message = $message->subject("Twoje zamówienie zostało opłacone - Nr: {$orderId}")
                                       ->view('emails.order_summary');
                    break;
                
                case 'zamówienie anulowane': // Zrobione
                    $message = $message->subject("Anulowanie Twojego zamówienia - Nr: {$orderId}")
                                       ->view('emails.order_summary_canceled');
                    break;
                
                case 'w trakcie częściowej realizacji': // Zrobione
                    $message = $message->subject("Twoje zamówienie jest w trakcie realizacji - Nr: {$orderId}")
                                        ->view('emails.order_in_progress');
                    break;
            
                case 'w trakcie realizacji': // Zrobione
                    $message = $message->subject("Twoje zamówienie jest w trakcie realizacji - Nr: {$orderId}")
                                       ->view('emails.order_in_progress');
                    break;
            
                case 'zamówienie wysłane': // Zrobione
                    $message = $message->subject("Twoje zamówienie zostało wysłane - Nr: {$orderId}")
                                       ->view('emails.order_shipped');
                    break;
                
                case 'w trakcie częściowej wysyłki': // Zrobione
                    $message = $message->subject("Twoje zamówienie zostało wysłane - Nr: {$orderId}")
                                       ->view('emails.order_shipped');
                    break;
                
                case 'zamówienie dostarczone': 
                    $message = $message->subject("Twoje zamówienie zostało dostarczone - Nr: {$orderId}")
                                        ->view('emails.order_delivered');
                    break;

                case 'zamówienie częściowo dostarczone': 
                    $message = $message->subject("Twoje zamówienie zostało dostarczone - Nr: {$orderId}")
                                        ->view('emails.order_delivered');
                    break;
                
                
            
                default:
                    // Możesz dodać domyślny przypadek na wypadek nieznanych statusów
                    $message = $message->subject("Podsumowanie Twojego zamówienia - Nr: {$orderId}")
                                       ->view('emails.order_summary');
                    break;

        }
    
        // $message = $this->subject('Podsumowanie Twojego zamówienia')
        // ->view('emails.order_summary')
        // ->with([
        //     'order' => $this->order,
        //     'productsBySeller' => $this->productsBySeller,
        // ]);
        
        ##################################################################################
        foreach ($this->order->list_order_items as $item) 
        {
            if ($item->product->main_image) {
                // Pobierz ścieżkę obrazu
                $imagePath = parse_url($item->product->main_image->path, PHP_URL_PATH);

                // Jeśli ścieżka obrazu nie zawiera '/product_img', dodajemy ją
                if (strpos($imagePath, '/product_img') === false) {
                    $imagePath = '/product_img' . $imagePath;
                }

                // Jeśli ścieżka obrazu już zawiera 'storage', nie dodajemy go ponownie
                if (strpos($imagePath, '/storage') === false) {
                    $imagePath = '/storage' . $imagePath;  // Dodajemy 'storage' tylko raz
                }

                // Generujemy absolutną ścieżkę
                $absolutePath = public_path($imagePath);  // Public path bez podwójnego 'storage'

                // Sprawdzamy, czy plik istnieje
                if (file_exists($absolutePath)) {
                    $mimeType = mime_content_type($absolutePath) ?: 'application/octet-stream';

                    // Dołączamy plik do wiadomości e-mail
                    $message->attach($absolutePath, [
                        'as' => $item->product->main_image->image_proper_name,
                        'mime' => $mimeType,
                        'content_id' => basename($absolutePath),
                    ]);
                } else {
                    Log::error("Plik nie istnieje dla zamówienia ID: {$this->order->order_id}, produkt ID: {$item->product->product_id}");
                    Log::info("Generowana ścieżka: " . $absolutePath);
                }
            } else {
                Log::error("Brak obrazu dla zamówienia ID: {$this->order->order_id}, produkt ID: {$item->product_id}");
            }
        }



    return $message;
    }
}




 // return $this->subject('Podsumowanie Twojego zamówienia')
        //             ->view('emails.order_summary')
        //             ->with([
        //                 'order' => $this->order,
        //                 'items' => $this->order->list_order_items, // Przekazanie szczegółów produktów
        //             ]);
       ####################################################################################################
?>







