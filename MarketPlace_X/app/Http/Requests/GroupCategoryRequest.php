<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class GroupCategoryRequest extends FormRequest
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


            'name' => 'required|string|max:50|unique:group_categories,name',
            'main_category_id' => 'required|integer|exists:main_categories,main_category_id',
        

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
            
            'name.required' => 'Pole nazwa jest wymagane',
            'name.string' => 'Pole nazwa musi być tekstem',
            'name.max' => 'Pole nazwa może zawierać maksymalnie 50 znaków',
            'name.unique' => 'Pole nazwa musi być unikalne',

            'main_category_id.required' => 'Pole main_category_id jest wymagane',
            'main_category_id.integer' => 'Pole main_category_id musi być liczbą całkowitą',
            'main_category_id.exists' => 'Pole main_category_id nie istnieje w bazie danych',


            
        ];
        return $rules;
    }
    
}
