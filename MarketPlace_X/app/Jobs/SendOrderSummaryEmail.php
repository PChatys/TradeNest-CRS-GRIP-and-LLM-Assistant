<?php

namespace App\Jobs;

use App\Mail\OrderSummary;
use App\Models\Detail_Order;
use App\Models\Order_Seller;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\Job;

class SendOrderSummaryEmail implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    protected $orderId;
    protected $seller_id;
    protected $order_save_status;

    /**
     * Create a new job instance.
     *
     * @param int $orderId
     * @param int|null $seller_id
     */
    public function __construct(string $orderId, ?int $seller_id = null , $order_save_status)
    {
        $this->orderId = $orderId;
        $this->seller_id = $seller_id;
        $this->order_save_status = $order_save_status;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // logger('Wysyłanie e-maila z podsumowaniem zamówienia.');
        try {
            // Pobranie szczegółów zamówienia z bazy danych
            $orderQuery = Detail_Order::where('order_id', $this->orderId)
                ->with('list_order_items.product.main_image', 'user.client', 'list_order_items.product.seller.company');

            $seller_id = $this->seller_id;

            if (!is_null($seller_id)) {
                // Filtruj produkty według sprzedawcy
                $orderQuery->with([
                    'list_order_items' => function ($query) use ($seller_id) {
                        $query->whereHas('product', function ($productQuery) use ($seller_id) {
                            $productQuery->where('seller_id', $seller_id);
                        });
                    },
                ]);
            }

            // Pobranie statusu zamówienia
            $order = $orderQuery->first();
            if (!$order) {
                Log::error("Zamówienie o ID {$this->orderId} nie zostało znalezione.");
                return;
            }

            $order_status = $order->order_status;

            // Grupowanie produktów według sprzedawcy
            $productsBySeller = $order->list_order_items->groupBy(function ($item) {
                return $item->product->seller->company->name ?? 'Nieznany sprzedawca';
            });
            //logger('Grupowanie produktów według sprzedawcy.', ['productsBySeller' => $productsBySeller]);
            // Pobranie adresu e-mail użytkownika
            $email = $order->user->email;
            Log::info("Próba wysłania e-maila z podsumowaniem zamówienia.", [
                'order_id' => $this->orderId,
                'email' => $email,
            ]);

            // Wysłanie e-maila z podsumowaniem zamówienia
            Mail::to($email)->send(new OrderSummary($order, $productsBySeller, $order_status , $this->order_save_status));

            // Log::info("E-mail z podsumowaniem zamówienia został wysłany.", [
            //     'order_id' => $this->orderId,
            //     'email' => $email,
            // ]);
        } catch (\Exception $e) {
            // Logowanie błędu
            Log::error('Błąd przy wysyłaniu e-maila z podsumowaniem zamówienia.', [
                'order_id' => $this->orderId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
