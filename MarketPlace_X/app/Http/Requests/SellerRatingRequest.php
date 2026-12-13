<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class SellerRatingRequest extends FormRequest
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

            'seller_id' => 'required|integer|exists:sellers,seller_id',
            'user_id' => 'required|integer|exists:users,id',
            'rating' => 'required|integer|min:1|max:5',
            'content' => 'nullable|string|max:255',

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
            
            'seller_id.required' => 'Seller_id jest wymagane',
            'seller_id.integer' => 'Seller_id musi być liczbą',
            'seller_id.exists' => 'Seller_id nie istnieje',
            'user_id.required' => 'User_id jest wymagane',
            'user_id.integer' => 'User_id musi być liczbą',
            'user_id.exists' => 'User_id nie istnieje',
            'rating.required' => 'Rating jest wymagane',
            'rating.integer' => 'Rating musi być liczbą',
            'rating.min' => 'Rating musi być większy od 0',
            'rating.max' => 'Rating musi być mniejszy od 6',
            'content.string' => 'Content musi być tekstem',
            'content.max' => 'Content musi być krótszy niż 255 znaków',

        ];
        return $rules;
    }
}
