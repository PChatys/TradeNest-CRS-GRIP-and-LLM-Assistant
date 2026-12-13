<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ProductRatingRequest extends FormRequest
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

            'product_id' => 'required|integer|exists:products,product_id',
            'user_id' => 'required|integer|exists:users,id',
            'rating' => 'required|integer|min:1|max:5',
            'content' => 'string|max:255|nullable',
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

            'product_id.required' => 'Produkt_ID jest wymagany',
            'product_id.integer' => 'Produkt_ID musi być liczbą całkowitą',
            'product_id.exists' => 'Produkt_ID nie istnieje w bazie danych',

            'user_id.required' => 'Użytkownik_ID jest wymagany',
            'user_id.integer' => 'Użytkownik_ID musi być liczbą całkowitą',
            'user_id.exists' => 'Użytkownik_ID nie istnieje w bazie danych',
            
            'rating.required' => 'Ocena jest wymagana',
            'rating.integer' => 'Ocena musi być liczbą całkowitą',
            'rating.min' => 'Ocena musi być większa lub równa 1',
            'rating.max' => 'Ocena musi być mniejsza lub równa 5',

            'content.string' => 'Komentarz musi być tekstem',
            'content.max' => 'Komentarz nie może być dłuższy niż 255 znaków',
        
        ];
        return $rules;
    }
}
