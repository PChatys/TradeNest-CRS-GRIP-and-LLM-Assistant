<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules;


class RegisterEmployeeRequest extends FormRequest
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
        $user_account_type = $this->input('user_type');
        // Base validation rules
        $rules = [

            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'name' => 'required|string|max:20',
            'surname' => 'required|string|max:50',
            'phone_number' => 'nullable|string|max:15',
        ];


            $rules = array_merge($rules, [
                'name' => 'required|string|max:20',
                'surname' => 'required|string|max:50',
                'phone_number' => 'required|string|max:15',
                'street' => 'required|string|max:50',
                'house_number' => 'required|string|max:10',
                'apartment_number' => 'nullable|string|max:10',
                'city' => 'required|string|max:50',
                'zip_code' => 'required|string|max:10',

            ]);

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

            'email.required' => 'Pole email jest wymagane',
            'email.email' => 'Pole email musi być poprawnym adresem email',
            'email.unique' => 'Podany adres email jest już zajęty',

            'password.required' => 'Pole hasło jest wymagane',
            'password.confirmed' => 'Hasła nie są takie same',
            'password.min' => 'Hasło musi mieć minimum 8 znaków',

            'name.required' => 'Pole imię jest wymagane',
            'name.max' => 'Imię nie może być dłuższe niż 20 znaków',

            'surname.required' => 'Pole nazwisko jest wymagane',
            'surname.max' => 'Nazwisko nie może być dłuższe niż 50 znaków',

            'phone_number.max' => 'Numer telefonu nie może być dłuższy niż 15 znaków',
            'phone_number.string' => 'Numer telefonu musi być ciągiem znaków',
            'phone_number.required' => 'Pole numer telefonu jest wymagane',

            'street.required' => 'Pole ulica jest wymagane',
            'street.max' => 'Nazwa ulicy nie może być dłuższa niż 50 znaków',

            'house_number.required' => 'Pole numer domu jest wymagane',
            'house_number.max' => 'Numer domu nie może być dłuższy niż 10 znaków',

            'apartment_number.max' => 'Numer mieszkania nie może być dłuższy niż 10 znaków',

            'city.required' => 'Pole miasto jest wymagane',
            'city.max' => 'Nazwa miasta nie może być dłuższa niż 50 znaków',

            'zip_code.required' => 'Pole kod pocztowy jest wymagane',
            'zip_code.max' => 'Kod pocztowy nie może być dłuższy niż 10 znaków',

        ];

        return $rules;
    }
}
