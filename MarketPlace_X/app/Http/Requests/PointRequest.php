<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator; 
use Illuminate\Http\Exceptions\HttpResponseException;


class PointRequest extends FormRequest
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

            'points' => 'required|integer',
            'client_id' => 'required|integer|exists:clients,client_id',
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

            'points.required' => 'Pole points jest wymagane',
            'points.integer' => 'Pole points musi być typu integer',
            'client_id.required' => 'Pole client_id jest wymagane',
            'client_id.integer' => 'Pole client_id musi być typu integer',
            'client_id.exists' => 'Podany client_id nie istnieje w bazie danych',
            'seller_id.required' => 'Pole seller_id jest wymagane',
            'seller_id.integer' => 'Pole seller_id musi być typu integer',
            
        ];
        return $rules;
    }
}
