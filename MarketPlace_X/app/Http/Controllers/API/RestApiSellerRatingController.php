<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\SellerIDRatingRequest;
use App\Http\Requests\SellerRatingRequest;
use App\Http\Requests\UpdateSellerRatingRequest;
use App\Models\Seller_Rating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Client;
use App\Models\Employee;

class RestApiSellerRatingController extends Controller
{

    protected $perPage = 20; // Number of records per page
    
    /**
     * Display a listing of the resource.
     */
    public function index()
{
    $rating_sellers = Seller_Rating::with([
        'user.client' => function ($query) {
            $query->select('client_id', 'name', 'surname', 'user_id', 'phone_number');
        },
        'user' => function ($query) {
            $query->select('id', 'email'); 
        }
    ])->orderBy('created_at', 'desc')->paginate($this->perPage);

    if ($rating_sellers->isEmpty()) { return response()->json(['success' => false, 'message' => 'Brak opinii w bazie danych!'], 404, [], JSON_UNESCAPED_UNICODE);}
    else { return response()->json($rating_sellers); }
}


public function show_rating_by_seller_id(SellerIDRatingRequest $request)
{
    $data = $request->validated();
    $rating_seller = Seller_Rating::with([
        
    ])->where('seller_id',$data['seller_id'])->select('rating')->get();
    
    if($rating_seller->isNotEmpty())
    {
        return response()->json($rating_seller);
    }
    else{ return  $responseContent = json_encode(['success' => true,'message' => 'Nie znaleziono opini dla danego sprzedawcy'], JSON_UNESCAPED_UNICODE,200); }
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(SellerRatingRequest $request)
    {
        $user_id_session = Auth::id();
        $data = $request->validated();

        if(Client::where('user_id', $user_id_session)->exists() || Employee::where('user_id', $user_id_session)->exists())
        {
            
            // Filter tags Html very Important !!!!
            $data['content'] = strip_tags($data['content']);

            $rating_seller = new Seller_Rating();
            $rating_seller->seller_id = $data['seller_id'];
            $rating_seller->user_id = $data['user_id'];
            $rating_seller->rating = $data['rating'];
            $rating_seller->content = $data['content'];
            $rating_seller->save();
            return $responseContent = json_encode(['success' => true,'message' => 'Opinia została wysłana pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Nie masz uprawnień do wystawienia opinii!'], JSON_UNESCAPED_UNICODE,403);
        }

    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $rating_seller = Seller_Rating::with([
            'user.client' => function ($query) {
                $query->select('client_id', 'name', 'surname', 'user_id', 'phone_number');
            },
            'user' => function ($query) {
                $query->select('id', 'email'); 
            }
        ])->orderBy('created_at', 'desc')->find($id);
        if($rating_seller == null){ return $responseContent = json_encode(['success' => false,'message' => 'Opinia nie istnieje!'], JSON_UNESCAPED_UNICODE,404); }

        else{  return response()->json($rating_seller); }
    }

    public function show_by_id_seller($id)
    {
        $rating_seller = Seller_Rating::with([
            'user.client' => function ($query) {
                $query->select('client_id', 'name', 'surname', 'user_id', 'phone_number');
            },
            'user' => function ($query) {
                $query->select('id', 'email'); 
            }
        ])->where('seller_id', $id)->orderBy('created_at', 'desc')->paginate($this->perPage);
        if($rating_seller->isEmpty()){ return $responseContent = json_encode(['success' => false,'message' => 'Brak opinii w bazie danych!'], JSON_UNESCAPED_UNICODE,200); }

        else{  return response()->json($rating_seller); }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id , UpdateSellerRatingRequest $request)
    {
        $user_id_session = Auth::id();
        $data = $request->validated();
        $rating_seller = Seller_Rating::find($id);

       if($rating_seller!= null)
       {
            if( $rating_seller->user_id != $user_id_session)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Nie masz uprawnień do zaktualizowania tej opinii!'], JSON_UNESCAPED_UNICODE,403);
            }

            $rating_seller->seller_id = $data['seller_id'] ?? $rating_seller->seller_id;
            $rating_seller->user_id = $data['user_id'] ?? $rating_seller->user_id;
            $rating_seller->rating = $data['rating'] ?? $rating_seller->rating;
            $rating_seller->content = $data['content'] ?? $rating_seller->content;
            $rating_seller->save();
            return $responseContent = json_encode(['success' => true,'message' => 'Opinia została zaktualizowana pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
       }
       else{ return $responseContent = json_encode(['success' => false,'message' => 'Opinia nie istnieje!'], JSON_UNESCAPED_UNICODE,404); }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_id_session = Auth::id();

        $rating_seller = Seller_Rating::find($id);

        if($rating_seller != null)
        {
            if($rating_seller->user_id != $user_id_session || Employee::where('user_id', $user_id_session)->exists())
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Nie masz uprawnień do usunięcia tej opinii!'], JSON_UNESCAPED_UNICODE,403);
            }
            $rating_seller->delete();
            return $responseContent = json_encode(['success' => true,'message' => 'Opinia została usunięta pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
        }
        else{ return $responseContent = json_encode(['success' => false,'message' => 'Opinia nie istnieje!'], JSON_UNESCAPED_UNICODE,404); }
    }
}
