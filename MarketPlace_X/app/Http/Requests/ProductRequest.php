<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class ProductRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'description' => 'required|string|max:10000',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'condition' => 'required|string',

            'length' => 'required|numeric',
            'width' => 'required|numeric',
            'height' => 'required|numeric',
            'weight' => 'required|numeric',

            'category_id' => 'required|integer|exists:categories,category_id',
            'image_name.*' => 'required|string|max:255', // Allows an array of image names
            'image_file.*' => 'required|image|mimes:jpeg,png,jpg|max:15360', // Allows an array of image files
            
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
        $user_account_type = $this->input('user_type');
        $rules= [

            'seller_id.required' => 'Id sprzedawcy jest wymagane',
            'seller_id.exists' => 'Id sprzedawcy musi istnieć w tabeli sprzedawców',

            'name.required' => 'Nazwa produktu jest wymagana',
            'name.max' => 'Nazwa produktu nie może być dłuższa niż 255 znaków',

            'description.required' => 'Opis produktu jest wymagany',
            'description.max' => 'Opis produktu nie może być dłuższy niż 10 000 znaków',

            'price.required' => 'Cena produktu jest wymagana',
            'price.numeric' => 'Cena produktu musi być liczbą',
            'price.min' => 'Cena produktu musi być większa lub równa 0',

            'quantity.required' => 'Ilość produktu jest wymagana',
            'quantity.integer' => 'Ilość produktu musi być liczbą całkowitą',
            'quantity.min' => 'Ilość produktu musi być większa lub równa 0',

            'condition.required' => 'Stan produktu jest wymagany',

            'category_id.required' => 'Id kategorii produktu jest wymagane',
            'category_id.exists' => 'Id kategorii musi istnieć w tabeli kategorii',
            
            'image_name.required' => 'Nazwa obrazka jest wymagana',
            'image_name.max' => 'Nazwa obrazka nie może być dłuższa niż 255 znaków',
            
            'image_file.required' => 'Plik obrazka jest wymagany',
            'image_file.image' => 'Plik obrazka musi być obrazem',
            'image_file.mimes' => 'Plik obrazka musi być w formacie jpeg, png lub jpg',
            'image_file.max' => 'Plik obrazka nie może być większy niż 1.5 MB',

            'length.required' => 'Długość produktu jest wymagana',
            'length.numeric' => 'Długość produktu musi być liczbą',

            'width.required' => 'Szerokość produktu jest wymagana',
            'width.numeric' => 'Szerokość produktu musi być liczbą',

            'height.required' => 'Wysokość produktu jest wymagana',
            'height.numeric' => 'Wysokość produktu musi być liczbą',

            'weight.required' => 'Waga produktu jest wymagana',
            'weight.numeric' => 'Waga produktu musi być liczbą',

            


        ];



        return $rules;
    }
}
