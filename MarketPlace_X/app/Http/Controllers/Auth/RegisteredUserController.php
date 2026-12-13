<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Client;
use App\Models\Seller;
use App\Models\Company;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log; 
use App\Models\Image_Company;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UserIDRequest;
use App\Models\Shipping_Address_List;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\UserDetailsRequest;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse{
        //Check user account type
        $user_account_type = $request->user_type;

        //Conver phone number to international format
        $phone_numer = $request->phone_number;
        $country_code = $request->country_code;
        $phone_number = $country_code .' '. $phone_numer;

        $request->validate([
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);
        
        $personalData = $request->only([
            'name' => 'required|string|max:20',
            'surname' => 'required|string|max:50',
            'phone_number' => 'nullable|string|max:15',
        ]);

        //Create user
        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'type' => $user_account_type == 'clients' ? 1 : 2,
        ]);

        if($user_account_type == 'clients'){
            //Create client with user_id
            Client::create([
                'user_id' => $user->id, 
                'name' => $request->name,
                'surname' => $request->surname,
                'street' => $request->street,
                'phone_number' => $phone_number,
                
            ]);

        
        }
        else if($user_account_type == 'sellers'){

            $companyData = $request->only([
                'company_name' => 'required|string|max:50',
                'street' => 'required|string|max:50',
                'house_number' => 'required|integer',
                'local_number' => 'required|integer',
                'city' => 'required|string|max:50',
                'zip_code' => 'required|string|max:10',
                'NIP' => 'required|string|max:20',
            ]);
            
           $company =  Company::create([
                'name' => $request->company_name,
                'street' => $request->street,
                'house_number' => $request->house_number,
                'local_number' => $request->local_number,
                'city' => $request->city,
                'zip_code' => $request->zip_code,
                'NIP' => $request->NIP,
            ]);

            //Create seller with user_id
            Seller::create([
                'user_id' => $user->id, 
                'company_id' => $company->company_id,
                'name' => $request->name,
                'surname' => $request->surname,
                'phone_number' => $phone_number,
            ]);

            Image_Company::create([
                'company_id' => $company->company_id,
                'image' => 'default.jpg',
            ]);
            
        }
        else{   return redirect()->back()->with('error', 'Nieprawidłowy rodzaj konta użytkownika'); }
    
        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    public function store_api(RegisterRequest $request){
        $myAPI_URL = 'http://127.0.0.1:8000/api/register/new';
        $response = Http::post($myAPI_URL, $request->all());
        return $response->json();
    }

        

    public function add_other_type_account(UserDetailsRequest $request)
{
    $user_id_sesion = Auth::id();
    if(Seller::where('user_id',$user_id_sesion)->exists() && $request->user_id == $user_id_sesion || Client::where('user_id',$user_id_sesion)->exists() && $request->user_id == $user_id_sesion)
    {
        // Rozpoczynamy transakcję
        DB::beginTransaction();

        try {
            
            $check_account_type = User::where('id', $request->user_id)
                ->with('seller.company', 'client.company')
                ->first();

            $responseMessage = ''; 

        
            if ($check_account_type->type == 1) {

                if ($check_account_type->client->company != null) {
                
                    
                    $seller = Seller::create([
                        'user_id' => $request->user_id,
                        'company_id' => $check_account_type->client->company->company_id,
                        'name' => $check_account_type->client->name,
                        'surname' => $check_account_type->client->surname,
                        'phone_number' => $check_account_type->client->phone_number,
                    ]);
                    $responseMessage = 'Twoje konto zostało rozszerzone o konto sprzedającego.';
                } 
                else {
                    $company = Company::create([
                        'name' => $request->company_name,
                        'street' => $request->street,
                        'house_number' => $request->house_number,
                        'local_number' => $request->local_number ?? null,
                        'city' => $request->city,
                        'zip_code' => $request->zip_code,
                        'NIP' => $request->NIP,
                    ]);

                    
                
                    $seller = Seller::create([
                        'user_id' => $request->user_id,
                        'company_id' => $company->company_id,
                        'name' => $check_account_type->client->name,
                        'surname' => $check_account_type->client->surname,
                        'phone_number' => $check_account_type->client->phone_number,
                    ]);

                    $responseMessage = 'Twoje konto zostało rozszerzone o konto sprzedającego z nową firmą.';
                }

                $check_account_type->type = 3;
                $check_account_type->save();
            }

        
            if ($check_account_type->type == 2) {
                $client = Client::create([
                    'user_id' => $request->user_id,
                    'name' => $check_account_type->seller->name,
                    'surname' => $check_account_type->seller->surname,
                    'street' => $check_account_type->seller->company->street,
                    'house_number' => $check_account_type->seller->company->house_number,
                    'appartment_number' => $check_account_type->seller->company->local_number ?? null,
                    'phone_number' => $check_account_type->seller->phone_number,
                    'city' => $check_account_type->seller->company->city,
                    'zip_code' => $check_account_type->seller->company->zip_code,
                    'company_id' => $check_account_type->seller->company->company_id,
                ]);
                
                $shipping_addresses_list = Shipping_Address_List::create([
                    'user_id' => $request->user_id,
                    'name' => $check_account_type->seller->name,
                    'surname' => $check_account_type->seller->surname,
                    'phone_number' => $check_account_type->seller->phone_number,
                    'street' => $check_account_type->seller->company->street,
                    'house_number' => $check_account_type->seller->company->house_number,
                    'apartment_number' => $check_account_type->seller->company->local_number,
                    'city' => $check_account_type->seller->company->city,
                    'zip_code' => $check_account_type->seller->company->zip_code,
                    'company_name' => $check_account_type->seller->company->name,
                    'NIP' => $check_account_type->seller->company->NIP,
                ]);

                $responseMessage = 'Twoje konto zostało rozszerzone o konto kupującego.';

                $check_account_type->type = 3;
                $check_account_type->save();
            }
            else if($check_account_type->type == 3){
                return response()->json(['error' => 'Konto użytkownika zostało już rozszerzone.'], 400);
            }

            DB::commit();            
            return response()->json(['message' => $responseMessage], 200);
        } catch (\Exception $e) {
        
            DB::rollBack();
            return response()->json(['error' => 'Coś poszło nie tak! Spróbuj ponownie.', 'exception' => $e->getMessage()], 500);
        }
    }
    else{ return  $responseContent = json_encode(['success' => true,'message' => 'Nie masz uprawnień do dodania konta użytkownika'], JSON_UNESCAPED_UNICODE,404); }
}



    
}
