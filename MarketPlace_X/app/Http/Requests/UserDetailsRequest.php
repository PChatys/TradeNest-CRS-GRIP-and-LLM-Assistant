<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class UserDetailsRequest extends FormRequest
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
        // Retrieve the authenticated user
        $user = User::with('client.company')->find($this->id);


    // Base validation rules
    $rules = [
        'user_id' => 'required|integer|exists:users,id',
        'name' => 'string|max:20',
        'surname' => 'string|max:50',
        'phone_number' => 'nullable|string|max:15',
        'street' => 'string|max:50',
        'city' => 'string|max:50',
        'zip_code' => 'string|max:6',
        'house_number' => 'integer',
        'local_number' => 'integer',
        'NIP' => [
            'string',
            'max:20',
            'min:11',
            function($attribute, $value, $fail) {
                // Check if NIP exists in the company table
                if (DB::table('company')->where('NIP', $value)->exists()) {
                    return $fail('Podany NIP już istnieje.');
                }
            },
        ],
        'company_name' => 'string|max:50',
        'apartment_number' => 'nullable|integer',
    ];

    // Ensure user is authenticated before accessing properties
    if ($user) {
        if ($user->type == 1 && $user->client && $user->client->company == null) {
            // Additional validation if the company doesn't exist yet
            $rules['company_name'] = 'required|string|max:50';
            $rules['street'] = 'required|string|max:50';
            $rules['house_number'] = 'required|integer';
            $rules['local_number'] = 'nullable|integer';
            $rules['zip_code'] = 'required|string|max:10';
            $rules['NIP'] = [
                'required',
                'string',
                'max:20',
                'min:11',
                function($attribute, $value, $fail) {
                    if (DB::table('company')->where('NIP', $value)->exists()) {
                        return $fail('Podany NIP już istnieje.');
                    }
                },
            ];
        }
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
        
        $rules= [
            
            'user_id.required' => 'Pole user_id jest wymagane',
            'user_id.integer' => 'Pole user_id musi być liczbą',
            'user_id.exists' => 'Podany user_id nie istnieje',

            'name.required' => 'Pole name jest wymagane',
            'name.string' => 'Pole name musi być tekstem',
            'name.max' => 'Pole name nie może być dłuższe niż 20 znaków',

            'surname.required' => 'Pole surname jest wymagane',
            'surname.string' => 'Pole surname musi być tekstem',
            'surname.max' => 'Pole surname nie może być dłuższe niż 50 znaków',

            'phone_number.string' => 'Pole phone_number musi być tekstem',
            'phone_number.max' => 'Pole phone_number nie może być dłuższe niż 15 znaków',
            'street.required' => 'Pole street jest wymagane',
            'street.string' => 'Pole street musi być tekstem',

            'city.required' => 'Pole city jest wymagane',
            'city.string' => 'Pole city musi być tekstem',
            'city.max' => 'Pole city nie może być dłuższe niż 50 znaków',

            'zip_code.required' => 'Pole zip_code jest wymagane',
            'zip_code.string' => 'Pole zip_code musi być tekstem',
            'zip_code.max' => 'Pole zip_code nie może być dłuższe niż 6 znaków',

            'house_number.required' => 'Pole house_number jest wymagane',
            'house_number.integer' => 'Pole house_number musi być liczbą',

            'local_number.integer' => 'Pole local_number musi być liczbą',
            'NIP.required' => 'Pole NIP jest wymagane',
            'NIP.string' => 'Pole NIP musi być tekstem',
            'NIP.max' => 'Pole NIP nie może być dłuższe niż 20 znaków',
            'NIP.exists' => 'Podany NIP nie istnieje',
            'NIP.min' => 'Pole NIP musi być dłuższe niż 11 znaków',

            'company_name.required' => 'Pole company_name jest wymagane',
            'company_name.string' => 'Pole company_name musi być tekstem',

            'apartment_number.integer' => 'Pole apartment_number musi być liczbą',
            'apartment_number.nullable' => 'Pole apartment_number musi być liczbą',

            'local_number.nullable' => 'Pole local_number musi być liczbą',
            
        ];
        return $rules;
    }
}
