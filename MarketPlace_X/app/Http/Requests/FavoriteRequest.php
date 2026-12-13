<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class FavoriteRequest extends FormRequest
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
        $rules = [


            'user_id' => 'required|integer|exists:users,id',
            'product_id' => 'required|integer|exists:products,product_id',
        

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

            'user_id.required' => 'Pole user_id jest wymagane',
            'user_id.integer' => 'Pole user_id musi być liczbą całkowitą',
            'user_id.exists' => 'Podany użytkownik nie istnieje',

            'product_id.required' => 'Pole product_id jest wymagane',
            'product_id.integer' => 'Pole product_id musi być liczbą całkowitą',    
            'product_id.exists' => 'Podany produkt nie istnieje',


            
        ];
        return $rules;
    }
    
}
