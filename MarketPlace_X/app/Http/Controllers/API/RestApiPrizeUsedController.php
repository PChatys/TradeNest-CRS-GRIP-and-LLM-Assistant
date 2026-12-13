<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\PrizeUsedRequest;
use App\Models\Prize_Used;
use Illuminate\Http\Request;
use App\Http\Requests\UpdatePrizeUsedRequest;
use App\Models\Point;
use App\Models\Prize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\Seller;
use App\Models\Client;

class RestApiPrizeUsedController extends Controller
{

    protected $perPage = 20; // Number of records per page
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $prizes_used = Prize_Used::paginate($this->perPage);
        if( $prizes_used->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak użytych nagród w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{ return response()->json($prizes_used); }
       
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PrizeUsedRequest $request)
    {

        $user_id_session = Auth::id();
        if($user_id_session = $request->client_id && Client::where('user_id', $user_id_session)->exists())
        {
            $data = $request->validated();

            try {
                DB::beginTransaction();

                $prize = Prize::find($data['prize_id']);
                $points = Point::where('client_id', $data['client_id'])->where('seller_id', $prize->seller_id)->first();
                
                if ($points) {
                    if ($points->points >= $prize->min_points) {
                        // Subtract points from client
                        $points->points = $points->points - $prize->min_points;
                        $points->save();

                        // Add new prize used
                        $prizes_used = new Prize_Used();
                        $prizes_used->prize_id = $data['prize_id'];
                        $prizes_used->client_id = $data['client_id'];
                        $prizes_used->used_date = $data['used_date'];
                        $prizes_used->save();

                        DB::commit();
                        return response()->json(['success' => true, 'message' => 'Nagroda została dodana pomyślnie!'], 200, [], JSON_UNESCAPED_UNICODE);

                    } 
                    else { return response()->json(['success' => false, 'message' => 'Klient nie ma wystarczającej ilości punktów!'], 404, [], JSON_UNESCAPED_UNICODE); }
                } 
                else { return response()->json(['success' => false, 'message' => 'Klient nie ma wystarczającej ilości punktów!'], 404, [], JSON_UNESCAPED_UNICODE);}
            } 
            catch (\Exception $e) {
                
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Wystąpił błąd podczas przetwarzania transakcji.'], 500, [], JSON_UNESCAPED_UNICODE);
            }
        }
        else
        {
            return response()->json(['success' => false, 'message' => 'Nie masz uprawnień do dodawania nagród!'], 403, [], JSON_UNESCAPED_UNICODE);
        }
    }
    /**
     * Display the specified resource.
     */
    public function show(Prize_Used $prizes_Used)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id, UpdatePrizeUsedRequest $request)
    {
        //No update 
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_id_session = Auth::id();
        $client_id = Client::where('user_id', $user_id_session)->first()->client_id;
        $prizes_used = Prize_Used::find($id);
        if($prizes_used != null)
        {
            if($prizes_used->client_id != $client_id)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Nie masz uprawnień do usuwania nagród!'], JSON_UNESCAPED_UNICODE,403);    
            }
            $prizes_used->delete();
            return $responseContent = json_encode(['success' => true,'message' => 'Nagroda została usunięta pomyślnie!'], JSON_UNESCAPED_UNICODE,200);    
        }
        else{ return $responseContent = json_encode(['success' => false,'message' => 'Nagroda nie istnieje!'], JSON_UNESCAPED_UNICODE,404); }
    }
}
