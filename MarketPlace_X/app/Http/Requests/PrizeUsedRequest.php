<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class PrizeUsedRequest extends FormRequest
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

            'prize_id' => 'required|integer|exists:prizes,prize_id',
            'client_id' => 'required|integer|exists:clients,client_id',
            'used_date' => 'required|date|before_or_equal:today',
               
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

            'prize_id.required' => 'Pole prize_id jest wymagane',
            'prize_id.integer' => 'Pole prize_id musi być liczbą całkowitą',
            'prize_id.exists' => 'Prize_id nie istnieje w bazie danych',

            'client_id.required' => 'Pole client_id jest wymagane',
            'client_id.integer' => 'Pole client_id musi być liczbą całkowitą',
            'client_id.exists' => 'Client_id nie istnieje w bazie danych',

            'used_date.required' => 'Pole used_date jest wymagane',
            'used_date.date' => 'Pole used_date musi być datą',
            'used_date.before_or_equal' => 'Pole used_date musi być datą mniejszą lub równą dzisiejszej',
                
        ];
        return $rules;
    }
}
