<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdatePackageRequest extends FormRequest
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

            'package_id' => 'required|numeric|exists:packages,package_id',
            'length' => 'numeric',
            'width' => 'numeric',
            'height' => 'numeric',
            'weight' => 'numeric',
            'price' => 'numeric',
            'volume' => 'numeric',
            'company' => 'string|max:255',
            'package_type' => 'string|max:255',
            'size_category' => 'string|max:255',

                    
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

          
           'length.numeric' => 'Pole length musi być typu numeric',

            
            'width.numeric' => 'Pole width musi być typu numeric',

            
            'height.numeric' => 'Pole height musi być typu numeric',

            
            'weight.numeric' => 'Pole weight musi być typu numeric',

           
            'price.numeric' => 'Pole price musi być typu numeric',

            
            'volume.numeric' => 'Pole volume musi być typu numeric',

           
            'company.string' => 'Pole company musi być typu string',

            
            'package_type.string' => 'Pole package_type musi być typu string',

            
            'size_category.string' => 'Pole size_category musi być typu string',

            'package_id.exists' => 'Nie znaleziono paczki o podanym ID'

            

            
        ];
        return $rules;
    }
}
