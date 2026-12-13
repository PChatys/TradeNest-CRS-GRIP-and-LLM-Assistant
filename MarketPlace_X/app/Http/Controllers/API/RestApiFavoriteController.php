<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientIDRequest;
use App\Http\Requests\FavoriteIDRequest;
use App\Models\Favorite;
use Illuminate\Http\Request;
use App\Http\Requests\FavoriteRequest;
use App\Http\Requests\UserIDRequest;
use App\Models\User;
use App\Models\Client;
use Illuminate\Support\Facades\Auth;

class RestApiFavoriteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
        $favorites = Favorite::all();
        if($favorites->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak ulubionych produktów w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($favorites); }


    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FavoriteRequest $request)
    {
        
        $data = $request->validated();
        $client_id = Client::where('user_id',$data['user_id'])->first();
        if($client_id == null)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Klient nie został znaleziony!'], JSON_UNESCAPED_UNICODE,404);
        }
        $client_id = $client_id->client_id;
        $favorite = new Favorite(); 
        $favorite->client_id = $client_id;
        $favorite->product_id = $data['product_id'];
        $favorite->created_at = now();
        $favorite->save();
        return $responseContent = json_encode(['success' => true,'message' => 'Produkt został dodany do ulubionych pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
    }

    /**
     * Display the specified resource.
     */
    public function show(UserIDRequest $request)
    {
        $user_id_session = Auth::id();
        if($user_id_session != $request->user_id)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zasobu!'], JSON_UNESCAPED_UNICODE,403);
        }

        $data = $request->validated();
        $client_id = Client::where('user_id',$data['user_id'])->first();
        if($client_id == null)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Klient nie został znaleziony!'], JSON_UNESCAPED_UNICODE,200);
        }
        $client_id = $client_id->client_id;
        $favorites = Favorite::with([
            'product'=> function($query) {
                $query->select('product_id','name','price');
            },
        'product.image_product'=> function($query) {
            $query->orderBy('image_product_id', 'asc')->first();
        },
        ])->where('client_id', $client_id)->get();

        if($favorites->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak ulubionych produktów w bazie danych!'], JSON_UNESCAPED_UNICODE,200);
        }
        else{  return response()->json($favorites); }
    }
    

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Favorite $favorite)
    {
        // No update method
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FavoriteIDRequest $request)
    {
        $user_id_session = Auth::id();
        $data = $request->validated();
        $favorite = Favorite::find($data['favorite_id']);
        if($favorite != null)
        {
            if($user_id_session != $favorite->client->user_id)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zasobu!'], JSON_UNESCAPED_UNICODE,403);
            }
            $favorite->delete();
            return $responseContent = json_encode(['success' => true,'message' => 'Produkt został usunięty z ulubionych pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
        }
        else
        {
            return $responseContent = json_encode(['success' => true,'message' => 'Produkt nie został znaleziony'], JSON_UNESCAPED_UNICODE,404);
        }
    }
}
