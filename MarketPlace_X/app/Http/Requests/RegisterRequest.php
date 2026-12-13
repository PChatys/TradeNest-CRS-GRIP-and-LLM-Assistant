<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    /*
    public function authorize(): bool
    {
        return true;  // All authenticated users can create a new user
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
        $user_account_type = $this->input('user_type');
        // Base validation rules
        $rules = [

            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'name' => 'required|string|max:20',
            'surname' => 'required|string|max:50',
            'phone_number' => 'nullable|string|max:15',
        ];

        // Add conditional rules based on user type
        if ($user_account_type === 'sellers') {
            $rules = array_merge($rules, [
                'company_name' => 'required|string|max:50',
                'street' => 'required|string|max:50',
                'house_number' => 'required|string',
                'local_number' => 'required|string',
                'city' => 'required|string|max:50',
                'zip_code' => 'required|string|max:10',
                'NIP' => 'required|string|max:20|unique:company',
            ]);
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
        $user_account_type = $this->input('user_type');
        $rules= [

            'email.required' => 'E-mail jest wymagany.',
            'email.email' => 'E-mail musi być poprawny.',
            'email.unique' => 'E-mail jest już zajęty.',

            'password.required' => 'Hasło jest wymagane.',
            'password.confirmed' => 'Hasła nie są takie same.',
            'password.min' => 'Hasło musi mieć co najmniej 8 znaków.',

            'name.required' => 'Imię jest wymagane.',
            'surname.required' => 'Nazwisko jest wymagane.',
        ];

        if ($user_account_type === 'sellers') 
        {
            $rules = array_merge($rules, [

                'company_name.required' => 'Nazwa firmy jest wymagana.',
                'street.required' => 'Ulica jest wymagana.',
                'house_number.required' => 'Numer domu jest wymagany.',
                'local_number.required' => 'Numer lokalu jest wymagany.',
                'city.required' => 'Miasto jest wymagane.',
                'zip_code.required' => 'Kod pocztowy jest wymagany.',
                'NIP.required' => 'NIP jest wymagany.',
                'NIP.unique' => 'NIP jest już zajęty.',
                
            ]);
        }

        return $rules;
    }
}
