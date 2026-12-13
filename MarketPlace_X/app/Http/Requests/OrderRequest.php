<?php

namespace App\Http\Requests;

use App\Models\Shopping_Session;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use App\Models\Content_Basket;



class OrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    /*
    public function authorize(): bool
    {
        return false;
    }
        */

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Retrieve the user type from the request data
        
        // Base validation rules
        $rules = [
            /* TO ZOSTANIE WYKORZYTSANE JAK PODŁĄCZYMY ZEWNĘTRZNE API Z FIRMĄ KURIERSKĄ !!!
            'sellers' => 'required|array',
            'sellers.*.seller_id' => 'required|integer|exists:users,id',
            'sellers.*couries_id' => 'required|integer|exists:couriers,id',
            'sellers.*couries.*.address' => 'required|string|max:255',
            'sellers.*couries.*.city' => 'required|string|max:255',
            'sellers.*couries.*.postal_code' => 'required|string|max:255',
            'sellers.*couries.*.phone' => 'required|string|max:255',
            'sellers.*couries.*.email' => 'required|email',
            'sellers.*couries.*.price' => 'required|numeric',
            */
            
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    // Check if the user has a shopping session
                    $shoppingSessionExists = Shopping_Session::where('user_id', $value)->exists();
                    if ($shoppingSessionExists) 
                    {
                        
                        // Check if the shopping session has items in the basket
                        $hasItems = Content_Basket::join('basket', 'content_basket.basket_id', '=', 'basket.basket_id')
                                                ->join('shopping_sessions', 'basket.session_id', '=', 'shopping_sessions.session_id')
                                                ->where('shopping_sessions.user_id', $value)
                                                ->exists();
                        if(!$hasItems) 
                        {
                            $fail('Koszyk jest pusty dla podanego użytkownika.');
                        }
                    }
                    else{ $fail('Koszyk nie istnieje dla podanego użytkownika.'); }
                }
        
            ],

            'name' => 'required|string|max:20',
            'surname' => 'required|string|max:50',
            'phone_number' => 'nullable|string|max:15',
            'street' => 'required|string|max:50',
            'house_number' => 'required|string|max:15',
            'apartment_number' => 'nullable|string|max:15',
            'city' => 'required|string|max:50',
            'zip_code' => 'required|string|max:10',
            'company_name' => 'nullable|string|max:50',
            'NIP' => 'nullable|string|max:20',
            'delivery_type' => 'array'
        ];
        


        return $rules;
    }

    public function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();
        $response = response()->json([
            'success' => false,
            'message' => 'Błąd walidacji danych!',
            'data' => $errors
        ]);
    
       
        $responseContent = json_encode([
            'success' => false,
            'message' => 'Błąd walidacji danych!',
            'data' => $errors
        ], JSON_UNESCAPED_UNICODE);
    
        throw new HttpResponseException(response($responseContent, 422, [
            'Content-Type' => 'application/json; charset=utf-8'
        ]));
    }

    public function messages()
    {
        
        $rules= [

            'user_id.required' => 'Użytkownik jest wymagany',
            'user_id.integer' => 'Użytkownik musi być liczbą całkowitą',
            'user_id.exists' => 'Użytkownik nie istnieje',

            'name.required' => 'Imię jest wymagane',
            'name.string' => 'Imię musi być ciągiem znaków',
            'name.max' => 'Imię nie może być dłuższe niż 20 znaków',

            'surname.required' => 'Nazwisko jest wymagane',
            'surname.string' => 'Nazwisko musi być ciągiem znaków',
            'surname.max' => 'Nazwisko nie może być dłuższe niż 50 znaków',


            'phone_number.string' => 'Numer telefonu musi być ciągiem znaków',
            'phone_number.max' => 'Numer telefonu nie może być dłuższy niż 15 znaków',


            'street.required' => 'Ulica jest wymagana',
            'street.string' => 'Ulica musi być ciągiem znaków',
            'street.max' => 'Ulica nie może być dłuższa niż 50 znaków',

            'house_number.required' => 'Numer domu jest wymagany',
            'house_number.string' => 'Numer domu musi być ciągiem znaków',
            'house_number.max' => 'Numer domu nie może być dłuższy niż 15 znaków',

            'apartment_number.string' => 'Numer mieszkania musi być ciągiem znaków',
            'apartment_number.max' => 'Numer mieszkania nie może być dłuższy niż 15 znaków',


            'city.required' => 'Miasto jest wymagane',
            'city.string' => 'Miasto musi być ciągiem znaków',
            'city.max' => 'Miasto nie może być dłuższe niż 50 znaków',

            'zip_code.required' => 'Kod pocztowy jest wymagany',
            'zip_code.string' => 'Kod pocztowy musi być ciągiem znaków',
            'zip_code.max' => 'Kod pocztowy nie może być dłuższy niż 10 znaków',

            'company_name.string' => 'Nazwa firmy musi być ciągiem znaków',
            'company_name.max' => 'Nazwa firmy nie może być dłuższa niż 50 znaków',


            'NIP.string' => 'NIP musi być ciągiem znaków',
            'NIP.max' => 'NIP nie może być dłuższy niż 20 znaków',

            
            
        ];
        
        return $rules;
    }
}
