<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingAddressUserIDRequest;
use App\Http\Requests\UpdateShippingAddressRequest;
use App\Http\Requests\ShippingAddressIDRequest;
use App\Http\Requests\ShippingAddressListRequest;
use App\Models\Shipping_Address_List;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Employee;
use Illuminate\Support\Facades\Auth;

class RestApiShippingAddressListController extends Controller
{

    protected $count_Address = 3;  // Max number of addresses
    protected $perPage = 20; // Number of records per page
    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        $shipping_address = Shipping_Address_List::paginate($this->perPage)->select('shipping_address_id','name','surname','phone_number','street','house_number','apartment_number','city','zip_code','company_name','NIP');
        if($shipping_address->isEmpty())
        {
            return response()->json(['success' => false,'message' => 'Brak adresów w bazie danych!'],404);
        }
        return response()->json(['success' => true,'data' => $shipping_address],200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ShippingAddressListRequest $request)
    {
        $user_session_id = Auth::id();

        if($user_session_id == $request->user_id && Client::where('user_id', $user_session_id)->exists() || Employee::where('user_id',$user_session_id)->exisis())
        {
            
            $data = $request->validated();

            $count = Shipping_Address_List::where('user_id', $data['user_id'])->count();

            if($count >= $this->count_Address){ return $responseContent = json_encode(['success' => false,'message' => 'Możesz dodać maksymalnie '. $this->count_Address .' adresów!'], JSON_UNESCAPED_UNICODE,404); }

            $query = Shipping_Address_List::where('user_id', $data['user_id'])->where('name', $data['name'])->where('surname', $data['surname'])->where('street', $data['street'])->where('house_number', $data['house_number'])->where('city', $data['city'])->where('zip_code', $data['zip_code']);
            

            if (isset($data['apartment_number']) && $data['apartment_number'] != null) { $query->where('apartment_number', $data['apartment_number']); }

            if (isset($data['phone_number']) && $data['phone_number'] != null) {  $query->where('phone_number', $data['phone_number']); }

            $search_shopping_addres = $query->get();

            

            if(!$search_shopping_addres->isEmpty()) { return $responseContent = json_encode(['success' => false,'message' => 'Adres już istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404); }


            $shipping_address = new Shipping_Address_List();
            $shipping_address->user_id = $data['user_id'];
            $shipping_address->name = $data['name'];
            $shipping_address->surname = $data['surname'];
            $shipping_address->phone_number = $data['phone_number'] ?? null;
            $shipping_address->street = $data['street'];
            $shipping_address->house_number = $data['house_number'];
            $shipping_address->apartment_number = $data['apartment_number'] ?? null;
            $shipping_address->city = $data['city'];
            $shipping_address->zip_code = $data['zip_code'];
            $shipping_address->company_name = $data['company_name'] ?? null;
            $shipping_address->NIP = $data['NIP'] ?? null;
            $shipping_address->save();

            $client = Client::find($data['user_id']);
            if($client->street == null && $client->house_number == null && $client->apartment_number == null && $client->city == null && $client->zip_code == null)
            {
                $client->street = $data['street'];
                $client->house_number = $data['house_number'];
                $client->apartment_number = $data['apartment_number'] ?? null;
                $client->city = $data['city'];
                $client->zip_code = $data['zip_code'];
                $client->save();
            }
            return $responseContent = json_encode(['success' => true,'message' => 'Adres został dodany!'], JSON_UNESCAPED_UNICODE,200);
        }
        else 
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zasobu!'], JSON_UNESCAPED_UNICODE,403);
        }
    }
    
    /**
     * Display the specified resource.
     */
    public function show_by_user_id(ShippingAddressUserIDRequest $request)
    {
        $user_session_id = Auth::id();

        $data = $request->validated();

        $shipping_address = Shipping_Address_List::where('user_id',$data['user_id'])->select('shipping_address_id','name','surname','phone_number','street','house_number','apartment_number','city','zip_code','company_name','NIP')->get();
        if($shipping_address->isEmpty())
        {
            if($user_session_id != $data['user_id'] && Client::where('user_id',$user_session_id)->exisis() || Employee::where('user_id',$user_session_id)->exisis())
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zasobu!'], JSON_UNESCAPED_UNICODE,403);
            }
            return $responseContent = json_encode(['success' => false,'message' => 'Brak adresów w bazie danych!'], JSON_UNESCAPED_UNICODE,200);
        }
        return response ()->json(['success' => true,'data' => $shipping_address],200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateShippingAddressRequest $request)
    {
        $user_session_id = Auth::id();
        $data = $request->validated();

        $shipping_address = Shipping_Address_List::find($data['shipping_address_id']);

        if($user_session_id != $shipping_address->user_id)
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zasobu!'], JSON_UNESCAPED_UNICODE,403);
        }

        $shipping_address->name = $data['name'] ?? $shipping_address->name;
        $shipping_address->surname = $data['surname'] ?? $shipping_address->surname;
        $shipping_address->phone_number = $data['phone_number'] ?? $shipping_address->phone_number;
        $shipping_address->street = $data['street'] ?? $shipping_address->street;
        $shipping_address->house_number = $data['house_number'] ?? $shipping_address->house_number;
        $shipping_address->apartment_number = $data['apartment_number'] ?? $shipping_address->apartment_number;
        $shipping_address->city = $data['city'] ?? $shipping_address->city;
        $shipping_address->zip_code = $data['zip_code'] ?? $shipping_address->zip_code;
        $shipping_address->company_name = $data['company_name'] ?? $shipping_address->company_name;
        $shipping_address->NIP = $data['NIP'] ?? $shipping_address->NIP;
        $shipping_address->save();

        return $responseContet = json_encode(['success' => true,'message' => 'Adres został zaktualizowany!'], JSON_UNESCAPED_UNICODE,200); 
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ShippingAddressIDRequest $request)
    {
        $user_session_id = Auth::id();
        $data = $request->validated();

        $shipping_address = Shipping_Address_List::where('shipping_address_id',$data['shipping_address_id']);
        if(!$shipping_address)
        {   
            if(Client::where('user_id',$user_session_id)->exisis()  && $shipping_address->user_id != $user_session_id|| Employee::where('user_id',$user_session_id)->exisis())
            {
                return $responseContent = json_encode(['success' => false,'message' => 'Brak dostępu do zasobu!'], JSON_UNESCAPED_UNICODE,403);
            }
            return $responseContent = json_encode(['success' => false,'message' => 'Adres dostawy nie istnieje w bazie danych!'], JSON_UNESCAPED_UNICODE,404);
        }
        $shipping_address->delete();
        return $responseContent = json_encode(['success' => true,'message' => 'Adres dostawy został usunięty!'], JSON_UNESCAPED_UNICODE,200);
    }
}
