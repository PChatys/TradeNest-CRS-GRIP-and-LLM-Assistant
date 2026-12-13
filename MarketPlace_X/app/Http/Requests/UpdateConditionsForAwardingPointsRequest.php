<?php

namespace App\Http\Requests;

use App\Models\Conditions_For_Awarding_Points;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class UpdateConditionsForAwardingPointsRequest extends FormRequest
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
            'seller_id' => 'integer|exists:sellers,seller_id',
            'amount_divisor' => 'double',
            'points' => 'integer',
            'start_date' => 'date|before_or_equal:today',
            'end_date' => 'date',
        ];

        // If this is an update request, get the existing record's start_date
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $condition = Conditions_For_Awarding_Points::find($this->route('id'));

            if ($condition) {
                $start_date = $condition->start_date;
                // Update end_date rule with the retrieved start_date
                $rules['end_date'] .= '|after_or_equal:' . $start_date;
            }
        }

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
         
            'seller_id.integer' => 'Pole seller_id musi być liczbą całkowitą',
            'seller_id.exists' => 'Podany seller_id nie istnieje',

            
            'amount_divisor.double' => 'Pole amount_divisor musi być liczbą zmiennoprzecinkową',

            
            'points.integer' => 'Pole points musi być liczbą całkowitą',

            
            'start_date.date' => 'Pole start_date musi być datą',
            'start_date.before_or_equal' => 'Pole start_date musi być datą przed dzisiejszą datą',
            
            
            'end_date.date' => 'Pole end_date musi być datą',
            'end_date.after_or_equal' => 'Pole end_date musi być datą po dacie start_date',
             
        ];
        return $rules;
    }
}
