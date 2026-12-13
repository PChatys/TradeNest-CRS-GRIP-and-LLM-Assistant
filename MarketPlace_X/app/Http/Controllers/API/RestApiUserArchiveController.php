<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserArchiveRequest;
use App\Models\User_Archive;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Client;
use App\Models\Seller;
use App\Models\Company;
use App\Models\Image_Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\API\RestApiMessageArchiveController;
use App\Models\Conditions_For_Awarding_Points;
use App\Models\Detail_Order;
use App\Models\Employee;
use App\Models\Favorite;
use App\Models\Prize_Used;
use App\Models\Point;
use App\Models\Product;
use App\Models\Product_Rating;
use App\Models\Shipping_Address_List;
use App\Models\Image_Product;
use App\Models\Order_Seller;
use App\Models\Prize;
use App\Http\Controllers\API\RestApiOrderArchiveController;
use App\Http\Controllers\API\RestApiBasketController;
use App\Http\Requests\OrderArchiveRequest;
use App\Jobs\DeleteAcountEmail;
use App\Models\Seller_Rating;
use Illuminate\Support\Facades\Log;

class RestApiUserArchiveController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(UserArchiveRequest $request)
    {
        Log::info("Tworzenie kontrolera RestApiUserArchiveController i wywołanie metody store");
        $user_session_id = $request->user_id; //Auth::id();
        $name = '';
        $surname = '';
        $email = '';
        $created_at = '';
        if($user_session_id == $request->user_id && Client::where('user_id',$user_session_id)->exists()  || Seller::where('user_id',$user_session_id)->exists() && $user_session_id== $request->user_id || Employee::where('user_id',$user_session_id)->exists())
        {
        
                $data = $request; // tu był validated();
                $user_id = $data['user_id'];
                $user = User::where('id' , $user_id)->with('seller','client','employee')->first();
                
                if($user == null)
                {
                    return response()->json(['success' => false, 'message' => 'Nie znaleziono użytkownika'], 404, [], JSON_UNESCAPED_UNICODE);
                }


               //dd(Detail_Order::where('user_id', $user_id)->whereNotIn('order_status', ['Zamówienie anulowane', 'Zamówienie dostarczone' , 'Płatność anulowana'])->exists());
                
                if($user->type==1 && Detail_Order::where('user_id', $user_id)->whereNotIn('order_status', ['Zamówienie anulowane', 'Zamówienie dostarczone' , 'Płatność anulowana'])->exists())
                {
                    return response()->json(['success' => false, 'message' => 'Nie można usunąć konta klienta, ponieważ ma on zamówienia!'], 403, [], JSON_UNESCAPED_UNICODE);
                }

                //dodac jeszcze warunek jak sprzedawca bedzie mogl wyplacac swoje zamowienia
                elseif($user->type==2 && Order_Seller::where('seller_id',$user->seller_id)->whereNotIn('order_status', ['Zamówienie anulowane', 'Zamówienie dostarczone' , 'Płatność anulowana'])->exists())
                {
                    return response()->json(['success' => false,'message' => 'Nie można usunąć konta sprzedawcy, ponieważ ma on zamówienia!'], 403, [], JSON_UNESCAPED_UNICODE);
                }

                elseif($user->type==3)
                {
                    if(Detail_Order::where('user_id', $user_id)->whereNotIn('order_status', ['Zamówienie anulowane', 'Zamówienie dostarczone' , 'Płatność anulowana'])->exists() || Order_Seller::where('seller_id',$user->seller_id)->whereNotIn('order_status', ['Zamówienie anulowane', 'Zamówienie dostarczone' , 'Płatność anulowana'])->exists())
                    {
                        return response()->json(['success' => false,'message' => 'Nie można usunąć konta seller&clients, ponieważ ma on zamówienia!'], 403, [], JSON_UNESCAPED_UNICODE);
                    }
                }
                
                if($user->type==1)
                {
                    $user = User::where('id',$user_id)->with('client')->first();
                }
                elseif($user->type==2)
                {
                    $user = User::where('id',$user_id)->with('seller')->first();
                }

                elseif($user->type==3)
                {
                    $user = User::where('id',$user_id)->with('employee')->first();
                }
                elseif($user->type==4)
                {
                    $user = User::where('id',$user_id)->with('seller','client')->first();
                }


                if($user->type == 2 && Order_Seller::where('seller_id',$user->seller_id)->exists() == true)
                {
                    return $responseContent = json_encode(['success' => false,'message' => 'Nie można usunąć konta sprzedawcy, ponieważ ma on zamówienia!'], JSON_UNESCAPED_UNICODE,403);
                }

                // Archive user
                $archive_user_Controller = new RestApiMessageArchiveController();
                $archive_user_Controller->archive_users($user_id);

                if($user->type != 4)
                {

                    //Delete all orders and archive them
                    $order_archive = Detail_Order::where('user_id',$user_id)->get();
                    
                    if ($order_archive->count() > 0)
                    {

                        foreach($order_archive as $order){

                            $orderRequest = new OrderArchiveRequest([
                                'order_id' => $order->order_id, // Dopasowanie danych
                            ]);

                            $archive_user_Controller = new RestApiOrderArchiveController();
                            $archive_user_Controller->store($orderRequest);

                        }
                    }
                
                    if($user->type == 1 || $user->type == 3)
                    {
                        $destroy_basket = new RestApiBasketController();
                        $destroy_basket->destroy_session_shopping_by_user_id($user_id);

                        

                        $favorite_exists = Favorite::where('client_id', $user->client->client_id)->exists();
                        if ($favorite_exists) {
                            Favorite::where('client_id', $user->client->client_id)->delete();
                        }

                        // 'Prize_Used'
                        $prizes_used_exists = Prize_Used::where('client_id', $user->client->client_id)->exists();
                        if ($prizes_used_exists) {
                            Prize_Used::where('client_id', $user->client->client_id)->delete();
                        }

                        // 'Point'
                        $points_exists = Point::where('client_id', $user->client->client_id)->exists();
                        if ($points_exists) {
                            Point::where('client_id', $user->client->client_id)->delete();
                        }

                        // 'Shipping_Address_List'
                        $shipping_address_exists = Shipping_Address_List::where('user_id', $user_id)->exists();
                        if ($shipping_address_exists) {
                            
                            Shipping_Address_List::where('user_id', $user_id)->delete();
                        }
                        
                    }
   
                    if($user->type == 2 || $user->type == 3)
                    {

                        //Delete product and raiting and image  product

                        $delete_product = Product::where('seller_id',$user->seller->seller_id)->get();
                        if($delete_product->count() > 0)
                        {
                            foreach($delete_product as $product)
                            {
                                
                                Product_Rating::where('product_id',$product->product_id)->delete();
                                Image_Product::where('product_id',$product->product_id)->delete();
                                $product->delete();
                            }
                        }
                        
                        // 'Seller_Rating'
                        $seller_rating_exists = Seller_Rating::where('seller_id', $user->seller->seller_id)->exists();
                        if ($seller_rating_exists) {
                           Seller_Rating::where('seller_id', $user->seller->seller_id)->delete();
                        }

                        // 'Order_Seller'
                        $order_seller_exists = Order_Seller::where('seller_id', $user->seller->seller_id)->exists();
                        if ($order_seller_exists) {
                            Order_Seller::where('seller_id', $user->seller->seller_id)->delete();
                        }

                        // 'Conditions_For_Awarding_Points'
                        $conditions_for_awarding_points_exists = Conditions_For_Awarding_Points::where('seller_id', $user->seller->seller_id)->exists();
                        if ($conditions_for_awarding_points_exists) {
                            Conditions_For_Awarding_Points::where('seller_id', $user->seller->seller_id)->delete();
                        }

                        // 'Prize'
                        $prize_exists = Prize::where('seller_id', $user->seller->seller_id)->exists();
                        if ($prize_exists) 
                        {
                            foreach($prize_exists as $prize)
                            {
                                Prize_Used::where('prize_id',$prize->prize_id)->delete();
                                $prize->delete();
                            }
                        
                            Prize::where('seller_id', $user->seller->seller_id)->delete();
                        }  
                    }
                    
                }
                else
                {
                    $remember_send_data = User::where('id',$user_id)->with('employee')->first();
                    $name = $remember_send_data->employee->name;
                    $surname = $remember_send_data->employee->surname;
                    $email = $remember_send_data->email;
                    $created_at = $remember_send_data->created_at;
                    Employee::where('user_id',$user_id)->delete();
                }
                if ($user != null) {
                    // Delete client
                    

                    $client = Client::where('user_id', $user_id)->first();
                    if ($client) { 
                        
                        $remember_send_data = User::where('id',$user_id)->with('client')->first();
                        $name = $remember_send_data->client->name;
                        $surname = $remember_send_data->client->surname;
                        $email = $remember_send_data->email;
                        $created_at = $remember_send_data->created_at;
                        $company_id = $client->company_id;
                        $company = Company::find($company_id);
                        if ($company) { 
                            $company->delete(); 
                        }

                        $client->delete(); 
                    }

                   
                    // Delete seller
                    $seller = Seller::where('user_id', $user_id)->first();
                    if ($seller) {
                        
                        $remember_send_data = User::where('id',$user_id)->with('seller')->first();
                        $name = $remember_send_data->seller->name;
                        $surname = $remember_send_data->seller->surname;
                        $email = $remember_send_data->email;
                        $created_at = $remember_send_data->created_at;
                        $company_id = $seller->company_id;
                        $company = Company::find($company_id);
                        if ($company) { 
                            $company->delete(); 
                        }

                        $image_company = Image_Company::where('company_id', $company_id)->first();
                        if ($image_company) {
                            $image_company->delete();
                        }

                        $seller->delete();
                    }

                    DeleteAcountEmail::dispatch($name, $surname, $email, $created_at);
                    $user->delete();

                    // Commit the transaction
                
                    

                    return response()->json(['success' => true, 'message' => 'Użytkownik został usunięty.'], 200, [], JSON_UNESCAPED_UNICODE);
                } else {
                    // Rollback the transaction
                    DB::rollBack();

                    return response()->json(['success' => false, 'message' => 'Nie znaleziono użytkownika'], 404, [], JSON_UNESCAPED_UNICODE);
                }
            
        }
        else
        {
            return response()->json(['success' => false, 'message' => 'Nie masz uprawnień do usunięcia tego użytkownika'], 403, [], JSON_UNESCAPED_UNICODE);
        }
    }

   
}
