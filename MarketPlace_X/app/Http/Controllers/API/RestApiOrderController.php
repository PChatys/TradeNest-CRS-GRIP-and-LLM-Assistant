<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListOrderByUserIDRequest;
use App\Http\Requests\OrderRequest;
use App\Models\Basket;
use App\Models\Detail_Order;
use App\Models\List_Order_Items;
use App\Models\Shopping_Session;
use Illuminate\Http\Request;
use App\Models\Content_Basket;
use Illuminate\Support\Str;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Order_Seller;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\ListOrderItemsRequest;
use App\Http\Requests\OrderListSellerRequest;
use App\Http\Requests\OrderSellerIDRequest;
use App\Http\Requests\PaymentRequest;
use App\Models\Employee;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\Client;
use App\Http\Controllers\API\RestApiOrderArchiveController;
use App\Http\Requests\OrderIDRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Jobs\SendOrderSummaryEmail;
use App\Models\Delivery;

class RestApiOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */

     protected $perPage = 20; // Number of records per page

     // Display all orders with user details
    public function index()
    {
        $orders = Detail_Order::with([
            'user.client' => function($query){
                $query->select('client_id','name','surname','phone_number');
            },

            'user' => function($query){
                $query->select('id','email');
            },
        ])->paginate($this->perPage);
        if($orders->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak zamówień w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($orders); }


    }

    // All orders for the seller (seller_id) (details  of the order) 
    public function index_order_seller_id(OrderSellerIDRequest $request)
    {
        $user_session_id = Auth::id();
        $seller_id = Seller::where('user_id', $user_session_id)->first()->seller_id;

        if($user_session_id!= $request->seller_id && Seller::where('user_id', $user_session_id)->exists() == false)
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Nie masz dostępu do tego zasobu!'], JSON_UNESCAPED_UNICODE, 401);
        }
        $data = $request->validated();
        $orders_seller = Order_Seller::with([
            'detail_order'=> function($query){
                $query->select('order_id','payment_id','delivery_type','user_id','name','surname','phone_number','street','house_number','apartment_number','city','zip_code','company_name','NIP');
            },
            'detail_order.user.client' => function($query){
                $query->select('client_id','name','surname','phone_number');
            },

            'detail_order.user' => function($query){
                $query->select('id','email');
            },
            
            
            ])->select('order_id','total','status_order','created_at')->where('seller_id', $data['seller_id'])->orderBy('created_at', 'asc')->paginate($this->perPage);
        if($orders_seller->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak zamówień dla sprzedawcy w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($orders_seller); }


    }

    // Display product in order by order order_id
    public function show_items_in_order(ListOrderItemsRequest $request)
    {
        $user_session_id = Auth::id();
        // Download all items from the order
        $order_user_id = Detail_Order::where('order_id', $request->order_id)->first()?->user_id;

        // Check if the user has access to the resource
        $order_seller_id = null;
        if (is_null($order_user_id)) {
            $order_seller_id = Order_Seller::where('order_id', $request->order_id)->first()?->seller_id;
        }

        // Check if the user has access to the resource
        if (
            ($user_session_id != $order_user_id && !Client::where('user_id', $user_session_id)->exists()) &&
            ($user_session_id != $order_seller_id && !Seller::where('user_id', $user_session_id)->exists()) &&
            !Employee::where('user_id', $user_session_id)->exists()
        ) 
        {
            return response()->json(['success' => false, 'message' => 'Nie masz dostępu do tego zasobu!'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $data = $request->validated();
    
        $items = List_Order_Items::with(['product.image_product'])->where('order_id', $data['order_id'])->get(['order_id', 'product_id', 'quantity', 'price'])
            ->mapToGroups(function ($item) {
                $product = $item->product;
                return [
                    $product->seller_id => [
                        'order_id' => $item->order_id,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'product' => [
                            'price' => $product->price,
                            'name' => $product->name,
                            'image' => [
                                'path' => $product->image_product->first()->path ?? null,
                                'image_proper_name' => $product->image_product->first()->image_proper_name ?? null,
                            ],
                        ],
                    ]
                ];
            })
            ->map(function ($Items, $Seller) {
                return [
                    'seller_id' => $Seller,
                    'products' => $Items->all()
                ];
            });
    
        if ($items->isEmpty()) { return $responseContent = json_encode(['success' => false,'message' => 'Brak produktów w zamówieniu!'], JSON_UNESCAPED_UNICODE,404);}
        
        return response()->json($items->values()); 
    }


    // Display product in order by order order_id for the seller
    public function show_order_for_seller(OrderListSellerRequest $request)
    {
        $user_session_id = Auth::id(); 
        $seller = Seller::where('user_id', $user_session_id)->first();

        if (!$seller || $seller->seller_id != $request->seller_id) 
        {
            return response()->json(['success' => false,'message' => 'Nie masz dostępu do tego zasobu!'], 401);
        }

        $orderAccess = Order_Seller::where('seller_id', $seller->seller_id)->where('order_id', $request->order_id)->exists();

        if (!$orderAccess) 
        { 
            return response()->json(['success' => false,'message' => 'Nie masz dostępu do tego zamówienia!'], 401);
        }
        $data = $request->validated();

        // Download all items from the order for the seller
        $items = List_Order_Items::with(['product.image_product'])->where('order_id', $data['order_id'])->whereHas('product', function ($query) use ($data) 
            {
                            // Filter by seller_id
                $query->where('seller_id', $data['seller_id']);
            })
            ->get(['order_id', 'product_id', 'quantity', 'price'])
            ->groupBy('order_id') // Group by order_id
            ->map(function ($items, $orderId) use ($data) {
                // Download all deliveries for the order
                $deliveries = Delivery::where('order_id', $orderId)
                    ->where('seller_id', $data['seller_id'])
                    ->with('package') 
                    ->get()
                    ->unique('delivery_id'); 
                    return [
                        'order_id' => $orderId,
                        'deliveries' => $deliveries
                            ->groupBy('package_id') 
                            ->map(function ($group) {
                                
                                $quantity = $group->count(); 
            
                               
                                $delivery = $group->first();
            
                                return [
                                    'delivery_seller_id' => $delivery->seller_id,
                                    'delivery_id' => $delivery->delivery_id,
                                    'delivery_order_id' => $delivery->order_id,
                                    'delivery_package_id' => $delivery->package->package_id,
                                    'package_length' => $delivery->package->length,
                                    'package_width' => $delivery->package->width,
                                    'package_height' => $delivery->package->height,
                                    'package_weight' => $delivery->package->weight,
                                    'package_price' => $delivery->package->price,
                                    'package_size_category' => $delivery->package->size_category,
                                    'delivery_package_type' => $delivery->package->package_type,
                                    'package_company' => $delivery->package->company,
                                    'quantity' => $quantity, 
                                ];
                            })
                            ->values(), // Delete empty deliveries
                    'products' => $items->map(function ($item) {
                        $product = $item->product;
                        return [
                            'order_id' => $item->order_id,
                            'seller_id' => $product->seller_id,
                            'quantity' => $item->quantity,
                            'price' => $item->price,
                            'product' => [
                                'price' => $product->price,
                                'name' => $product->name,
                                'image' => [
                                    'path' => $product->image_product->first()->path ?? null,
                                    'image_proper_name' => $product->image_product->first()->image_proper_name ?? null,
                                ],
                            ],
                        ];
                    }),
                ];
            });

        return response()->json($items); // Zwróć wynik jako JSON
    }


    // Display orders for the user by user_id
 
    public function show_orders_users_list(ListOrderByUserIDRequest $request)
    {
        $user_session_id = Auth::id();
        if ($user_session_id == $request->user_id && (Client::where('user_id', $user_session_id)->exists() || Employee::where('user_id', $user_session_id)->exists())) 
        {
            $data = $request->validated();
            $orders_by_user_id = Detail_Order::where('user_id', $data['user_id'])->with('order_seller')->get();

            // Dowload items with sorting and pagination
            $order_items_query = List_Order_Items::with(['product.image_product', 'product.seller.company', 'detail_order'])
                ->whereIn('order_id', $orders_by_user_id->pluck('order_id'))
                ->orderBy('created_at', 'desc'); // Sortowanie po najnowszej dacie


            $paginated_order_items = $order_items_query
                ->paginate($this->perPage);

            //Modyfication of elements after pagination
            $order_items = $paginated_order_items->getCollection()->mapToGroups(function ($item) {
                $product = $item->product;

                // Default order status
                $order_status = $item->detail_order->order_status;

                // Check if the order status needs to be fetched from Order_Seller
                if (in_array($order_status, ['W trakcie częściowej realizacji', 'W trakcie realizacji', 'W trakcie częściowej wysyłki', 'Zamówienie wysłane', 'Zamówienie częściowo dostarczone'])) 
                {
                    $order_status = Order_Seller::where('order_id', $item->order_id)
                        ->where('seller_id', $item->product->seller_id)
                        ->first()
                        ->status_order ?? $order_status;
                }

                $delivery = Delivery::where('order_id', $item->order_id)
                ->where('seller_id', $item->product->seller_id)->with('package')->get();


                return [
                    $item->order_id => [
                        'order_id' => $item->order_id,
                        'seller_id' => $product->seller_id,
                        'order_status' => $order_status,
                        'create_at' => $item->detail_order->created_at,
                        'company_name' => $product->seller->company->name ?? null,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'product' => [
                            'product_id' => $product->product_id,
                            'price' => $product->price,
                            'name' => $product->name,
                            'image' => [
                                'path' => $product->image_product->first()->path ?? null,
                                'image_proper_name' => $product->image_product->first()->image_proper_name ?? null,
                            ],
                        ],
                    ],
                ];
            })->flatMap(function ($items, $orderId) {
                return collect($items)->groupBy('seller_id')->map(function ($itemsBySeller, $sellerId) use ($orderId) {
                    $firstItem = $itemsBySeller->first(); // First product for the seller
                    $companyName = $firstItem['company_name'] ?? null;
                    $orderStatus = $firstItem['order_status'];
                    $createAt = $firstItem['create_at'];
            
                    // Gereate section `deliveries` in `flatMap`
                    $deliveries = Delivery::where('order_id', $orderId)
                        ->where('seller_id', $sellerId)
                        ->with('package')
                        ->get()
                        ->groupBy('package_id')
                        ->map(function ($group) {
                            $quantity = $group->count();
                            $delivery = $group->first();
            
                            return [
                                'delivery_id' => $delivery['delivery_id'] ?? null,
                                'seller_id' => $delivery['seller_id'] ?? null,
                                'delivery_order_id' => $delivery['order_id'] ?? null,
                                'delivery_package_id' => $delivery->package->package_id ?? null,
                                'package_length' => $delivery->package->length ?? 0,
                                'package_width' => $delivery->package->width ?? 0,
                                'package_height' => $delivery->package->height ?? 0,
                                'package_weight' => $delivery->package->weight ?? 0,
                                'package_price' => $delivery->package->price ?? 0.0,
                                'package_size_category' => $delivery->package->size_category ?? 'unknown',
                                'delivery_package_type' => $delivery->package->package_type ?? 'unknown',
                                'package_company' => $delivery->package->company ?? 'unknown',
                                'quantity' => $quantity,
                            ];
                        })
                        ->values();
            
                    return [
                        'order_id' => $orderId,
                        'seller_id' => $sellerId,
                        'order_status' => $orderStatus,
                        'create_at' => $createAt,
                        'company_name' => $companyName,
                        'deliveries' => $deliveries, // Add `deliveries` in `flatMap`
                        'products' => $itemsBySeller->all(), // All products for the seller
                    ];
                })->values();
            });
           
            if ($order_items->isEmpty()) { return $responseContent = json_encode(['success' => false,'message' => 'Brak produktów w zamówieniu!'], JSON_UNESCAPED_UNICODE,404);}
                    

            // Replace the collection in pagination with modified data
            $paginated_order_items->setCollection($order_items->values());
            return response()->json($paginated_order_items);
        } 
        else { return $responseContent = json_encode(['success' => false, 'message' => 'Nie jesteś zalogowany!'], JSON_UNESCAPED_UNICODE, 401); }
    }




    
    /**
     * 
     * Store a newly created resource in storage.
     */
    public function store(OrderRequest $request)
    {
        $user_session_id = Auth::id();
        if($user_session_id == $request->user_id && Client::where('user_id', $user_session_id)->exists() == true || Employee::where('user_id', $user_session_id)->exists() == true)
        {
            
        

            DB::beginTransaction();

            try {
                $data = $request->validated();
                
                // Get shopping session and basket
                $shopping_session = Shopping_Session::where('user_id', $data['user_id'])->firstOrFail();
                $basket = Basket::where('session_id', $shopping_session->session_id)->firstOrFail();
                $content_basket = Content_Basket::where('basket_id', $basket->basket_id)->with('product')->get();

                // Check if the basket is empty
                if ($content_basket->isEmpty()) {
                    return $responseContent = json_encode(['success' => false, 'message' => 'Koszyk jest pusty!'], JSON_UNESCAPED_UNICODE, 400);
                }

                // Calculate total price for all products in the basket
                $total_price = $content_basket->sum(function ($product) {
                    return $this->total_price($product->product_id, $product->quantity);
                });

                // Group products by seller
                $check_seller = $content_basket->groupBy('product.seller_id');
                
                // Generate unique order and payment numbers
                $order_number = $this->generateOrderNumber();
                $payment_number = $this->generatePaymentNumber();

                
                
                // Create payment
                $payment = new Payment();
                $payment->payment_id = $payment_number;
                $payment->payment_type = $data['payment_type'] ?? "Brak";
                $payment->status = $data['status'] ?? "Oczekuje na płatność";
                $payment->save();

                
                //When the user does not have a address, the address from the order is saved in the user's profile
                
                $user = User::with('client')->where('id', $data['user_id'])->first();
                
                if($user->client->street == null || $user->client->house_number == null || $user->client->city == null || $user->client->zip_code == null)
                {
                    $user->client->street = $data['street'];
                    $user->client->house_number = $data['house_number'];
                    $user->client->city = $data['city'];
                    $user->client->zip_code = $data['zip_code'];

                    if(isset($data['apartment_number']) && $data['apartment_number'] != null)
                    {
                        $user->client->apartment_number = $data['apartment_number'];
                    }
                    $user->client->save();
                }
                

               
                // Create order
                $order = new Detail_Order();
                $order->order_id = $order_number;
                $order->user_id = $data['user_id'];
                $order->name = $data['name'];
                $order->surname = $data['surname'];
                $order->phone_number = $data['phone_number'] ?? "Brak";
                $order->street = $data['street'];
                $order->house_number = $data['house_number'];
                $order->apartment_number = $data['apartment_number'] ?? "Brak";
                $order->city = $data['city'];
                $order->zip_code = $data['zip_code'];
                $order->company_name = $data['company_name'] ?? "Brak";
                $order->NIP = $data['NIP'] ?? "Brak";
                $order->payment_id = $payment->payment_id;
                $order->total = round($total_price, 2);
                $order->delivery_type = "Kurier";
                $order->order_status = 'Oczekuje na płatność';
                $order->save();

                
                
                // Prepare order items and orders for sellers for batch insertion
                $order_items = [];
                $orders_seller = [];
                
                foreach ($check_seller as $seller_id => $products) {
            
                    $total_price_seller = 0;
                    foreach ($products as $product) {

                        //Add product to archive !!!!!!!
                        
                        $archive_product = new RestApiOrderArchiveController();
                        $archive_product->archive_product($product->product_id);

                        // Create list of ordered items
                        $list_order_items = new List_Order_Items();
                        $list_order_items->order_id = $order_number;
                        $list_order_items->product_id = $product->product_id;
                        $list_order_items->quantity = $product->quantity;
                        $list_order_items->price = $this->total_price($product->product_id, $product->quantity);
                        $total_price_seller += $list_order_items->price;
                        $list_order_items->save();
   
                    }

                    // Create order for seller
                    $order_seller = new Order_Seller();
                    $order_seller->order_id = $order_number;
                    $order_seller->seller_id = $seller_id;
                    $order_seller->total = $total_price_seller;
                    $order_seller->status_order = 'Oczekuje na płatność';
                    $order_seller->save(); 
                }
                
                // Insert order items and seller orders in bulk
                List_Order_Items::insert($order_items);
                Order_Seller::insert($orders_seller);

                // Clear basket and session
                $content_basket->each->delete();
                $basket->delete();

                // Send a request to the API to reduce the quantity of products in the warehouse
                $restApiProductController = new RestApiProductController();
                $response = $restApiProductController->change_size_quantity_down(new OrderIDRequest([
                    'order_id' => $order_number
                ])); 

                //Delivery 
                $this->add_package_to_delivery($data['delivery_type'] , $order_number);
                DB::commit();

                return $responseContent = json_encode(['success' => true, 'message' => 'Zamówienie nr. ' . $order_number . ' zostało złożone!','order_id' => $order_number, ], JSON_UNESCAPED_UNICODE, 200);

            } catch (\Exception $e) {
                DB::rollBack();
                return $responseContent = json_encode(['success' => false, 'message' => 'Błąd przy składaniu zamówienia: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE, 500);
            }
        }
        else
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Nie masz dostępu do tego zasobu!'], JSON_UNESCAPED_UNICODE, 401);
        }
    }


    function total_price($product_id, $quantity)
    {
        $product = Product::find($product_id);
        $price = $product->price;
        $total_price = $price * $quantity;
        return $total_price;
    }

    function generateOrderNumber()
    {
        do {
            $currentDateTime = now()->format('YmdH');
            $order_number = 'ZAM-'. strtoupper(Str::random(8)).rand(100000,999999).'/'.$currentDateTime;
        } while (Detail_Order::where('order_id', $order_number)->exists());

        return $order_number;
    }

    function generatePaymentNumber() 
    {
        do{
            $payment_number =  'PAY-' . Str::uuid()->toString();
        }while(Payment::where('payment_id', $payment_number)->exists());
        return $payment_number;
    }

    /**
     * Display the specified resource.
     */
    public function show_payments(PaymentRequest $request)
    {
        $data = $request->validated();
        $payments = Payment::where('payment_id', $data['payment_id'])->select('payment_id','payment_type','company','status','created_at')->first();
        if($payments == null)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak płatności w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($payments); }
    }



    public function change_status_order(OrderStatusRequest $request)
    {
        //Autoryzacja
        $user_session_id = Auth::id();
        


        //Pobranie danych z requesta
        $data = $request->validated();

        switch ($data['status']) {
            case 'cancelled': // ONLY USER CAN CANCEL ORDER
                if($user_session_id == $request->user_id && Client::where('user_id', $user_session_id)->exists() && Detail_Order::where('order_id', $data['order_id'])->where('user_id', $user_session_id)->exists() || Employee::where('user_id', $user_session_id)->exists())
                {
                    $order = Detail_Order::where('order_id', $data['order_id'])->with('payment','order_seller' )->first();

                    if($order->order_status == "Zamówienie anulowane" || $order->order_status == "Zamówienie wysłane")
                    {
                        return $responseContent = json_encode(['success' => false, 'message' => 'Nie można zmienić statusu zamówienia!'], JSON_UNESCAPED_UNICODE, 400);
                    }

                    if($order->order_status=="Zamówienie anulowane")
                    {
                        return $responseContent = json_encode(['error' => false, 'message' => 'Nie można ponownie anulować zamówienia, ponieważ zostało już wcześniej anulowane!'], JSON_UNESCAPED_UNICODE, 400);
                    }

                    $order->order_status = 'Zamówienie anulowane';
                    $order->save();
                

                    $order_seller = $order->order_seller;

                    foreach ($order_seller as $seller) {
                        $seller->status_order = 'Zamówienie anulowane';
                        $seller->save();
                    }

                    $payment = $order->payment;

                    $payment->status = 'Zamówienie anulowane';
                    $payment->save();


                    //Send Email to user
                    SendOrderSummaryEmail::dispatch($data['order_id']  ,null , 'Zamówienie anulowane');

                    return $responseContent = json_encode(['success' => true, 'message' => 'Zamówienie zostało anulowane!'], JSON_UNESCAPED_UNICODE, 200);
                }
                else{ return $responseContent = json_encode(['success' => false, 'message' => 'Nie masz dostępu do tego zasobu!'], JSON_UNESCAPED_UNICODE, 401); }

                break;


            case 'in_preparation': // oNLY SELLER CAN CHANGE STATUS TO IN PREPARATION
            {
                if($user_session_id == $request->user_id && Seller::where('user_id', $user_session_id)->exists() && Order_Seller::where('order_id' , $data['order_id'])->where('seller_id' , Seller::where('user_id', $user_session_id)->value('seller_id'))->exists() || Employee::where('user_id', $user_session_id)->exists() == true)
                {
                    try {
                        DB::beginTransaction();
                    
                        $order = Detail_Order::where('order_id', $data['order_id'])->with('order_seller')->first();
                    
                        if ($order->order_status == "Zamówienie anulowane" || $order->order_status == "Zamówienie wysłane" || $order->order_status == "Zamówienie anulowane" || $order->order_status == "Oczekuje na płatność" || $order->order_status == "Zamówienie dostarczone" || $order->order_status == "Zamówienie częściowo dostarczone") {
                            return $responseContent = json_encode(['success' => false, 'message' => 'Nie można zmienić statusu zamówienia!'], JSON_UNESCAPED_UNICODE, 400);
                        }

                        if($order->order_status == "W trakcie realizacji" || $order->order_status == "W trakcie częściowej realizacji")
                        {
                            return $responseContent = json_encode(['success' => false, 'message' => 'Nie można ponownie zmienić statusu zamówienia, ponieważ jest już w trakcie realizacji!'], JSON_UNESCAPED_UNICODE, 400);
                        }
                    
                       
                        // Download order_seller
                        $order_seller = $order->order_seller;
                        $total_sellers = count($order_seller);
                        $count_sellers = 0;
                        $choose_seller_id = Seller::where('user_id', $user_session_id)->value('seller_id');

                        // Update seller data
                        foreach ($order_seller as $seller) 
                        {
                            if($choose_seller_id == $seller->seller_id)
                            {
                                $seller->status_order = 'W trakcie realizacji';
                                $seller->save();
                                $count_sellers++;
                                
                            }
                            else if( $seller->status_order == 'W trakcie realizacji')
                            {
                                $count_sellers++;
                            }
                           
                        }

                        // Update order status
                        if ($count_sellers == $total_sellers) {
                            $order->order_status = 'W trakcie realizacji';
                            $order->save();
                        }
                        else 
                        {
                            $order->order_status = 'W trakcie częściowej realizacji';
                            $order->save();
                        }
                        // Wywołanie zadania z przekazaniem seller_id // 
                        SendOrderSummaryEmail::dispatch($data['order_id'], $choose_seller_id , $order->order_status);
                    
                        DB::commit();
                    
                        return $responseContent = json_encode(['success' => true, 'message' => 'Zamówienie jest w trakcie realizacji!'], JSON_UNESCAPED_UNICODE, 200);
                    } catch (\Exception $e) {
                        DB::rollBack();
                    
                        return $responseContent = json_encode(['success' => false, 'message' => 'Wystąpił błąd podczas przetwarzania zamówienia!', 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE, 500);
                    }
                }
                else{ return $responseContent = json_encode(['success' => false, 'message' => 'Nie masz dostępu do tego zasobu!'], JSON_UNESCAPED_UNICODE, 401); }

                break;
            }

            case 'shipped': // ONLY SELLER CAN CHANGE STATUS TO SHIPPED
            {
                if($user_session_id == $request->user_id && Seller::where('user_id', $user_session_id)->exists() && Order_Seller::where('order_id' , $data['order_id'])->where('seller_id' , Seller::where('user_id', $user_session_id)->value('seller_id'))->exists() || Employee::where('user_id', $user_session_id)->exists() == true)
                {
                    try {
                        DB::beginTransaction();
                        $order = Detail_Order::where('order_id', $data['order_id'])->with('order_seller')->first();

                        if($order->order_status == "Zamówienie anulowane" || $order->order_status == "Zamówienie częściowo dostarczone" || $order->order_status == "Zamówienie dostarczone" || $order->order_status == "Zamówienie anulowane" || $order->order_status == "Oczekuje na płatność")
                        {
                            return $responseContent = json_encode(['success' => false, 'message' => 'Nie można zmienić statusu zamówienia!'], JSON_UNESCAPED_UNICODE, 400);
                        }

                        else if($order->order_status == "Zamówienie wysłane" || $order->order_status == "W trakcie częściowej wysyłki")
                        {
                            return $responseContent = json_encode(['success' => false, 'message' => 'Nie można ponownie zmienić statusu zamówienia, ponieważ jest już wysłane!'], JSON_UNESCAPED_UNICODE, 400);
                        }
                        // Download order_seller
                        $order_seller = $order->order_seller;
                        $total_sellers = count($order_seller);
                        $count_sellers = 0;
                        $choose_seller_id = Seller::where('user_id', $user_session_id)->value('seller_id');

                        // Update seller data
                        foreach ($order_seller as $seller) 
                        {
                            if($choose_seller_id == $seller->seller_id)
                            {
                                $seller->status_order = 'Zamówienie wysłane';
                                $seller->save();
                                $count_sellers++;
                                
                            }
                            else if( $seller->status_order == 'Zamówienie wysłane')
                            {
                                $count_sellers++;
                            }
                        
                        }

                        // Update order status
                        if ($count_sellers == $total_sellers) {
                            $order->order_status = 'Zamówienie wysłane';
                            $order->save();
                        }
                        else 
                        {
                            $order->order_status = 'W trakcie częściowej wysyłki';
                            $order->save();
                        }

                        //Send Email to user
                        SendOrderSummaryEmail::dispatch($data['order_id'], $choose_seller_id , $order->order_status);
                        

                        DB::commit();

                        return $responseContent = json_encode(['success' => true, 'message' => 'Zamówienie zostało wysłane!'], JSON_UNESCAPED_UNICODE, 200);
                    } catch (\Exception $e) {
                        DB::rollBack();
                    
                        return $responseContent = json_encode(['success' => false, 'message' => 'Wystąpił błąd podczas przetwarzania zamówienia!', 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE, 500);
                    }             
                }
                else{ return $responseContent = json_encode(['success' => false, 'message' => 'Nie masz dostępu do tego zasobu!'], JSON_UNESCAPED_UNICODE, 401); }

                break;
            }
        }


    }
    /**ce in storage.
     */
    public function update(Request $request, Detail_Order $details_Order)
    {
        //No update for order 
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Detail_Order $details_Order)
    {
        //
    }


    public function add_package_to_delivery($packages, $order_id)
    {
        

        foreach($packages as $package)
        {
            for($i = 0; $i < $package['quantity']; $i++) {
                
                $new_packages_delivery = new Delivery();
            
                
                $new_packages_delivery->order_id = $order_id;
                $new_packages_delivery->user_id = $package['user_id'];
                $new_packages_delivery->seller_id = $package['seller_id'];
                $new_packages_delivery->package_id = $package['package_id'];
                $new_packages_delivery->save();
            }
        }
        
        

    }
}
