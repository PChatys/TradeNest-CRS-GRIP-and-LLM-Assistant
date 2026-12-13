<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\Employee;

class StatisticsRequest extends FormRequest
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
        $user_id = $this->input('user_id');


        if(!$user_id)
        {
            return[
            'user_id' => 'required|integer|exists:users,id',
            ];
        }

        $employee = Employee::where('user_id',$user_id)->exists();

        if(!$employee)
        {   
            return[
            'seller_id' => 'required|integer|exists:sellers,seller_id',
            
            ];
        }
        return [];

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

            
           'seller_id.required' => 'Pole seller_id jest wymagane',
           'seller_id.integer' => 'Pole seller_id musi być liczbą całkowitą',
           'seller_id.exists' => 'Podany seller_id nie istnieje',
           
            'user_id.required' => 'Pole user_id jest wymagane',
            'user_id.integer' => 'Pole user_id musi być liczbą całkowitą',
            'user_id.exists' => 'Podany user_id nie istnieje',

            
        ];
        return $rules;
    }
}
