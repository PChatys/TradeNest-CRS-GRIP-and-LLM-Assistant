<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class OrderStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    // public function authorize(): bool
    // {
    //     return false;
    // }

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
           
           'order_id' => 'required|string|exists:details_order,order_id',
           'status' => 'required|string|in:cancelled,in_preparation,shipped',
           'user_id' => 'required|integer|exists:users,id',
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

            'order_id.required' => 'Pole order_id jest wymagane',
            'order_id.string' => 'Pole order_id musi być tekstem',
            'order_id.exists' => 'Zamówienie o podanym ID nie istnieje',
            'status.required' => 'Pole status jest wymagane',
            'status.string' => 'Pole status musi być tekstem',
            'status.in' => 'Pole status musi być jednym z: cancelled, in_preparation, shipped',
            'user_id.required' => 'Pole user_id jest wymagane',
            'user_id.integer' => 'Pole user_id musi być liczbą całkowitą',
            'user_id.exists' => 'Użytkownik o podanym ID nie istnieje',
            

                
        ];
        return $rules;
    }
}
