<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientIDRequest;
use App\Http\Requests\RegisterEmployeeRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateUserDataRequest;
use App\Http\Requests\UserIDRequest;
use App\Jobs\SendVerificationEmail;
use App\Models\User;
use App\Models\Seller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Company;
use App\Models\Image_Company;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{

    protected $perPage = 20; // Number of records per page
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $users = User::paginate($this->perPage);
        return response()->json($users);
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
    public function show(User $user)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserDataRequest $request)
    {
        $user_session_id = Auth::id();
        $data = $request->validated();

        if($user_session_id == $data['id'] && Seller::where('user_id', $user_session_id)->exists() || $user_session_id == $data['id'] && Client::where('user_id', $user_session_id)->exists() || Employee::where('user_id', $user_session_id)->exists())
        {
            // walidation request
            $user = User::find($data['id']);
            // check if user exist
            if ($user) 
            {
                $request->merge(['type' => $user->type]);
                
                $data = $request->validated();

                // check type user
                $user_type = $user->type;
        
                if ($user_type == 1 || $user_type == 3 && $data['chose_account_type'] == 1) 
                { // typ client
                    $client = Client::where('user_id', $data['id'])->first();
                    if ($client) 
                    {
                        $client->name = $data['name'];
                        $client->surname = $data['surname'];
                        $client->street = $data['street'] ?? $client->street;
                        $client->house_number = $data['house_number'] ?? $client->house_number;
                        $client->apartment_number = $data['apartment_number'] ?? $client->apartment_number;
                        $client->city = $data['city'] ?? $client->city;
                        $client->zip_code = $data['zip_code'] ?? $client->zip_code;
                        $client->phone_number = $data['phone_number'] ?? $client->phone_number;
                        $client->save();
                    }

                }
                elseif ($user_type == 2 || $user_type == 3 && $data['chose_account_type'] == 2)  
                { // Type seller
                    
                    $seller = Seller::where('user_id', $data['id'])->first();
                    if ($seller) 
                    {
                        $seller->name = $data['name'] ?? $seller->name;
                        $seller->surname = $data['surname'] ?? $seller->surname;
                        $seller->phone_number = $data['phone_number'] ?? $seller->phone_number;
                        $seller->save();
        
                        $company = Company::where('company_id', $seller->company_id)->first();
                        if ($company) 
                        {
                            $company->name = $data['company_name'] ?? $company->name;
                            $company->street = $data['street'] ?? $company->street;
                            $company->house_number = $data['house_number'] ?? $company->house_number;
                            $company->local_number = $data['local_number'] ?? $company->local_number;
                            $company->city = $data['city'] ?? $company->city;
                            $company->zip_code = $data['zip_code'] ?? $company->zip_code;
                            $company->NIP = $data['NIP'] ?? $company->NIP;
                            $company->save();
                        }
                    }
                }

                elseif($user_type == 4)
                {
                    $employee = Employee::where('user_id', $data['id'])->first();
                    if ($employee) 
                    {
                        $employee->name = $data['name'] ?? $employee->name;
                        $employee->surname = $data['surname'] ?? $employee->surname;
                        $employee->street = $data['street'] ?? $employee->street;
                        $employee->house_number = $data['house_number'] ?? $employee->house_number;
                        $employee->apartment_number = $data['apartment_number'] ?? $employee->apartment_number;
                        $employee->city = $data['city'] ?? $employee->city;
                        $employee->zip_code = $data['zip_code'] ?? $employee->zip_code;
                        $employee->phone_number = $data['phone_number'] ?? $employee->phone_number;
                        $employee->save();
                    }
                }
                else{ return response()->json(['error' => 'Nie znaleziono uzytkownika'], 404); }
                $user->save();
                return response()->json(['message' => 'Uzytkownik zostal pomyslnie zaktualizowany'], 200);
            } 
            else{ return response()->json(['error' => 'Nie znaleziono uzytkownika'], 404); }
        }
        else{ return response()->json(['error' => 'Nie masz uprawnien do edycji tego uzytkownika'], 403); }
    }
    
    public function update_is_blocked(UserIDRequest $request)
    {
        $data = $request->validated();
        $user = User::find($data['user_id']);
        if ($user) 
        {
            if($user->is_blocked == 0)
            {
                $user->is_blocked = 1;
                $user->save();
                return response()->json(['message' => 'Uzytkownik zostal zablokowany'], 200);
            }
            else
            {
                $user->is_blocked = 0;
                $user->save();
                return response()->json(['message' => 'Uzytkownik zostal odblokowany'], 200);
            }
        } 
        else 
        {
            return response()->json(['error' => 'Nie znaleziono uzytkownika'], 404);
        }
    }






    public function NewRegisterEmployee(RegisterEmployeeRequest $request)
    {
        $data = $request->validated();
        $user_new = new User();
        $user_new->email = $data['email'];
        $user_new->password = Hash::make($data['password']);
        $user_new->role = "employee";
        $user_new->status = 1;
        $user_new->type = 4;
        $user_new->save(); // Save user to get the ID

        $employee = new Employee();
        $employee->user_id = $user_new->id;
        $employee->name = $data['name'];
        $employee->surname = $data['surname'];
        $employee->street = $data['street'];
        $employee->house_number = $data['house_number'];
        $employee->apartment_number = $data['apartment_number'] ?? null;
        $employee->city = $data['city'];
        $employee->zip_code = $data['zip_code'];
        $employee->phone_number = $data['phone_number'];
        $employee->save();


        if (!$user_new->save()) {
            return response()->json(['success' => false, 'message' => 'Nie udało się zapisać użytkownika'], 500);
        }

        $user = User::find($user_new->id);

        if(!$user) {
            return response()->json(['success' => false, 'message' => 'Nie znaleziono użytkownika'], 404);
        }

        SendVerificationEmail::dispatch($user);
        return response()->json(['success' => true, 'message' => 'Uzytkownik zostal pomyslnie utworzony'], 200);
    }



    public function showClients(ClientIDRequest $request)
    {
        $data = $request->validated();

        $user = Client::with([
            'company', 
            'user' => function ($query) 
            {
                $query->select('id'); 
            }
        
        ])->where('client_id', $data['client_id'])->first();

        if($user === null)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Sprzedawca nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }

        return response()->json([
            'success' => true,
            'client' => $user,
            'company' => $user->company,
        ]);
        
    }

    /**
     * Remove the specified resource from storage.
     */
    
}
