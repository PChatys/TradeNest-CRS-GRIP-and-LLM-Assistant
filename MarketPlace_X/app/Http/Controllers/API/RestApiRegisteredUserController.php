<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\Client;
use App\Models\Seller;
use App\Models\Company;
use App\Models\Image_Company;

class RestApiRegisteredUserController extends Controller
{
    public function NewRegister(RegisterRequest $request)
    {
        $defult_image = 'default.jpg';

        // Validate and get the validated data 
        $data = $request->validated();
        //Check user account type
        $user_account_type = $request->user_type;

        //Conver phone number to international format
        $phone_numer = $request->phone_number;
        $country_code = $request->country_code;
        $phone_number = $country_code .' '. $phone_numer;
        // Create a new user
        $user_new = new User();
        $user_new->email = $data['email'];
        $user_new->password = Hash::make($data['password']);
        $user_new->type = ($user_account_type === 'clients') ? 1 : 2;
        $user_new->save(); // Save user to get the ID

        if ($user_account_type == 'clients') {
            // Create client record associated with the user
            $user_new_clients = new Client();
            $user_new_clients->user_id = $user_new->id;
            $user_new_clients->name = $data['name'];
            $user_new_clients->surname = $data['surname'];
            $user_new_clients->phone_number = $phone_number;
            $user_new_clients->save();
        } elseif ($user_account_type == 'sellers') {
            // Create a company first
            $user_new_company = new Company();
            $user_new_company->name = $data['company_name'];
            $user_new_company->street = $data['street'];
            $user_new_company->house_number = $data['house_number'];
            $user_new_company->local_number = $data['local_number'];
            $user_new_company->city = $data['city'];
            $user_new_company->zip_code = $data['zip_code'];
            $user_new_company->NIP = $data['NIP'];
            $user_new_company->save(); // Save company to get the ID

            // Create seller record associated with the user and company
            $user_new_sellers = new Seller();
            $user_new_sellers->user_id = $user_new->id;
            $user_new_sellers->company_id = $user_new_company->company_id;
            $user_new_sellers->name = $data['name'];
            $user_new_sellers->surname = $data['surname'];
            $user_new_sellers->phone_number = $phone_number;
            $user_new_sellers->save();



            $user_new_image_company = new Image_Company();
                $user_new_image_company->company_id = $user_new_company->company_id;
                $user_new_image_company->image = $defult_image ;
                $user_new_image_company->save();
        }

        return response()->json(['success' => true, 'message' => 'Uzytkownik zostal pomyslnie utworzony'], 200);
    }
}






      