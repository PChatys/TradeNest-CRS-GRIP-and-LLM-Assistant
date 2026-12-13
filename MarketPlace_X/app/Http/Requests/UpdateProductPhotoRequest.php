<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;


class UpdateProductPhotoRequest extends FormRequest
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

            'seller_id' => 'required|integer|exists:sellers,seller_id',
            'image_name' => 'nullable|string|max:255', // Allows an array of image names
            'image_name_new.*' => 'string|max:255', // Allows an array of image names [NEW]
            'image_file.*' => 'image|mimes:jpeg,png,jpg|max:1536', // Allows an array of image files
            'image_path.*' => 'string|max:255', // Allows an array of image paths
            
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

            'seller_id.required' => 'Sprzedawca jest wymagany',
            'seller_id.integer' => 'Sprzedawca musi być liczbą całkowitą',
            'seller_id.exists' => 'Sprzedawca nie istnieje',

            'image_name.*.string' => 'Nazwa obrazu musi być ciągiem znaków',
            'image_name.*.max' => 'Nazwa obrazu nie może przekraczać 255 znaków',
            
            'image_file.*.image' => 'Plik musi być obrazem',
            'image_file.*.mimes' => 'Plik musi być obrazem w formacie jpeg, png lub jpg',
            'image_file.*.max' => 'Plik nie może przekraczać 1,5 MB',

            
        ];



        return $rules;
    }
    
}
