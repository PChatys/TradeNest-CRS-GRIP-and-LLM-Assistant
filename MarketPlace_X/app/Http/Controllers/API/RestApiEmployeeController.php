<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmployeeIDRequest;
use App\Http\Requests\UserIDRequest;
use App\Models\Employee;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class RestApiEmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {

        $employees = Employee::with('user')->paginate(20);
        if($employees->isEmpty())
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak pracowników w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        else{  return response()->json($employees); }
    }

    public function showEmployee(UserIDRequest $request)
    {
        $data = $request->validated();
        $user_session_id = Auth::id();

       
        if($user_session_id == $request->user_id && Employee::where('user_id', $request->user_id)->exists() )
        {
            
        
            if(Employee::where('user_id', $request->user_id)->exists()==false)
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Pracownik nie istnieje w bazie danych o podanym employee_id!'], JSON_UNESCAPED_UNICODE,404);
            }

            $user = User::with([
                'employee',
            
            ])->where('id', $data['user_id'])->first();

            if($user === null){ return $responseContent = json_encode(['success' => false,'message' => 'Pracownik nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404); }

            return response()->json([
                'success' => true,
                'employee' => $user,
            ]);
        }
        else { return $responseContent = json_encode(['success' => false,'message' => 'Odmowa dostępu do danych pracownika!'], JSON_UNESCAPED_UNICODE,404); }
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
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
