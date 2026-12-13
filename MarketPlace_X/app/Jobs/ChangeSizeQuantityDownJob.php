<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Detail_Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;

class ChangeSizeQuantityDownJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $order_id;

    public function __construct($order_id)
    {
        $this->order_id = $order_id;
    }

    public function handle()
    {
        // Logika zmniejszania ilości produktów w magazynie
        DB::beginTransaction();

        try {
            // Pobierz zamówienie
            $order = Detail_Order::where('order_id', $this->order_id)->with('list_order_items')->first();

            if (!$order) {
                return;
            }

            $products_change_size = $order->list_order_items;

            foreach ($products_change_size as $product_list) {
                // Zablokuj wiersz w bazie danych (for update) - zapobiega współbieżnemu dostępowi
                $product = Product::where('product_id', $product_list->product_id)
                    ->lockForUpdate() // Zablokowanie rekordu na czas transakcji
                    ->first();

                if ($product) {
                    // Zmniejsz ilość
                    if ($product->quantity >= $product_list->quantity) {
                        $product->quantity -= $product_list->quantity;
                        $product->save();
                    } else {
                        // Jeśli nie ma wystarczającej ilości, zakończ bez działania
                        return;
                    }
                }
            }

            // Zatwierdzenie transakcji
            DB::commit();
        } catch (\Exception $e) {
            // Jeśli wystąpił błąd, wycofaj transakcję
            DB::rollBack();
        }
    }
}
