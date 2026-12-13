<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Prize;
use Illuminate\Http\Request;
use App\Http\Requests\PrizeRequest;
use App\Http\Requests\UpdatePrizeRequest;
use App\Models\Prize_Used;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;

class RestApiPrizesController extends Controller
{

    protected $perPage = 20;  // Number of records per page
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $prizes = Prize::select('prize_id','seller_id','min_points','type_discount','discount','name','start_date','end_date')->paginate($this->perPage);
        if( $prizes->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak nagród w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{ return response()->json($prizes); }
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PrizeRequest $request)
    {
        $user_session_id = Auth::id();
        if($user_session_id!= $request->seller_id)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak uprawnień do dodania nagrody!'], JSON_UNESCAPED_UNICODE,403);
        }   

        $data = $request->validated();
        $prizes = new Prize();
        $prizes->seller_id = $data['seller_id'];
        $prizes->min_points = $data['min_points'];
        $prizes->type_discount = $data['type_discount'];
        $prizes->discount = $data['discount'];
        $prizes->name = $data['name'];
        $prizes->start_date = $data['start_date'];
        $prizes->end_date = $data['end_date'];
        $prizes->save();
        return $responseContent = json_encode(['success' => true,'message' => 'Nagroda została dodana pomyślnie!'], JSON_UNESCAPED_UNICODE,200);    

    
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $prizes = Prize::select('prize_id','seller_id','min_points','type_discount','discount','name','start_date','end_date')->where('id',$id)->paginate($this->perPage);
        if($prizes->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak nagrody w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{ return response()->json($prizes); }   
        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id, UpdatePrizeRequest $request)
    {
        $user_session_id = Auth::id();
        
        $data = $request->validated();
        $prizes = Prize::find($id);
        if($prizes != null)
        {

            if($user_session_id!= $prizes->seller_id)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Brak uprawnień do edycji nagrody!'], JSON_UNESCAPED_UNICODE,403);
            }

            $prizes->seller_id = $data['seller_id']??$prizes->seller_id;
            $prizes->min_points = $data['min_points']??$prizes->min_points;
            $prizes->type_discount = $data['type_discount']??$prizes->type_discount;
            $prizes->discount = $data['discount']??$prizes->discount;
            $prizes->name = $data['name']??$prizes->name;
            $prizes->start_date = $data['start_date']??$prizes->start_date;
            $prizes->end_date = $data['end_date']??$prizes->end_date;
            $prizes->save();

            return $responseContent = json_encode(['success' => true,'message' => 'Nagroda została zaktualizowana pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
        }
        else
        {
            return $responseContent = json_encode(['success' => true,'message' => 'Nagroda nie została znaleziona'], JSON_UNESCAPED_UNICODE,404);
        }     
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_session_id = Auth::id();
        $prizes = Prize::find($id);
        if ($prizes != null) 
        {
            if($user_session_id== $prizes->seller_id || Employee::where('user_id', $user_session_id)->exists())
            {
                $prize_used = Prize_Used::where('prize_id', $id)->get();
                if ($prize_used->isNotEmpty()) 
                {
                    $prize_used->each(function($prize) { $prize->delete(); });
                }
                $prizes->delete();
                return $responseContent = json_encode(['success' => true,'message' => 'Nagroda została usunięta pomyślnie!'], JSON_UNESCAPED_UNICODE,200);
            }
            else{ return $responseContent = json_encode(['success' => false,'message' => 'Brak uprawnień do usunięcia nagrody!'], JSON_UNESCAPED_UNICODE,403); }
        }
        else{ return $responseContent = json_encode(['success' => true,'message' => 'Nagroda nie została znaleziona'], JSON_UNESCAPED_UNICODE,404); }
    }

    public function show_by_seller($id)
    {
        $prizes = Prize::select('prize_id','seller_id','min_points','type_discount','discount','name','start_date','end_date')->where('seller_id',$id)->paginate($this->perPage);
        if($prizes->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak nagród dla danego sprzedawcy w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{ return response()->json($prizes); }   
    }
}
