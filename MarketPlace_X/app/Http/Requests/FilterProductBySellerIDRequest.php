<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class FilterProductBySellerIDRequest extends FormRequest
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
           
            'filter_type' => 'string',
            'category_id' => 'integer|exists:categories,category_id',
            'seller_id' => 'required|integer|exists:sellers,seller_id',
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
            
             'filter_type.string' => 'Filter musi być ciągiem znaków',
             'category_id.integer' => 'Id kategorii musi być liczbą całkowitą',
             'category_id.exists' => 'Kategoria o podanym id nie istnieje',
 
 
                 
         ];
         return $rules;
     }
}
