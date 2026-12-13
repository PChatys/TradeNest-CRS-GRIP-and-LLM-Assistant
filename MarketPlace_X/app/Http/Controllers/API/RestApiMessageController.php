<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use App\Models\Chat;
use App\Http\Requests\MessageRequest;
use App\Models\Attachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RestApiMessageController extends Controller
{

    protected $path_defult = '/Default/img/src/'; // Default path for the file attachment
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
        $messages = Message::with([
            'message_sender_id.client:client_id,name,surname,phone_number',
            'message_sender_id.seller:seller_id,name,surname,phone_number',
            'message_reciver_id.client:client_id,name,surname,phone_number',
            'message_reciver_id.seller:seller_id,name,surname,phone_number',
            'message_attachment_id:attachment_id,name,proper_name,path'
        ])
        ->select('message_id', 'chat_id', 'sender_id', 'reciver_id', 'content', 'date_time_of_send', 'attachment_id')
        ->get();

        // Check if there are any messages
        if ($messages->isEmpty()) 
        {
            return response()->json(['success' => false, 'message' => 'No messages found in the database!'], 404, [], JSON_UNESCAPED_UNICODE);
        }

        
        $messages = $messages->map(function ($message) {
            // Hide unnecessary fields in the user data
            $message->message_sender_id->makeHidden(['status', 'type', 'email_verified_at', 'created_at', 'updated_at']);
            $message->message_reciver_id->makeHidden(['status', 'type', 'email_verified_at', 'created_at', 'updated_at']);

            // Determine and set the account type and related details for the sender
            if ($message->message_sender_id->client) {
                $message->message_sender_id->account_type = 'client';
                $message->message_sender_id->name = $message->message_sender_id->client->name;
                $message->message_sender_id->surname = $message->message_sender_id->client->surname;
                $message->message_sender_id->phone_number = $message->message_sender_id->client->phone_number;
            } elseif ($message->message_sender_id->seller) {
                $message->message_sender_id->account_type = 'seller';
                $message->message_sender_id->name = $message->message_sender_id->seller->name;
                $message->message_sender_id->surname = $message->message_sender_id->seller->surname;
                $message->message_sender_id->phone_number = $message->message_sender_id->seller->phone_number;
            }

            // Remove nested client/seller objects
            unset($message->message_sender_id->client);
            unset($message->message_sender_id->seller);

            // Determine and set the account type and related details for the receiver
            if ($message->message_reciver_id->client) {
                $message->message_reciver_id->account_type = 'client';
                $message->message_reciver_id->name = $message->message_reciver_id->client->name;
                $message->message_reciver_id->surname = $message->message_reciver_id->client->surname;
                $message->message_reciver_id->phone_number = $message->message_reciver_id->client->phone_number;
            } elseif ($message->message_reciver_id->seller) {
                $message->message_reciver_id->account_type = 'seller';
                $message->message_reciver_id->name = $message->message_reciver_id->seller->name;
                $message->message_reciver_id->surname = $message->message_reciver_id->seller->surname;
                $message->message_reciver_id->phone_number = $message->message_reciver_id->seller->phone_number;
            }

            unset($message->message_reciver_id->client);
            unset($message->message_reciver_id->seller);

            return $message;
        });

        // Return the processed messages as a JSON response
        return response()->json($messages, 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Store a newly created resource in storage.
     */

     
    public function store(MessageRequest $request)
    {
        DB::beginTransaction();  
        try {
            
            $chat_exist = Message::where('sender_id', $request->input('sender_id'))->where('reciver_id', $request->input('reciver_id'))->exists();
                                
            $chat_exist2 = Message::where('sender_id', $request->input('reciver_id'))->where('reciver_id', $request->input('sender_id'))->exists();
    
            $chat_id = null;
    
            // If no previous chat exists, create a new chat
            if (!$chat_exist && !$chat_exist2) 
            {
                $chat = new Chat();
                $chat->save();
                $chat_id = $chat->chat_id;
            } 
            // If chat exists, fetch its ID
            else 
            {
                if ($chat_exist) {
                    $chat = Message::where('sender_id', $request->input('sender_id'))->where('reciver_id', $request->input('reciver_id'))->first();
                    $chat_id = $chat->chat_id;
                } else {
                    $chat = Message::where('sender_id', $request->input('reciver_id'))->where('reciver_id', $request->input('sender_id'))->first();
                    $chat_id = $chat->chat_id;
                }
            }
    
            
            $request->merge(['chat_id' => $chat_id]);
    
           
            $data = $request->validate([
                'chat_id' => 'required|integer|exists:chats,chat_id',
                'sender_id' => 'required|integer|exists:users,id',
                'reciver_id' => 'required|integer|exists:users,id',
                'content' => 'required|string|max:255',
                'attachment_id' => 'nullable|integer|exists:attachments,attachment_id',
            ]);
    
            
            if ($request->input('name') != null) 
            {
                $generateProperName = $this->generateProperName();
                $path = $this->path_defult . $generateProperName;
    
                $attachment = new Attachment();
                $attachment->name = $request->input('name');
                $attachment->proper_name = $generateProperName;
                $attachment->path = $path;
                $attachment->save();
    
                $data['attachment_id'] = $attachment->attachment_id;
            }
    
            // Create and save the new message
            $message = new Message();
            $message->chat_id = $data['chat_id'];
            $message->sender_id = $data['sender_id'];
            $message->reciver_id = $data['reciver_id'];
            $message->content = $data['content'];
            $message->date_time_of_send = $data['date_time_of_send'] ?? now();
            $message->attachment_id = $data['attachment_id'] ?? null;
            $message->save();

            DB::commit();
            return $responseContent = json_encode(['success' => true, 'message' => 'Wiadomość została wysłana!'], JSON_UNESCAPED_UNICODE, 200);
        } catch (\Exception $e) {
           
            DB::rollBack();
            return $responseContent = json_encode(['success' => false, 'message' => 'Błąd podczas wysyłania wiadomości'], JSON_UNESCAPED_UNICODE, 500);
        }
    }

    private function generateProperName()
    {
        // Generate a random 7-digit number
        $randomNumber = random_int(1000000, 9999999);
        
        // Get the current date and time in 'YmdHis' format (YearMonthDayHourMinuteSecond)
        $currentDateTime = now()->format('YmdHis');
        
        // Combine the random number and the current date-time to form the proper name
        return $randomNumber . '_' . $currentDateTime;
    }

    /**
     * Display the specified resource.
     */
    public function show_chat_id($id)
    {
        $user_id_session = Auth::id();
        $messages = Message::with([
            'message_sender_id.client:client_id,name,surname,phone_number',
            'message_sender_id.seller:seller_id,name,surname,phone_number',
            'message_reciver_id.client:client_id,name,surname,phone_number',
            'message_reciver_id.seller:seller_id,name,surname,phone_number',
            'message_attachment_id:attachment_id,name,proper_name,path'
        ])->where('chat_id', $id)->get(['message_id', 'chat_id', 'sender_id', 'reciver_id', 'content', 'date_time_of_send', 'attachment_id']);
    
        if ($messages->isEmpty() || ($messages->first()->message_sender_id != $user_id_session && $messages->first()->message_reciver_id != $user_id_session)) {
            return response()->json(['success' => false, 'message' => 'Nie masz dostępu do tej konwersacji!'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        // Check if there are any messages
        if ($messages->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Nie znaleziono chatu w bazie danych!'], 404, [], JSON_UNESCAPED_UNICODE);
        }
    
        
        $messages = $messages->map(function ($message) {
            // Hide unnecessary fields in user data (if necessary)
            $message->message_sender_id->makeHidden(['status', 'type', 'email_verified_at', 'created_at', 'updated_at']);
            $message->message_reciver_id->makeHidden(['status', 'type', 'email_verified_at', 'created_at', 'updated_at']);
    
            // Determine and set the account type and related details for the sender
            if ($message->message_sender_id->client) {
                $message->message_sender_id->account_type = 'client';
            } elseif ($message->message_sender_id->seller) {
                $message->message_sender_id->account_type = 'seller';
            }
            $message->message_sender_id->name = $message->message_sender_id->{$message->message_sender_id->account_type}->name ?? null;
            $message->message_sender_id->surname = $message->message_sender_id->{$message->message_sender_id->account_type}->surname ?? null;
            $message->message_sender_id->phone_number = $message->message_sender_id->{$message->message_sender_id->account_type}->phone_number ?? null;
    
            // Remove nested client/seller objects
            unset($message->message_sender_id->client);
            unset($message->message_sender_id->seller);
    
            // Determine and set the account type and related details for the receiver
            if ($message->message_reciver_id->client) {
                $message->message_reciver_id->account_type = 'client';
            } elseif ($message->message_reciver_id->seller) {
                $message->message_reciver_id->account_type = 'seller';
            }
            $message->message_reciver_id->name = $message->message_reciver_id->{$message->message_reciver_id->account_type}->name ?? null;
            $message->message_reciver_id->surname = $message->message_reciver_id->{$message->message_reciver_id->account_type}->surname ?? null;
            $message->message_reciver_id->phone_number = $message->message_reciver_id->{$message->message_reciver_id->account_type}->phone_number ?? null;
    
            // Remove nested client/seller objects
            unset($message->message_reciver_id->client);
            unset($message->message_reciver_id->seller);
    
            return $message;
        });

        return response()->json($messages, 200, [], JSON_UNESCAPED_UNICODE);
    }



    public function show_chat_by_user_id($id)
    {
        $user_id_session = Auth::id();
        if($user_id_session != $id)
        {
            return response()->json(['success' => false, 'message' => 'Nie masz dostępu do tej konwersacji!'], 403, [], JSON_UNESCAPED_UNICODE);
        }
        $messages = Message::with([
            'message_sender_id.client:client_id,name,surname,phone_number',
            'message_sender_id.seller:seller_id,name,surname,phone_number',
            'message_reciver_id.client:client_id,name,surname,phone_number',
            'message_reciver_id.seller:seller_id,name,surname,phone_number',
            'message_attachment_id:attachment_id,name,proper_name,path'
        ])
        ->where('sender_id', $id)
        ->orWhere('reciver_id', $id)
        ->get(['message_id', 'chat_id', 'sender_id', 'reciver_id', 'content', 'date_time_of_send', 'attachment_id']);
            

        // Check if there are any messages
        if ($messages->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Brak konwersacji dla dannego użytkownika!'], 404, [], JSON_UNESCAPED_UNICODE);
        }

        $messages = $messages->map(function ($message) {
            // Hide unnecessary fields in the user data
            $message->message_sender_id->makeHidden(['status', 'type', 'email_verified_at', 'created_at', 'updated_at']);
            $message->message_reciver_id->makeHidden(['status', 'type', 'email_verified_at', 'created_at', 'updated_at']);

            // Determine and set the account type and related details for the sender
            if ($message->message_sender_id->client) {
                $message->message_sender_id->account_type = 'client';
            } elseif ($message->message_sender_id->seller) {
                $message->message_sender_id->account_type = 'seller';
            }
            $message->message_sender_id->name = $message->message_sender_id->{$message->message_sender_id->account_type}->name ?? null;
            $message->message_sender_id->surname = $message->message_sender_id->{$message->message_sender_id->account_type}->surname ?? null;
            $message->message_sender_id->phone_number = $message->message_sender_id->{$message->message_sender_id->account_type}->phone_number ?? null;

            // Remove nested client/seller objects
            unset($message->message_sender_id->client);
            unset($message->message_sender_id->seller);

            // Determine and set the account type and related details for the receiver
            if ($message->message_reciver_id->client) {
                $message->message_reciver_id->account_type = 'client';
            } elseif ($message->message_reciver_id->seller) {
                $message->message_reciver_id->account_type = 'seller';
            }
            $message->message_reciver_id->name = $message->message_reciver_id->{$message->message_reciver_id->account_type}->name ?? null;
            $message->message_reciver_id->surname = $message->message_reciver_id->{$message->message_reciver_id->account_type}->surname ?? null;
            $message->message_reciver_id->phone_number = $message->message_reciver_id->{$message->message_reciver_id->account_type}->phone_number ?? null;

            // Remove nested client/seller objects
            unset($message->message_reciver_id->client);
            unset($message->message_reciver_id->seller);

            return $message;
        });

        return response()->json($messages, 200, [], JSON_UNESCAPED_UNICODE);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Message $message)
    {

        // No update method
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $message = Message::find($id);
        if($message)
        {
            $message->delete();
            return $responseContent = json_encode(['success' => true,'message' => 'Wiadomość została usunięta!'], JSON_UNESCAPED_UNICODE,200);
        }
        else
        {
            return $responseContent = json_encode(['success' => false,'message' => 'Wiadomość nie istnieje!'], JSON_UNESCAPED_UNICODE,404);
        }

    }

    public function destroy_by_chat_id($chat_id)
{
    DB::beginTransaction();  
    try {
        
        $message = Message::where('chat_id', $chat_id);

        if ($message->exists()) 
        {
            
            $attachment = Message::where('chat_id', $chat_id)->get();
            $attachment_id = $attachment->pluck('attachment_id')->filter();
            Attachment::whereIn('attachment_id', $attachment_id)->delete();

            $message->delete();
            $chat = Chat::find($chat_id);
            if ($chat) {
                $chat->delete();
            }
            DB::commit();
            return $responseContent = json_encode(['success' => true, 'message' => 'Chat został usunięty!'], JSON_UNESCAPED_UNICODE, 200);
        } 
        else 
        { 
            DB::rollBack();
            return $responseContent = json_encode(['success' => false, 'message' => 'Chat nie istnieje!'], JSON_UNESCAPED_UNICODE, 404);
        }
    } catch (\Exception $e) {
        
        DB::rollBack();
        return $responseContent = json_encode(['success' => false, 'message' => 'Błąd podczas usuwania chatu!'], JSON_UNESCAPED_UNICODE, 500);
    }
}
}
