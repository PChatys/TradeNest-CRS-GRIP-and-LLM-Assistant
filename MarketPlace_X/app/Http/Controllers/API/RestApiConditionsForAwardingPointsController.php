<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Conditions_For_Awarding_Points;
use Illuminate\Http\Request;
use App\Http\Requests\ConditionsForAwardingPointsRequest;
use App\Http\Requests\UpdateConditionsForAwardingPointsRequest;
use App\Models\Seller;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;

class RestApiConditionsForAwardingPointsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $perPage = 20;
    public function index()
    {
        $conditions_for_awarding_points = Conditions_For_Awarding_Points::select('id','seller_id','amount_divisor','points','start_date','end_date')->paginate($this->perPage);  //get
        if($conditions_for_awarding_points->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak warunków przyznawania punktów w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($conditions_for_awarding_points); }
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ConditionsForAwardingPointsRequest $request)
    {
        $user_id_session = Auth::id();
        $seller_id = Seller::where('user_id', $user_id_session)->first()->seller_id;
        if($user_id_session != $seller_id)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie może dodać warunków przyznawania punktów!'], JSON_UNESCAPED_UNICODE,404);
        }

        $data = $request->validated();
        $conditions_for_awarding_points = new Conditions_For_Awarding_Points();
        $conditions_for_awarding_points->seller_id = $data['seller_id'];
        $conditions_for_awarding_points->amount_divisor = $data['amount_divisor'];
        $conditions_for_awarding_points->points = $data['points'];
        $conditions_for_awarding_points->start_date = $data['start_date'];
        $conditions_for_awarding_points->end_date = $data['end_date'];
        $conditions_for_awarding_points->save();
        return $responseContent = json_encode(['success' => true,'message' => 'Warunki przyznawania punktów zostały dodane pomyślnie!'], JSON_UNESCAPED_UNICODE,200);    
    }
    

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $conditions_for_awarding_points = Conditions_For_Awarding_Points::select('id','seller_id','amount_divisor','points','start_date','end_date')->where('id',$id)->get();
        if($conditions_for_awarding_points->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Warunki przyznawania punktów nie istnieją!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{ return response()->json($conditions_for_awarding_points); }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id , UpdateConditionsForAwardingPointsRequest $request)
    {
        $user_id_session = Auth::id();
        $client_id = Seller::where('user_id', $user_id_session)->first()->seller_id;
        $conditions_for_awarding_points = Conditions_For_Awarding_Points::find($id);
        $data = $request->validated();

        if($conditions_for_awarding_points != null)
        {
            if($client_id != $conditions_for_awarding_points->seller_id );
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie może edytować warunków przyznawania punktów!'], JSON_UNESCAPED_UNICODE,404);
            }
            
            $conditions_for_awarding_points->seller_id = $data['seller_id']??$conditions_for_awarding_points->seller_id;
            $conditions_for_awarding_points->amount_divisor = $data['amount_divisor']??$conditions_for_awarding_points->amount_divisor;
            $conditions_for_awarding_points->points = $data['points']??$conditions_for_awarding_points->points;
            $conditions_for_awarding_points->start_date = $data['start_date']??$conditions_for_awarding_points->start_date;
            $conditions_for_awarding_points->end_date = $data['end_date']??$conditions_for_awarding_points->end_date;
            $conditions_for_awarding_points->save();
            return $responseContent = json_encode(['success' => true,'message' => 'Warunki przyznawania punktów zostały zaktualizowane pomyślnie!'], JSON_UNESCAPED_UNICODE,200);    
        }
        else{ return $responseContent = json_encode(['success' => false,'message' => 'Warunki przyznawania punktów nie istnieją!'], JSON_UNESCAPED_UNICODE,404); }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_id_session = Auth::id();
        $seller_id = Seller::where('user_id', $user_id_session)->first()->seller_id;
        $conditions_for_awarding_points = Conditions_For_Awarding_Points::find($id);
        if($conditions_for_awarding_points)
        {
            if($user_id_session != $conditions_for_awarding_points->seller_id || Employee::where('user_id', $user_id_session)->exists());
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie może usunąć warunków przyznawania punktów!'], JSON_UNESCAPED_UNICODE,404);
            }
            $conditions_for_awarding_points->delete();
            return $responseContent = json_encode(['success' => true,'message' => 'Warunki przyznawania punktów zostały usunięte pomyślnie!'], JSON_UNESCAPED_UNICODE,200);    
        }
        else{ return $responseContent = json_encode(['success' => false,'message' => 'Warunki przyznawania punktów nie istnieją!'], JSON_UNESCAPED_UNICODE,404); }
    }

    public function show_by_seller($id)
    {
        $conditions_for_awarding_points = Conditions_For_Awarding_Points::select('id','seller_id','amount_divisor','points','start_date','end_date')->where('seller_id',$id)->paginate($this->perPage);
        if($conditions_for_awarding_points->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak warunków przyznawania punktów dla danego sprzedawcy!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($conditions_for_awarding_points); }
    }
}
