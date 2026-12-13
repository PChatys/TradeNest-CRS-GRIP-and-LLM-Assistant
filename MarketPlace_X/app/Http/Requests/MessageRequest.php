<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class MessageRequest extends FormRequest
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

            'chat_id' => 'integer|exists:chats,chat_id',
            'sender_id' => 'required|integer|exists:users,id',
            'reciver_id' => 'required|integer|exists:users,id',
            'content' => 'required|string|max:255',
            'attachment_id' => 'nullable|integer|exists:attachments,attachment_id',
            //'date_time_of_send' => 'date_format:Y-m-d H:i:s',
              
        ];
        if($this->input('name') != null)
        {
            $rules = array_merge($rules, [
                'name' => 'string|max:255',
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
        
        $rules= [

                'chat_id.exists' => 'Podany chat_id nie istnieje',
                'chat_id.integer' => 'Pole chat_id musi być typu integer',

                'sender_id.required' => 'Pole sender_id jest wymagane',
                'sender_id.exists' => 'Podany sender_id nie istnieje',
                'sender_id.integer' => 'Pole sender_id musi być typu integer',

                'reciver_id.required' => 'Pole reciver_id jest wymagane',
                'reciver_id.integer' => 'Pole reciver_id musi być typu integer',
                'reciver_id.exists' => 'Podany reciver_id nie istnieje',
                
                'content.required' => 'Pole content jest wymagane',
                'content.string' => 'Pole content musi być typu string',

                'attachment_id.integer' => 'Pole attachment_id musi być typu integer',
                'attachment_id.exists' => 'Podany attachment_id nie istnieje',
            
        ];
        if($this->input('name') != null)
        {
            $rules = array_merge($rules, [
                
                'name.string' => 'Pole name musi być typu string',
                'name.max' => 'Pole name nie może być dłuższe niż 255 znaków',
            ]);
        }
        return $rules;
    }
}
