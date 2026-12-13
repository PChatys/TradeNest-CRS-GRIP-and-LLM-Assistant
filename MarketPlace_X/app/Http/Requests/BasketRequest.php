<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\Product;


class BasketRequest extends FormRequest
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

            'user_id' => 'required|integer|exists:users,id',
            'product_id' => 'required|integer|exists:products,product_id',
            'quantity' => [
                'required',
                'integer',
                'min:1',
                function ($attribute, $value, $fail) {
                    // Pobierz produkt na podstawie product_id
                    $product = Product::find($this->product_id);
                    
                    // Sprawdź, czy produkt istnieje i czy dostępna ilość w magazynie jest wystarczająca
                    if ($product && $value > $product->quantity) {
                        $fail('Ilość zamówionych produktów przekracza dostępny stan magazynowy.');
                    }
                },
            ],


            //'basket_id' => 'integer|exists:basket,id',
            //'price' => 'required|numeric',  
            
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

            'user_id.required' => 'User_id jest wymagane',
            'user_id.integer' => 'User_id musi być liczbą',
            'user_id.exists' => 'User_id nie istnieje',

            'product_id.required' => 'Product_id jest wymagane',
            'product_id.integer' => 'Product_id musi być liczbą',
            'product_id.exists' => 'Product_id nie istnieje',

            'quantity.required' => 'Quantity jest wymagane',
            'quantity.integer' => 'Quantity musi być liczbą',
            'quantity.min' => 'Quantity musi być większe od 0',

        ];
        return $rules;
    }
}
