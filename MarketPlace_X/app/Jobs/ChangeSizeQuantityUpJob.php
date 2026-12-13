<?php

namespace App\Jobs;

use App\Models\Detail_Order;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ChangeSizeQuantityUpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $order_id;

    /**
     * Create a new job instance.
     *
     * @param int $orderId
     */
    public function __construct(string $order_id)
    {
        $this->order_id = $order_id;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        // Begin transaction
        DB::beginTransaction();

        try {
            // Find the order and related items
            //logger('Zamówienie o ID ' . $this->order_id . ' zostało anulowane.');
            $order = Detail_Order::where('order_id', $this->order_id)->with('list_order_items')->first();

            if (!$order) {
                // If order not found, throw an exception
                throw new \Exception('Nie znaleziono zamówienia');
            }

            $products_change_size = $order->list_order_items;

            foreach ($products_change_size as $product_list) {
                // Lock the row in the database (for update) - prevents concurrent access
                $product = Product::where('product_id', $product_list->product_id)
                    ->lockForUpdate() // Lock the record for the transaction
                    ->first();

                // Increase quantity
                if ($product) {
                    $product->quantity += $product_list->quantity; // Increase the quantity
                    $product->save();

                    $order->order_status = 'Zamówienie anulowane';
                    $order->save();

                    
                } else {
                    // If product does not exist, throw an exception
                    throw new \Exception('Produkt o ID ' . $product_list->product_id . ' nie istnieje w bazie danych.');
                }
            }

            // Commit the transaction
            DB::commit();
        } catch (\Exception $e) {
            // If an error occurred, roll back the transaction
            DB::rollBack();
            // Log or rethrow the exception as needed
            throw $e;
        }
    }
}
