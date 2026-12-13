<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ShippingAddressListRequest extends FormRequest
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

            'user_id' => 'required|integer|exists:users,id',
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

            'user_id.required' => 'Pole user_id jest wymagane!',
            'user_id.integer' => 'Pole user_id musi być liczbą całkowitą!',
            'user_id.exists' => 'Podany użytkownik nie istnieje w bazie danych!',

            'name.required' => 'Pole name jest wymagane!',
            'name.string' => 'Pole name musi być tekstem!',
            'name.max' => 'Pole name może zawierać maksymalnie 20 znaków!',

            'surname.required' => 'Pole surname jest wymagane!',
            'surname.string' => 'Pole surname musi być tekstem!',
            'surname.max' => 'Pole surname może zawierać maksymalnie 50 znaków!',

            'phone_number.string' => 'Pole phone_number musi być tekstem!',
            'phone_number.max' => 'Pole phone_number może zawierać maksymalnie 15 znaków!',
            'phone_number.nullable' => 'Pole phone_number może być puste!',
            'phone_number.required' => 'Pole phone_number jest wymagane!',

            'street.required' => 'Pole street jest wymagane!',
            'street.string' => 'Pole street musi być tekstem!',
            'street.max' => 'Pole street może zawierać maksymalnie 50 znaków!',
            
            'house_number.required' => 'Pole house_number jest wymagane!',
            'house_number.string' => 'Pole house_number musi być tekstem!',
            'house_number.max' => 'Pole house_number może zawierać maksymalnie 15 znaków!',

            'apartment_number.required' => 'Pole apartment_number jest wymagane!',
            'apartment_number.string' => 'Pole apartment_number musi być tekstem!',
            'apartment_number.max' => 'Pole apartment_number może zawierać maksymalnie 15 znaków!',

            'city.required' => 'Pole city jest wymagane!',
            'city.string' => 'Pole city musi być tekstem!',
            'city.max' => 'Pole city może zawierać maksymalnie 50 znaków!',

            'zip_code.required' => 'Pole zip_code jest wymagane!',
            'zip_code.string' => 'Pole zip_code musi być tekstem!',
            'zip_code.max' => 'Pole zip_code może zawierać maksymalnie 10 znaków!',

            'company_name.string' => 'Pole company_name musi być tekstem!',
            'company_name.max' => 'Pole company_name może zawierać maksymalnie 50 znaków!',
            'company_name.nullable' => 'Pole company_name może być puste!',

            'NIP.string' => 'Pole NIP musi być tekstem!',
            'NIP.max' => 'Pole NIP może zawierać maksymalnie 20 znaków!',
            'NIP.nullable' => 'Pole NIP może być puste!',


        ];
        return $rules;
    }
}
