<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateProductRequest extends FormRequest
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

            //'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'seller_id' => 'required|integer|exists:sellers,seller_id',
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:10000',
            'price' => 'nullable|numeric',
            'quantity' => 'nullable|integer',
            'condition' => 'nullable|string',
            'length' => 'nullable|numeric',
            'width' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'weight' => 'nullable|numeric',
            'category_id' => 'integer|exists:categories,category_id',
            'image_name.*' => 'string|max:255', // Allows an array of image names
            'image_name_new.*' => 'string|max:255', // Allows an array of new image names
            'image_file.*' => 'image|mimes:jpeg,png,jpg|max:1536', // Allows an array of image files

            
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

            'seller_id.required' => 'Id sprzedawcy jest wymagane',
            'seller_id.exists' => 'Id sprzedawcy musi istnieć w tabeli sprzedawców',

           
            'name.max' => 'Nazwa produktu nie może być dłuższa niż 255 znaków',

            
            'description.max' => 'Opis produktu nie może być dłuższy niż 10 000 znaków',

            
            'price.numeric' => 'Cena produktu musi być liczbą',

            
            'quantity.integer' => 'Ilość produktu musi być liczbą całkowitą',

            
            'condition.required' => 'Stan produktu jest wymagany',

            
            'category_id.exists' => 'Id kategorii musi istnieć w tabeli kategorii',

            'length.numeric' => 'Długość produktu musi być liczbą',

            'width.numeric' => 'Szerokość produktu musi być liczbą',

            'height.numeric' => 'Wysokość produktu musi być liczbą',

            'weight.numeric' => 'Waga produktu musi być liczbą',

            
            
        ];



        return $rules;
    }
}
