<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules;

class UpdateUserDataRequest extends FormRequest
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
    
        $user_id = $this->input('id');

   
        if (!$user_id) 
        {
            return [
                'id' => 'required|integer|exists:users,id', 
            ];
        } 
        else 
        {
            $user = User::find($user_id);
            $user_account_type = $user->type;   
            $rules = [
                'id' => 'required|integer|exists:users,id',
            ];

           
            if ($user_account_type == 1 ) {
                $rules = array_merge($rules, [
                    
                    'name' => 'string|max:20',
                    'surname' => 'string|max:50',
                    'street' => 'string|max:50',
                    'house_number' => 'string|max:15',
                    'apartment_number' => 'string|max:15',
                    'phone_number' => 'string|max:15',
                    'city' => 'string|max:50',
                    'zip_code' => 'string|max:10',
                ]);
            } elseif ($user_account_type == 2 ) {
                $rules = array_merge($rules, [
                    
                    'name' => 'string|max:20',
                    'surname' => 'string|max:50',
                    'phone_number' => 'string|max:15',


                    'company_name' => 'string|max:50',
                    'street' => 'string|max:50',
                    'house_number' => 'string|max:15',
                    'local_number' => 'string|max:15',
                    'city' => 'string|max:50',
                    'zip_code' => 'string|max:10',
                    'NIP' => 'string|max:20|unique:company',
                ]);
            }

            elseif($user_account_type == 3) {
                $rules = array_merge($rules, [
                    
                    'name' => 'string|max:20',
                    'surname' => 'string|max:50',
                    'phone_number' => 'string|max:15',
                    'street' => 'string|max:50',
                    'house_number' => 'string|max:15',
                    'apartment_number' => 'string|max:15',
                    'city' => 'string|max:50',
                    'zip_code' => 'string|max:10',
                    'company_name' => 'string|max:50',
                    'local_number' => 'string|max:15',
                    'chose_account_type' => 'required|integer|in:1,2',
                    'NIP' => 'string|max:20|unique:company',
                ]);
            }
            elseif ($user_account_type == 4) {
                $rules = array_merge($rules, [
                    
                    'name' => 'string|max:20',
                    'surname' => 'string|max:50',
                    'phone_number' => 'string|max:15',
                    'street' => 'string|max:50',
                    'house_number' => 'string|max:15',
                    'apartment_number' => 'string|max:15',
                    'city' => 'string|max:50',
                    'zip_code' => 'string|max:10',

                ]);
            }

            return $rules;
        }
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
        $user_id = $this->input('id');
        $user = User::find($user_id);
        
        $rules= [

            'id.required' => 'Identyfikator użytkownika jest wymagany.',
            'id.integer' => 'Identyfikator użytkownika musi być liczbą całkowitą.',

            'name.string' => 'Imię musi być ciągiem znaków.',
            'name.max' => 'Imię nie może być dłuższe niż 20 znaków.',

            'surname.string' => 'Nazwisko musi być ciągiem znaków.',
            'surname.max' => 'Nazwisko nie może być dłuższe niż 50 znaków.',

            'street.string' => 'Nazwa ulicy musi być ciągiem znaków.',
            'street.max' => 'Nazwa ulicy nie może być dłuższa niż 50 znaków.',

            'house_number.string' => 'Numer domu musi być ciągiem znaków.',
            'house_number.max' => 'Numer domu nie może być dłuższy niż 15 znaków.',

            'apartment_number.string' => 'Numer mieszkania musi być ciągiem znaków.',
            'apartment_number.max' => 'Numer mieszkania nie może być dłuższy niż 15 znaków.',


            'city.string' => 'Nazwa miasta musi być ciągiem znaków.',
            'city.max' => 'Nazwa miasta nie może być dłuższa niż 50 znaków.',

            'zip_code.string' => 'Kod pocztowy musi być ciągiem znaków.',
            'zip_code.max' => 'Kod pocztowy nie może być dłuższy niż 10 znaków.',

            'phone_number.string' => 'Numer telefonu musi być ciągiem znaków.',
            'phone_number.max' => 'Numer telefonu nie może być dłuższy niż 15 znaków.',

            'company_name.string' => 'Nazwa firmy musi być ciągiem znaków.',
            'company_name.max' => 'Nazwa firmy nie może być dłuższa niż 50 znaków.',

            'local_number.string' => 'Numer lokalu musi być ciągiem znaków.',
            'local_number.max' => 'Numer lokalu nie może być dłuższy niż 15 znaków.',

            'NIP.string' => 'NIP musi być ciągiem znaków.',
            'NIP.max' => 'NIP nie może być dłuższy niż 15 znaków.',
            'NIP.unique' => 'NIP musi być unikalny.',


        ];

       


        return $rules;
    }
}
