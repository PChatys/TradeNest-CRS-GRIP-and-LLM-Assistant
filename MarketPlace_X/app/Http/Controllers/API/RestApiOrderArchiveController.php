<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListOrderItemsRequest;
use App\Http\Requests\OrderArchiveRequest;
use App\Models\Order_Archive;
use Illuminate\Http\Request;
use App\Models\Detail_Order;
use App\Models\List_Order_Items;
use App\Models\Ordered_Product_Archive;
use App\Models\Product;
use App\Models\Shipping_Address_Archive;
use App\Models\Product_Archive;
use App\Models\Image_Product_Archive;
use App\Models\Image_Archive;
use App\Models\Seller;
use App\Models\User;
use App\Models\Image_Product;
use App\Models\Product_Rating;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\OrderArchiveIDRequest;
use App\Models\Employee;
use App\Models\Order_Seller;
use Illuminate\Support\Facades\Auth;
use App\Models\Client;


class RestApiOrderArchiveController extends Controller
{
    
    protected $perPage = 20; // Number of records per page

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $order_archive = Order_Archive::with([
            'shipping_address_archive'=> function($query){
                $query->select('address_id','name','surname','phone_number');
            },])->paginate($this->perPage);

        if($order_archive->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak zamówień archiwalnych w bazie danych!'], JSON_UNESCAPED_UNICODE,404);

        }
        else{ return response()->json($order_archive); } 
        
    }


    public function show_by_order_id(OrderArchiveIDRequest $request)
    {
        $user_session_id = Auth::id();

        if(Client::where('user_id',$user_session_id)->exists() && Detail_Order::where('user_id',$user_session_id)->where('order_id',$request->order_id)->exists()
        || Seller::where('user_id',$user_session_id)->exists() && Order_Seller::where('seller_id',Seller::where('user_id',$user_session_id)->first()->seller_id)->where('order_id',$request->order_id)->exists()
        || Employee::where('user_id',$user_session_id)->exists()
        )
        {       

            $data = $request->validated();
            $order_archive = Order_Archive::where('order_id',$data['order_id'])->with([
                'shipping_address_archive'=> function($query){
                    $query->select('address_id','name','surname','phone_number');
                },])->paginate($this->perPage);

            return response()->json($order_archive);
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zamówienia!'], JSON_UNESCAPED_UNICODE,403);
        }

    }

    public function show_items_in_order(OrderArchiveIDRequest $request)
    {
        
        $user_session_id = Auth::id();

        if(Client::where('user_id',$user_session_id)->exists() && Detail_Order::where('user_id',$user_session_id)->where('order_id',$request->order_id)->exists()
        || Seller::where('user_id',$user_session_id)->exists() && Order_Seller::where('seller_id',Seller::where('user_id',$user_session_id)->first()->seller_id)->where('order_id',$request->order_id)->exists()
        || Employee::where('user_id',$user_session_id)->exists()
        )
        { 
            $data = $request->validated();

            
            $items = Ordered_Product_Archive::with('product_archive.image_archive', 'product_archive.user_archive')
                ->where('order_id', $data['order_id']) 
                ->get() 
                ->mapToGroups(function ($item) {
                    

                    //Each item in the collection represents a product in the order.
                    $product = $item->product_archive;
                    $user = $product->user_archive;

                    // Groupping products by seller
                    return [
                        $user->user_id => [
                            'order_id' => $item->order_id,
                            'quantity' => $item->quantity,
                            'price' => $item->price,
                            'product_archive' => [
                                'product_archive_id' => $product->product_archive_id,
                                'name' => $product->name,
                                //'description' => $product->description,
                                'price' => $product->price,
                                'condition' => $product->condition,
                                //'category_name' => $product->category_name,
                                'company_name' => $product->company_name,
                                'image_archive' => [
                                    'image_proper_name' => $product->image_archive->pluck('image_proper_name'),
                                    'path' => $product->image_archive->pluck('path')
                                ],
                            ],
                        ]
                    ];
                })
                ->map(function ($items, $seller) {
                    // Return the seller's ID and all products from the order
                    return [
                        'user_id' => $seller,
                        'products_archive' => $items->all()
                    ];
                });

            // iF there are no products in the order, return an error message
            if ($items->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Brak produktów w zamówieniu!'
                ], 404, [], JSON_UNESCAPED_UNICODE);
            }

            
            return response()->json($items->values());
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zamówienia!'], JSON_UNESCAPED_UNICODE,403);
        }
    }


    public function show_order_address(OrderArchiveIDRequest $request)
    {
        
        $user_session_id = Auth::id();

        if(Client::where('user_id',$user_session_id)->exists() && Detail_Order::where('user_id',$user_session_id)->where('order_id',$request->order_id)->exists()
        || Seller::where('user_id',$user_session_id)->exists() && Order_Seller::where('seller_id',Seller::where('user_id',$user_session_id)->first()->seller_id)->where('order_id',$request->order_id)->exists()
        || Employee::where('user_id',$user_session_id)->exists()
        )
        { 
            $data = $request->validated();
            
            
            $order = Order_Archive::with('shipping_address_archive')->where('order_id', $data['order_id'])->first();
            

            if (!$order) {  return response()->json(['success' => false,'message' => 'Brak adresu w archiwum numer: ' . $data['order_id']], 404, [], JSON_UNESCAPED_UNICODE); }
            
            // Create a response with the address from the archive
            $response = [
                'order_archive_id' => $order->order_archive_id,
                'order_id' => $order->order_id,
                'address_id' => $order->address_id,
                'shipping_address_archive' => [
                    'address_id' => $order->shipping_address_archive->address_id,
                    'name' => $order->shipping_address_archive->name,
                    'surname' => $order->shipping_address_archive->surname,
                    'phone_number' => $order->shipping_address_archive->phone_number,
                    'street' => $order->shipping_address_archive->street,
                    'house_number' => $order->shipping_address_archive->house_number,
                    'apartment_number' => $order->shipping_address_archive->apartment_number,
                    'city' => $order->shipping_address_archive->city,
                    'zip_code' => $order->shipping_address_archive->zip_code,
                    'name_company' => $order->shipping_address_archive->name_company
                ]
            ];

            return response()->json($response);
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zamówienia!'], JSON_UNESCAPED_UNICODE,403);
        }
    }





    /**
     * Store a newly created resource in storage.
     */
    public function store(OrderArchiveRequest $request)
    {
       
        $data = $request;
        

        $order = Detail_Order::with('delivery')->find($data['order_id']);
        if(!$order)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak zamówienia w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }

        // Search for the address in the archive

        $search_address  = Shipping_Address_Archive::where('name',$order->name)->where('surname',$order->surname)->
        where('phone_number',$order->phone_number)->where('street',$order->street)->where('house_number',$order->house_number)->
        where('city',$order->city)->where('zip_code',$order->zip_code);
        
        if(isset($order->apartment_number) && $order->apartment_number != null)
        {
            $search_address->where('apartment_number',$order->apartment_number);
        }

        if(isset($order->name_company) && $order->name_company != null)
        {
            $search_address->where('name_company',$order->name_company);
        }
        
        $address = $search_address->first();

        //Create a new address in the archive if it does not exist
        if(!$address)
        {
            $address = new Shipping_Address_Archive();
            $address->name = $order->name;
            $address->surname = $order->surname;
            $address->phone_number = $order->phone_number;
            $address->street = $order->street;
            $address->house_number = $order->house_number;
            $address->city = $order->city;
            $address->zip_code = $order->zip_code;
            $address->apartment_number = $order->apartment_number ?? null ;
            $address->name_company = $order->name_company ?? null ;
            $address->save();
            
        }

        //Create a new order in the archive
        if(Order_Archive::where('order_id',$data['order_id'])->first())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Zamówienie już istnieje w archiwum!'], JSON_UNESCAPED_UNICODE,400);
        }

        $order_archive = new Order_Archive();
        $order_archive->order_id = $data['order_id'];
        $order_archive->address_id = $address->address_id;
        $order_archive->payment_id = $order->payment_id;
        $order_archive->total = $order->total;
        $order_archive->status = $order->order_status;
        $order_archive->archive_date = now();
        $order_archive->save();


        //Save ordered products in the archive
        $items_order = List_Order_Items::where('order_id',$data['order_id'])->get();


        foreach( $items_order as $items)
        {   
           // $this->archive_product($items->product->product_id);
            
            $ordered_items = new Ordered_Product_Archive();
            $ordered_items->product_archive_id = $this->search_archive_product($items);
            $ordered_items->order_id = $data['order_id'];
            $ordered_items->quantity = $items->quantity;
            $ordered_items->price = $items->price;
            $ordered_items->buying_date = $items->created_at->toDateTimeString();
            //dd($ordered_items);
            $ordered_items->save();
            $items->delete();
            Log::info('Zarchiwizowano produkt o id: '.$items->product->product_id.' w zamówieniu o id: '.$data['order_id'] . 'product_archive_id: '.$ordered_items->product_archive_id);
        }
        
        if ($order->delivery->isNotEmpty()) {
            foreach ($order->delivery as $delivery) {
                $delivery->delete();
            }
        }
        
        $order->delete();
        return $responseContent = json_encode(['success' => true,'message' => 'Zamówienie numer: '.$data['order_id'].' zostało zarchiwizowane!'], JSON_UNESCAPED_UNICODE,200);
    
    }


    public function archive_product(int $product_id)
    {

        // Archive user
        $archive_user_Controller = new RestApiMessageArchiveController();
        $archive_user_Controller->archive_users(Seller::find(Product::find($product_id)->seller_id)->user_id);

        $product = Product::with('seller','category','seller.company','image_product')->find($product_id);
        $product_image_find =$product->image_product;
        //$product_image_find = Image_Product::where('product_id',$product_id)->get();
        
        $product_archive = Product_Archive::with('image_archive')
        ->where('updated_at', '<=', $product->updated_at->toDateTimeString()) // ->whereRaw('LOWER(REPLACE(TRIM(description), \' \', \'\')) = ?', [strtolower(preg_replace('/\s+/', '', $product_active->description))])

        //->whereRaw('LOWER(REPLACE(TRIM(name), \' \', \'\')) = ?', [strtolower(preg_replace('/\s+/', '', $product->name))])
        ->whereRaw('price = ?', [trim($product->price)])
        ->whereRaw('LOWER(TRIM(condition)) = ?', [strtolower(trim($product->condition))])
        ->whereRaw('LOWER(TRIM(category_name)) = ?', [strtolower(trim($product->category->name))])
        ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower(trim($product->seller->company->name))])
        ->orderBy('created_at', 'asc')
        ->get();
        
        
        $product_archive = $this->check_archive_product_is_exist($product_image_find, $product_archive);


        
        if($product_archive->isEmpty() || !$product_archive)  // isEmpty musi zostać sprawdza czy jest puste
        {
          
            //Create a new product in the archive
            $product_archive = new Product_Archive();
            
            $product_archive->user_id = $product->seller->user_id;
            $product_archive->product_id = $product->product_id;
            $product_archive->name = $product->name;
            $product_archive->description = $product->description;
            $product_archive->price = $product->price;
            $product_archive->condition = $product->condition;
            $product_archive->category_name = $product->category->name;
            $product_archive->company_name = $product->seller->company->name;
            $product_archive->save();
            
            
            if(isset($product->image_product) && $product->image_product != null)
            {
                try {
                    DB::beginTransaction(); // Rozpoczęcie transakcji

                    $images = $product->image_product;

                    foreach($images as $image)
                    {
                        $search_image = Image_Archive::where('image_proper_name',$image->image_proper_name)->first();
                        if(!$search_image)
                        {

                            //Create a new image in the archive
                            $new_image = new Image_Archive();
                            $new_image->image_proper_name = $image->image_proper_name;
                            $new_image->path = $image->path;
                            $new_image->created_at = now();
                            $new_image->save();

                            //Create a new image in the archive product image 
                            $image_product_archive = new Image_Product_Archive();
                            $image_product_archive->product_archive_id = $product_archive->product_archive_id;
                            $image_product_archive->image_proper_name = $new_image->image_proper_name;
                            $image_product_archive->created_at = now();
                            $image_product_archive->save();

                        }
                        else
                        {
                            
                            //Create a new image in the archive product image 
                            $image_product_archive = new Image_Product_Archive();
                            $image_product_archive->product_archive_id = $product_archive->product_archive_id;
                            $image_product_archive->image_proper_name = $search_image->image_proper_name;
                            $image_product_archive->created_at = now();
                            $image_product_archive->save();

                        }
                    }

                    DB::commit(); 
                    
                } catch (\Exception $e) {
                    DB::rollback(); 
                    return response()->json(['success' => false,'message' => 'Wystąpił błąd podczas archiwizacji: ' . $e->getMessage()], 500, [], JSON_UNESCAPED_UNICODE);
                }
            }
        }  
    }


    public function search_archive_product(List_Order_Items $product)
    {
        $product_active = Product::with('seller','category','seller.company','image_product' )->find($product->product_id);

        
        $product_image_find = $product_active->image_product;
        //$product_image_find = Image_Product::where('product_id',$product->product_id)->get();

        //=====================================================================================

        $product_archive = Product_Archive::where('product_id', $product->product_id)
            ->where('price', $product->price / $product->quantity)
            ->where('created_at', '<=', $product->created_at->toDateTimeString())
            ->where('updated_at', '<=', $product->updated_at->toDateTimeString()) 
            
            //->whereRaw('LOWER(REPLACE(TRIM(name), \' \', \'\')) = ?', [strtolower(preg_replace('/\s+/', '', $product_active->name))])
            ->whereRaw('LOWER(TRIM(condition)) = ?', [strtolower(trim($product_active->condition))])
            ->whereRaw('LOWER(TRIM(category_name)) = ?', [strtolower(trim($product_active->category->name))])
            ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower(trim($product_active->seller->company->name))])

            ->orderBy('created_at', 'desc')
            ->get();
            
            
        //=====================================================================================
        
        if($product_archive->count() == 0)
        {
            $product_archive = Product_Archive::where('product_id', $product->product_id)
            ->where('price', $product->price / $product->quantity)
            ->where('created_at', '>=', $product->created_at->toDateTimeString())

            ->where('updated_at', '<=', $product->updated_at->toDateTimeString()) // ->whereRaw('LOWER(REPLACE(TRIM(description), \' \', \'\')) = ?', [strtolower(preg_replace('/\s+/', '', $product_active->description))])
            //->whereRaw('LOWER(REPLACE(TRIM(name), \' \', \'\')) = ?', [strtolower(preg_replace('/\s+/', '', $product_active->name))])
            ->whereRaw('LOWER(TRIM(condition)) = ?', [strtolower(trim($product_active->condition))])
            ->whereRaw('LOWER(TRIM(category_name)) = ?', [strtolower(trim($product_active->category->name))])
            ->whereRaw('LOWER(TRIM(company_name)) = ?', [strtolower(trim($product_active->seller->company->name))])


            ->orderBy('created_at', 'asc')
            ->get(); 
          
        }
            
       
        if ($product_archive->count() == 0) 
        {
            $this->archive_product($product->product_id);

           
        }
        $product_archive = $this->check_archive_product_is_exist($product_image_find, $product_archive,true);

        return $product_archive->first()->product_archive_id;
    }





    public function check_archive_product_is_exist($product_image_find, $product_archive,$flag = true)
    {

              
        if ($product_archive->isNotEmpty() && $product_image_find->isNotEmpty()) 
        {
            $images_product = $product_image_find;
            $find = false;

            foreach ($product_archive as $archive) 
            {
                $archive_image_names = $archive->image_archive->pluck('image_proper_name')->toArray();  
                $product_image_names = $images_product->pluck('image_proper_name')->toArray();
                
                
                // Check if the number of images in the archive is the same as the number of images in the product
                if (count($archive_image_names) == count($product_image_names)) 
                {
                    // Check if the images in the archive are the same as the images in the product
                    foreach ($archive_image_names as $archive_image_name) 
                    {
                        if (!in_array($archive_image_name, $product_image_names)) 
                        {
                            
                            $find = false;
                            break; 
                        } 

                        else { $find = true; }
                    }

                    // If the images are the same, exit the loop
                    if ($find) 
                    {
                        $find_archive = $archive;
                        $product_archive = collect([$find_archive]);
                        break;
                    }
                } 
                else 
                {   
                    $find = false;
                }
            }

            
            return $find ? $product_archive : collect([]);
        }
        
        else if($flag && $product_archive->isNotEmpty() ){ return $product_archive=collect([$product_archive[0]]); }
    
        
        // If the archive is empty, return an empty collection
        return collect([]);

    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order_Archive $order_Archive)
    {
        //No update
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OrderArchiveIDRequest $request)
    {
        $data = $request->validated();

        $order_archive = Order_Archive::with('ordered_products_archive')->where('order_id',$data['order_id'])->first();

        if(!$order_archive)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak zamówienia w archiwum!'], JSON_UNESCAPED_UNICODE,404);
        }

        $order_archive->delete();

        return $responseContent = json_encode(['success' => true,'message' => 'Zamówienie numer: '.$data['order_id'].' zostało usunięte z archiwum!'], JSON_UNESCAPED_UNICODE,200);
    }
}
