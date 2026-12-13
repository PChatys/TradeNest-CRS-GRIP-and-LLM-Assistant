<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use App\Http\Requests\ClientIDRequest;
use App\Http\Requests\UserIDRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ClientsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $perPage = 20;
    public function index(Request $request)
    {
        $clients = Client::paginate($this->perPage);
        if($clients->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak klientów w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($clients); }
    }


    public function showClients(UserIDRequest $request)
    {

        $user_session_id = Auth::id();

        
        if($user_session_id == $request->user_id && Client::where('user_id', $request->user_id)->exists() || Employee::where('user_id', $user_session_id)->exists())
        {
                
            
            if(Client::where('user_id', $request->user_id)->exists()==false )
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Klient nie istnieje w bazie danych o podanym user_id!'], JSON_UNESCAPED_UNICODE,404);
            }
                
            $data = $request->validated();

            $user = User::with([
                'client.company', 
                'client'
            
            ])->where('id', $data['user_id'])->first();

            if($user === null)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Klient nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
            }

            return response()->json([
                'success' => true,
                'client' => $user,
                'company' => $user->company,
            ]);
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Odmowa dostępu do danych klienta!'], JSON_UNESCAPED_UNICODE,404);
        }
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Client $clients)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Client $clients)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        
    }


}
