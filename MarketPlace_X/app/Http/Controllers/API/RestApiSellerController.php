<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserIDRequest;
use App\Models\Seller;
use App\Models\Company;
use Illuminate\Http\Request;
use App\Http\Requests\SellerIDRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Employee;


class RestApiSellerController extends Controller
{
    protected $perPage = 20; // Number of records per page
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $sellers = Seller::with('company')->paginate($this->perPage);
        if($sellers->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak sprzedawców w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($sellers); }

        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Register is controler
    }

    /**
     * Display the specified resource.
     */
    public function show(UserIDRequest $request)
    {
        $data = $request->validated();

        $seller = Seller::with('company')->where('user_id', $data['user_id'])->first();

        if($seller === null)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }

        return response()->json([
            'success' => true,
            'seller' => $seller,
            'company' => $seller->company
        ]);
        
    }

    public function showUser(SellerIDRequest $request)
    {
        $data = $request->validated();

        $user = Seller::with([
            'company', 
            'user' => function ($query) 
            {
                $query->select('id'); 
            }
        
        ])->where('seller_id', $data['seller_id'])->first();

        if($user === null)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }

        return response()->json([
            'success' => true,
            'seller' => $user,
            'company' => $user->company,
        ]);
        
    }


    public function showUserbyUserID(UserIDRequest $request)
    {

        $user_session_id = Auth::id();

        
        if($user_session_id == $request->user_id && Seller::where('user_id', $request->user_id)->exists() || Employee::where('user_id', $user_session_id)->exists())
        {
                
            
            if(Seller::where('user_id', $request->user_id)->exists()==false )
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie istnieje w bazie danych o podanym user_id!'], JSON_UNESCAPED_UNICODE,404);
            }
                
            $data = $request->validated();

            $user = User::with([
                'seller.company', 
                'seller'
            
            ])->where('id', $data['user_id'])->first();

            if($user === null)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
            }

            return response()->json([
                'success' => true,
                'seller' => $user,
                'company' => $user->company,
            ]);
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Odmowa dostępu do danych Sprzedawca!'], JSON_UNESCAPED_UNICODE,404);
        }
        
    }
    
   

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Seller $sellers)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Seller $sellers)
    {
        //
    }
}
