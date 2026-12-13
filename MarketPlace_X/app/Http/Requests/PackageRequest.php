<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class PackageRequest extends FormRequest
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

            'length' => 'required|numeric',
            'width' => 'required|numeric',
            'height' => 'required|numeric',
            'weight' => 'required|numeric',
            'price' => 'required|numeric',
            'volume' => 'required|numeric',
            'company' => 'required|string|max:255',
            'package_type' => 'required|string|max:255',
            'size_category' => 'required|string|max:255',

                    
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

           'length.required' => 'Pole length jest wymagane',
           'length.numeric' => 'Pole length musi być typu numeric',

            'width.required' => 'Pole width jest wymagane',
            'width.numeric' => 'Pole width musi być typu numeric',

            'height.required' => 'Pole height jest wymagane',
            'height.numeric' => 'Pole height musi być typu numeric',

            'weight.required' => 'Pole weight jest wymagane',
            'weight.numeric' => 'Pole weight musi być typu numeric',

            'price.required' => 'Pole price jest wymagane',
            'price.numeric' => 'Pole price musi być typu numeric',

            'volume.required' => 'Pole volume jest wymagane',
            'volume.numeric' => 'Pole volume musi być typu numeric',

            'company.required' => 'Pole company jest wymagane',
            'company.string' => 'Pole company musi być typu string',

            'package_type.required' => 'Pole package_type jest wymagane',
            'package_type.string' => 'Pole package_type musi być typu string',

            'size_category.required' => 'Pole size_category jest wymagane',
            'size_category.string' => 'Pole size_category musi być typu string',

            

            
        ];
        return $rules;
    }
}
