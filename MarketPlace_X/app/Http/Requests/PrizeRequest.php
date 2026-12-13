<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class PrizeRequest extends FormRequest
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
            'name' => 'required|string|max:50',
            'min_points' => 'required|integer',
            'type_discount' => 'required|string|max:50',
            'discount' => 'required|double',
            'start_date' => 'required|date|before_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
        
            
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
            
                'seller_id.required' => 'Pole sprzedawca jest wymagane',
                'seller_id.integer' => 'Pole sprzedawca musi być typu integer',
                'seller_id.exists' => 'Sprzedawca o podanym ID nie istnieje',
                
                'name.required' => 'Pole nazwa jest wymagane',
                'name.string' => 'Pole nazwa musi być typu string',
                'name.max' => 'Pole nazwa może zawierać maksymalnie 50 znaków',
                
                'min_points.required' => 'Pole minimalna ilość punktów jest wymagane',
                'min_points.integer' => 'Pole minimalna ilość punktów musi być typu integer',
                
                'type_discount.required' => 'Pole typ zniżki jest wymagane',
                'type_discount.string' => 'Pole typ zniżki musi być typu string',
                'type_discount.max' => 'Pole typ zniżki może zawierać maksymalnie 50 znaków',
                
                'discount.required' => 'Pole zniżka jest wymagane',
                'discount.double' => 'Pole zniżka musi być typu double',
                
                'start_date.required' => 'Pole data rozpoczęcia jest wymagane',
                'start_date.date' => 'Pole data rozpoczęcia musi być typu date',
                'start_date.before_or_equal' => 'Data rozpoczęcia musi być późniejsza lub równa dzisiejszej',
                
                'end_date.required' => 'Pole data zakończenia jest wymagane',
                'end_date.date' => 'Pole data zakończenia musi być typu date',
                'end_date.after_or_equal' => 'Data zakończenia musi być późniejsza lub równa dacie rozpoczęcia'
            
        ];
        return $rules;
    }
}
