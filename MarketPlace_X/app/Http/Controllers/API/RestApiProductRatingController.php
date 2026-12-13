<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRatingRequest;
use App\Models\Product_Rating;
use Illuminate\Http\Request;
use App\Models\User;
use App\Http\Requests\UpdateProductRatingRequest;
use App\Http\Requests\PrdouctIDRequest;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Seller;
use Illuminate\Support\Facades\Auth;

class RestApiProductRatingController extends Controller
{

    protected $perPage = 7;  // Number of records per page
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $rating_products = Product_Rating::with([
            'user.client' => function ($query) {
                $query->select('client_id', 'name', 'surname', 'user_id', 'phone_number');
            },
            'user' => function ($query) {
                $query->select('id', 'email'); 
            }
            ])->orderBy('created_at', 'desc')->paginate($this->perPage);
        if($rating_products->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak opinii w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($rating_products); }
       

    // Sprawdź, czy dane są poprawnie ładowane
   
        
        
    }



    public function show_rating_by_product_id(PrdouctIDRequest $request)
    {
        $data = $request->validated();
        $rating_product = Product_Rating::with([
            
        ])->where('product_id',$data['product_id'])->select('rating')->get();
        
        if($rating_product->isNotEmpty())
        {
            return response()->json($rating_product);
        }
        else{ return  $responseContent = json_encode(['success' => true,'message' => 'Nie znaleziono opini dla danego produktu'], JSON_UNESCAPED_UNICODE,200); }

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProductRatingRequest $request)
    {
        $user_id_sesion = Auth::id();

        if(Employee::where('user_id',$user_id_sesion)->exists() || Client::where('user_id',$user_id_sesion)->exists() && $request->user_id == $user_id_sesion)
        {

            $data = $request->validated();

            $rating_product = new Product_Rating();
            $rating_product->product_id = $data['product_id'];
            $rating_product->user_id = $data['user_id'];
            $rating_product->rating = $data['rating'];
            $rating_product->content = $data['content']?? null;
            $rating_product->save();
            return  $responseContent = json_encode(['success' => true,'message' => 'Opinia zostala wysawiona pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
        }
        else
        {
            return  $responseContent = json_encode(['success' => true,'message' => 'Nie masz uprawnień do dodania opinii'], JSON_UNESCAPED_UNICODE,404);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $rating_product = Product_Rating::with([
            'user.client' => function ($query) {
                $query->select('client_id', 'name', 'surname', 'user_id', 'phone_number');
            },
            'user' => function ($query) {
                $query->select('id', 'email'); 
            }
        ])->find($id);
        if($rating_product != null){ return response()->json($rating_product); }
        else{ return  $responseContent = json_encode(['success' => true,'message' => 'Opinia nie została znaleziona'], JSON_UNESCAPED_UNICODE,200); }
        

    
    }

    public function show_by_id_product($id)
    {
        $rating_product = Product_Rating::with([
            'user.client' => function ($query) {
                $query->select('client_id', 'name', 'surname', 'user_id', 'phone_number');
            },
            'user' => function ($query) {
                $query->select('id', 'email'); 
            }
        ])->where('product_id',$id)->orderBy('created_at', 'desc')->paginate($this->perPage);
        
        if($rating_product->isNotEmpty())
        {
            return response()->json($rating_product);
        }
        else
        {
            return  $responseContent = json_encode(['success' => true,'message' => 'Nie znaleziono opini dla danego produktu'], JSON_UNESCAPED_UNICODE,200);
        }

    
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id, UpdateProductRatingRequest $request)
    {
        $user_id_sesion = Auth::id();

        $data = $request->validated();
        $product_rating = Product_Rating::find($id);
        if($product_rating != null)
        {
            if($product_rating->user_id == $user_id_sesion || Employee::where('user_id',$user_id_sesion)->exists())
            {
                $product_rating->product_id = $data['product_id'] ?? $product_rating->product_id;
                $product_rating->user_id = $data['user_id'] ?? $product_rating->user_id;
                $product_rating->rating = $data['rating'] ?? $product_rating->rating;
                $product_rating->content = $data['content'] ?? $product_rating->content;
                $product_rating->save();
                return  $responseContent = json_encode(['success' => true,'message' => 'Opinia została zaktualizowana pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
            }
            else{ return  $responseContent = json_encode(['success' => true,'message' => 'Nie masz uprawnień do zaktualizowania tej opinii'], JSON_UNESCAPED_UNICODE,404); }
            
        }
        else
        {
            return  $responseContent = json_encode(['success' => true,'message' => 'Opinia nie została zaktualizowana'], JSON_UNESCAPED_UNICODE,404);
            
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_id_sesion = Auth::id();

    
        $rating_product = Product_Rating::find($id);

            if($rating_product != null)
            {
                if($rating_product->user_id == $user_id_sesion || Employee::where('user_id',$user_id_sesion)->exists() || 
                    Seller::where('user_id', $user_id_sesion)->whereHas('product', function($query) use ($rating_product) {$query->where('product_id', $rating_product->product_id);})->exists())
                {
                    $rating_product->delete();
                    return  $responseContent = json_encode(['success' => true,'message' => 'Opinia została usunięta pomyślnie'], JSON_UNESCAPED_UNICODE,200);
                }
                else{ return  $responseContent = json_encode(['success' => true,'message' => 'Nie masz uprawnień do usunięcia tej opinii'], JSON_UNESCAPED_UNICODE,404); }
                
            }
            return  $responseContent = json_encode(['success' => true,'message' => 'Opinia nie została znaleziona'], JSON_UNESCAPED_UNICODE,404);
       
    }
}
