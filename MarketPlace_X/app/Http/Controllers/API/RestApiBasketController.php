<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Basket;
use App\Models\Shopping_Session;
use Illuminate\Http\Request;
use App\Http\Requests\BasketRequest;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Content_Basket;
use Carbon\Carbon ;
use App\Models\User;
use App\Http\Requests\UpdateBasketRequest;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class RestApiBasketController extends Controller
{
    protected $time_basket = 7; // Time of basket in days     
    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        $basket = Basket::with('content_basket')->get();
        if($basket->isEmpty())
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak koszyka w bazie danych!'], JSON_UNESCAPED_UNICODE, 404);
        }
        else{   return response()->json($basket);   }
        
    }

    public function count_product_in_basket($id)
    {
        $user_id_session = Auth::id();
        $find_shopping_session = Shopping_Session::where('user_id', $id)->first();
        if($user_id_session != $id)
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak uprawnień do wyświetlenia koszyka'], JSON_UNESCAPED_UNICODE, 403);
        }

        if ($find_shopping_session != null) 
        {
            $find_basket = Basket::where('session_id', $find_shopping_session->session_id)->first();
            if ($find_basket != null) 
            {
                $content_basket = Content_Basket::where('basket_id', $find_basket->basket_id)->get();
                $count = 0;
                foreach ($content_basket as $content) 
                {
                    $count += $content->quantity;
                }
                return response()->json(['count' => $count]);
            } 
            else 
            {
                return response()->json(['count' => 0]);
            }
        }
        else 
        {
            $user = User::find($id);
            if($user == null)
            {
                return $responseContent = json_encode(['success' => false, 'message' => 'Użytkownik nie został znaleziony'], JSON_UNESCAPED_UNICODE, 404);
            }
            return response()->json(['count' => 0]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(BasketRequest $request)
    {
        $user_id_session = Auth::id();
        if($user_id_session != $request->user_id)
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak uprawnień do dodania produktu do koszyka'], JSON_UNESCAPED_UNICODE, 403);
        }
        DB::beginTransaction();  
        try {
            $data = $request->validated();
            $user_id = $data['user_id'];
            $product_id = $data['product_id'];
            $quantity = $data['quantity'];
            
        
            // Session exist
            $session = Shopping_Session::where('user_id', $user_id)->first();
            
            if (!$session) 
            {
                $session = new Shopping_Session();
                $session->user_id = $user_id;
                $session->session_id = (string) Str::uuid(); // Generate unique session id
                $session->save();
            }
        
            $session_id = $session->session_id;
            
        
            // Basket exist
            $basket = Basket::where('session_id', $session_id)->first();
            
            if (!$basket) 
            {
                $basket = new Basket();
                $basket->session_id = $session_id;
                $basket->end_date_basket = $this->generateDate();
                $basket->save();
            } 
            else 
            {
                $basket->end_date_basket = $this->generateDate();
                $basket->save();
            }
         
            // Add product to basket
            Content_Basket::updateOrCreate(
                ['basket_id' => $basket->basket_id, 'product_id' => $product_id],
                ['quantity' => $quantity, 'price' => $this->total_price($product_id, $quantity)]
            );
        
            DB::commit();  
            return $responseContent = json_encode(['success' => true, 'message' => 'Produkt został dodany do koszyka'], JSON_UNESCAPED_UNICODE, 200);
        } catch (\Exception $e) {
            DB::rollBack();  
            return $responseContent = json_encode(['success' => false, 'message' => 'Wystąpił błąd podczas dodawania produktu do koszyka'], JSON_UNESCAPED_UNICODE, 500);
        }
    }
    

    public function generateDate()
    {
        return Carbon::now()->addDays($this->time_basket);
    }
    

    public function total_price($product_id, $quantity)
    {
        $price = DB::table('products')->where('product_id', $product_id)->value('price');
        return $price * $quantity;
    }


    /**
     * Display the specified resource.
     */
    public function show_basket_user($id)
    {
    
        $user_id_session = Auth::id();

        // Check if user is authorized to view basket 
        if($user_id_session != $id)
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak uprawnień do wyświetlenia koszyka'], JSON_UNESCAPED_UNICODE, 403);
        }

        $find_shopping_session = Shopping_Session::where('user_id', $id)->first();
        if ($find_shopping_session != null) 
        {
            $find_basket = Basket::where('session_id', $find_shopping_session->session_id)->first();
            if ($find_basket != null) 
            {
                //$content_basket = Content_Basket::where('basket_id', $find_basket->basket_id)->get();
                //return response()->json($content_basket);
                
                /////////////////////////////////////////////
                $content_basket = Content_Basket::with(['product.image_product','product.seller.company'])
                ->where('basket_id', $find_basket->basket_id)
                ->get(['id','basket_id', 'product_id', 'quantity', 'price']);

                // Group products by seller
                $grouped_items = $content_basket->mapToGroups(function ($item) {
                    $product = $item->product;
                    return [
                        $product->seller->company->name => [
                            'seller_id' => $product->seller_id,
                            'quantity' => $item->quantity,
                            'price' => $item->price,
                            'product' => [
                                'id' => $item->id, // Content_Basket id
                                'product_id' => $product->product_id, // Product id 
                                'price' => $product->price,
                                'name' => $product->name,
                                'image' => [
                                    'path' => $product->image_product->first()->path ?? null,
                                ],
                            ],
                        ]
                    ];
                })
                ->map(function ($Items, $Seller) {
                    
                    return [
                        'seller_name_company' => $Seller,
                        'seller_id' => $Items->first()['seller_id'],
                        'products' => $Items->all(),
                    ];
                });

                    // Check if basket is empty
                if ($grouped_items->isEmpty()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Koszyk nie zawiera produktów!',
                    ], 404, [], JSON_UNESCAPED_UNICODE);
                }
                
                // Return grouped items
                return response()->json($grouped_items->values());
                //////////////////////////////////////////////
            } 
            else 
            {
                return $responseContent = json_encode(['success' => false, 'message' => 'Koszyk nie został znaleziony'], JSON_UNESCAPED_UNICODE, 404);
            }
        } 
        else 
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Sesja użytkownika nie została znaleziona'], JSON_UNESCAPED_UNICODE, 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update( UpdateBasketRequest $request)
    {

        DB::beginTransaction();  
        try {
            $data = $request->validated();
            $content_basket = Content_Basket::find($data['id']);
            
            if ($content_basket != null) 
            {

                if ($data['quantity'] == 0) 
                {
                    $content_basket->delete();

                    DB::commit();  
                    return $responseContent = json_encode(['success' => true, 'message' => 'Produkt został usunięty z koszyka'], JSON_UNESCAPED_UNICODE, 200);
                }
                else if ($content_basket->quantity != $data['quantity']) 
                {
                    $price = DB::table('products')->where('product_id', $content_basket->product_id)->value('price');
                    $content_basket->price = $price * $data['quantity'];
                    $content_basket->quantity = $data['quantity'];

                    $basket = Basket::find($content_basket->basket_id);
                    $basket->end_date_basket = $this->generateDate();
                    $basket->save();
                } 
                

                // Update product in basket
                $content_basket->quantity = $content_basket->quantity;
                $content_basket->price = $content_basket->price;
                $content_basket->save();

                DB::commit();  
                return $responseContent = json_encode(['success' => true, 'message' => 'Produkt został zaktualizowany pomyślnie!'], JSON_UNESCAPED_UNICODE, 200);
            } 
            else 
            {
                DB::rollBack();  
                return $responseContent = json_encode(['success' => false, 'message' => 'Nie znaleziono produktu do aktualizacji !'], JSON_UNESCAPED_UNICODE, 404);
            }
        } catch (\Exception $e) {
            DB::rollBack();  
            return $responseContent = json_encode(['success' => false, 'message' => 'Wystąpił błąd podczas aktualizacji produktu'], JSON_UNESCAPED_UNICODE, 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_id_session = Auth::id();
        DB::beginTransaction(); 
        try {
            
            $find_shopping_session = Shopping_Session::where('user_id', $id)->first();

            if($user_id_session != $id)
            {
                return $responseContent = json_encode(['success' => false, 'message' => 'Brak uprawnień do usunięcia koszyka'], JSON_UNESCAPED_UNICODE, 403);
            }

            if ($find_shopping_session != null) 
            {
                $find_basket = Basket::where('session_id', $find_shopping_session->session_id)->first();
                if ($find_basket != null) 
                {
                    // Delete all products from basket
                    $content_basket = Content_Basket::where('basket_id', $find_basket->basket_id)->get();
                    $content_basket_id = $content_basket->pluck('id')->filter();
                    Content_basket::whereIn('id', $content_basket_id)->delete();
                    
                    // Delete basket
                    $find_basket->delete();

                    DB::commit();  

                    return $responseContent = json_encode(['success' => true, 'message' => 'Koszyk został usunięty pomyślnie'], JSON_UNESCAPED_UNICODE, 200);
                } 
                else 
                {
                    DB::rollBack();  

                    return $responseContent = json_encode(['success' => false, 'message' => 'Koszyk nie został znaleziony'], JSON_UNESCAPED_UNICODE, 404);
                }
            } 
            else 
            {
                DB::rollBack();  

                return $responseContent = json_encode(['success' => false, 'message' => 'Koszyk użytkownika nie został znaleziony !'], JSON_UNESCAPED_UNICODE, 404);
            }
        } catch (\Exception $e) {
            DB::rollBack(); 

            return $responseContent = json_encode(['success' => false, 'message' => 'Wystąpił błąd podczas usuwania koszyka'], JSON_UNESCAPED_UNICODE, 500);
        }
    }


    public function destroy_session_shopping_by_user_id($id)
    {
        DB::beginTransaction();  
        try {
            $find_shopping_session = Shopping_Session::where('user_id', $id)->first();

            if ($find_shopping_session != null) 
            {
            
                $find_basket = Basket::where('session_id', $find_shopping_session->session_id)->first();

                if ($find_basket != null) 
                {
                    
                    Content_Basket::where('basket_id', $find_basket->basket_id)->delete();

                   
                    $find_basket->delete();
                }

             
                $find_shopping_session->delete();

                
                DB::commit();
                return  $responseContent = json_encode(['success' => true,'message' => 'Koszyk oraz sesja zostały usunięte pomyślnie'], JSON_UNESCAPED_UNICODE,200);
                
            } 
            else 
            {
                return  $responseContent = json_encode(['success' => false,'message' => 'Sesja nie została znaleziona'], JSON_UNESCAPED_UNICODE,404);
            }
            
        } catch (\Exception $e) {

            DB::rollBack();
            return  $responseContent = json_encode(['success' => false,'message' => 'Wystąpił błąd podczas usuwania koszyka lub sesji'], JSON_UNESCAPED_UNICODE,500);
        }
    }
}
