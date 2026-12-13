<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\MessageArchiveRequest;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Message_Archive;
use Illuminate\Http\Request;
use Termwind\Components\Raw;
use App\Models\User;
use App\Models\User_Archive;
use App\Models\Client;
use App\Models\Seller;
use App\Models\Company;
use App\Models\Attachment;
use App\Models\Attachment_Archive;
use App\Models\Contact_Archive;
use Illuminate\Support\Facades\DB;


class RestApiMessageArchiveController extends Controller
{ 
    protected $company;
    protected $contact;
    protected $user;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $messages_archive = Message_Archive::with([
            'attachment_archive' => function ($query) {
                $query->select('attachment_id','path', 'proper_name');  // Select only the necessary columns
            },
            'user_sender_archive' => function ($query) {
                $query->select('user_archive_id', 'name_surname', 'email', 'phone_number');  // Select only the necessary columns
            },
            'user_reciver_archive' => function ($query) { // Select only the necessary columns
                $query->select('user_archive_id', 'name_surname', 'email', 'phone_number'); 
            }
        ])->get();
        if($messages_archive->isEmpty())
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak wiadomości w archiwum!'], JSON_UNESCAPED_UNICODE, 404);
        }
        else{   return response()->json($messages_archive);   } 
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MessageArchiveRequest $request)
    {
        $data = $request->validated();
        $chat = Chat::where('chat_id', $data['chat_id'])->first();
        if($chat != null)
        {
            // Archive users
            $users_chat = Message::where('chat_id', $data['chat_id'])->first();
            $sender_id = $users_chat->sender_id;
            $this->archive_users($sender_id);
            $reciver_id = $users_chat->reciver_id;
            $this->archive_users($reciver_id);
            //Archives attachments
            $messages = Message::where('chat_id', $data['chat_id'])->get();
            $messages_id = $messages->pluck('message_id')->filter();

            foreach($messages_id as $message_id)
            {
                $message = Message::where('message_id', $message_id)->first();
                $message_archive = new Message_Archive();
                $message_archive->message_id = $message->message_id;
                $message_archive->chat_id = $message->chat_id;
                $message_archive->sender_id = $message->sender_id;
                $message_archive->reciver_id = $message->reciver_id;
                $message_archive->content = $message->content;
                //
                $attachment_id = $message->attachment_id;
                $attachment = Attachment::where('attachment_id', $attachment_id)->first();
                $check_archive_attachment = Attachment_Archive::where('attachment_id', $attachment_id)->first();
                if($check_archive_attachment == null && $attachment != null)
                {
                    $attachment_archive = new Attachment_Archive();
                    $attachment_archive->attachment_id = $attachment->attachment_id;
                    $attachment_archive->name = $attachment->name;
                    $attachment_archive->path = $attachment->path;
                    $attachment_archive-> proper_name = $attachment->proper_name;
                    $attachment_archive->archive_date = now();
                    $attachment_archive->save();
                }
                //
                $message_archive->date_time_of_send = $message->date_time_of_send;
                $message_archive->attachment_id = $message->attachment_id;
                $message_archive->archive_date = now();
                $message_archive->save();
                if($attachment != null)
                {
                    $attachment->delete();
                }
                
                $message->delete();
            }
            $chat->delete();
            return $responseContent = json_encode(['success' => true, 'message' => 'Chat został zarchiwizowany'], JSON_UNESCAPED_UNICODE, 200);

        }
        
       
    }


    public function archive_users(int $user_id)
    {
  
        
    $user = User::with(['client.company', 'seller.company','employee'])->where('id', $user_id)->first();
    
    if (!$user) {  
        return response()->json(['success' => false, 'message' => 'Użytkownik nie został znaleziony.'], 404, [], JSON_UNESCAPED_UNICODE);
    }

    // Check if user is already archived
    $user_archive_exist = User_Archive::where('user_id', $user_id)->first();

    if (!$user_archive_exist) {
        $user_archive = new User_Archive();
        $user_archive->user_id = $user->id;
        $user_archive->email = $user->email;
        $type = $user->type;

        // Archive user data based on user type
        if ($type == 1) 
        {  // Client
            $user_archive->type_account = 'client';
            $user_archive->NIP = $user->client->company->NIP ?? null;
            
        }
        elseif ($type == 2) 
        {  // Seller
            $user_archive->type_account = 'seller';
            $user_archive->NIP = $user->seller->company->NIP ?? null;
        }

        elseif($type == 3)
        {
            $user_archive->type_account = 'client&seller';
            $user_archive->NIP = $user->seller->company->NIP ?? null;
            
        }
        elseif($type == 4)
        {
            $user_archive->type_account = 'employee';
        }
       
        
        $user_archive->save();  
    } 
    else { $type = $user_archive_exist->type_account;}
    
    // Save appropriate contact details and company based on user type
    if ($type == 'client' || $type == 1) 
    {
        $contact = $user->client;
        $company = $user->client->company ?? null;
    } 
    elseif ($type == 'seller' || $type == 2) 
    {
        $contact = $user->seller;
        $company = $user->seller->company ?? null;
    } 
    elseif($type == 'client&seller' || $type == 3)
    {
        $contact_client = $user->client;
        $contact_seller = $user->seller;
        $company = $user->seller->company ?? null;
        
        
        
    }
    elseif($type == 'employee' || $type == 4)
    {
        $contact = $user->employee;
    }
    else 
    {
        
        return response()->json(['success' => false, 'message' => 'Nieprawidłowy typ użytkownika.'], 400, [], JSON_UNESCAPED_UNICODE);
    }
   
    
        // ===============Check if contact exists in archive [Contact_Archive]============================
        $contact_archive_query = null;
        $contact_archive_query_client = null;
        $contact_archive_query_seller = null;

        if($type != 'client&seller' )
        {
            $contact_archive_query = Contact_Archive::where('user_id', $user_id)
                ->where('name_surname', $contact->name . ' ' . $contact->surname)
                ->where('phone_number', $contact->phone_number);
                
        }
        elseif($type == 'client&seller' || $type == 3)
        {
            $contact_archive_query_client = Contact_Archive::where('user_id', $user_id)->where('name_surname', $contact_client->name . ' ' . $contact_client->surname)
            ->where('phone_number', $contact_client->phone_number);

            $contact_archive_query_seller = Contact_Archive::where('user_id', $user_id)->where('name_surname', $contact_seller->name . ' ' . $contact_seller->surname)
            ->where('phone_number', $contact_seller->phone_number);

        }
        // Check if account is hybrid seller&client
        $account_hybrid_seller_clients = '';
        $contact_archive = null;

        if ($type == 'client' || $type == 1) 
        {
            
            $contact_archive_query->where('street', $contact->street)
                ->where('house_number', $contact->house_number)
                ->where('city', $contact->city)
                ->where('zip_code', $contact->zip_code);

                
            if (!empty($contact->apartment_number)) 
            {
                $contact_archive_query->where('apartment_number', $contact->apartment_number);
            }

            if ($company) 
            {
                $contact_archive_query->where('name_company', $company->name);
            }
        } 
        elseif ($type == 'seller' || $type == 2) 
        {
            
            $contact_archive_query->where('street', $company->street)
                ->where('house_number', $company->house_number)
                ->where('city', $company->city)
                ->where('zip_code', $company->zip_code)
                ->where('name_company', $company->name);

            if (!empty($company->local_number)) 
            {
                $contact_archive_query->where('apartment_number', $company->local_number);
            }
        }
        elseif ($type == 'client&seller' || $type == 3)
        {
            
           
            // Two cases with seller and clients
           
            $contact_archive_query_client->where('street', $contact_client->street)
                ->where('house_number', $contact_client->house_number)
                ->where('city', $contact_client->city)
                ->where('zip_code', $contact_client->zip_code)
                ->where('name_company', $company->name);

                if (!empty($contact_client->apartment_number)) 
                {
                    $contact_archive_query_client->where('apartment_number', $contact_client->apartment_number);
                }

                if ($company) 
                {
                    $contact_archive_query_client->where('name_company', $company->name);
                }

            $contact_archive_query_seller->where('street', $company->street)
                ->where('house_number', $company->house_number)
                ->where('city', $company->city)
                ->where('zip_code', $company->zip_code)
                ->where('name_company', $company->name);

                if ($company) 
                {
                    $contact_archive_query_seller->where('name_company', $company->name);
                }

                if (!empty($contact_seller->local_number)) 
                {
                    $contact_archive_query_seller->where('apartment_number', $contact_seller->local_number);
                }

            if($contact_archive_query_client->first() == null && $contact_archive_query_seller->first()!= null)
            {
                
                $account_hybrid_seller_clients = 'client';
            }
            elseif($contact_archive_query_client->first() != null && $contact_archive_query_seller->first() == null)
            {
              
                $account_hybrid_seller_clients = 'seller';
            }
            elseif ($contact_archive_query_client->first()== null && $contact_archive_query_seller->first()==null)
            {
                
                $account_hybrid_seller_clients = 'client&seller';
            }
                    
        }
        elseif($type == 'employee' || $type == 4)
        {
            $contact_archive_query->where('street', $contact->street)
                ->where('house_number', $contact->house_number)
                ->where('city', $contact->city)
                ->where('zip_code', $contact->zip_code);

            if (!empty($contact->apartment_number)) 
            {
                $contact_archive_query->where('apartment_number', $contact->apartment_number);
            }
        }
        if($type != 'client&seller'){ $contact_archive = $contact_archive_query->first(); }

//===================================================================================================

        // If contact does not exist in archive, save it
        if (!$contact_archive || $account_hybrid_seller_clients != '')
        {
            
            if($type != 'client&seller' )
            {
                $contact_archive_user = new Contact_Archive();
                $contact_archive_user->user_id = $user_id;
                $contact_archive_user->name_surname = $contact->name . ' ' . $contact->surname;
                $contact_archive_user->phone_number = $contact->phone_number ?? null;

                if ($type == 'client' || $type == 1) 
                {
                    // Archive client data
                    if($contact->street != null || $contact->house_number != null || $contact->city != null || $contact->zip_code != null)
                    {
                    
                    $contact_archive_user->street = $contact->street;
                    $contact_archive_user->house_number = $contact->house_number;
                    $contact_archive_user->apartment_number = $contact->apartment_number ?? null;
                    $contact_archive_user->city = $contact->city;
                    $contact_archive_user->zip_code = $contact->zip_code;
                    $contact_archive_user->name_company = $company->name ?? null;
                    $contact_archive_user->save();  

                    }
                } 
                elseif ($type == 'seller' || $type == 2) 
                {
                    // Archive seller data
                    $contact_archive_user->street = $company->street;
                    $contact_archive_user->house_number = $company->house_number;
                    $contact_archive_user->apartment_number = $company->local_number ?? null;
                    $contact_archive_user->city = $company->city;
                    $contact_archive_user->zip_code = $company->zip_code;
                    $contact_archive_user->name_company = $company->name ?? null;
                    $contact_archive_user->save();  
                }

                elseif($type == 'employee' || $type == 4)
                {
                    $contact_archive_user->street = $contact->street;
                    $contact_archive_user->house_number = $contact->house_number;
                    $contact_archive_user->apartment_number = $contact->apartment_number ?? null;
                    $contact_archive_user->city = $contact->city;
                    $contact_archive_user->zip_code = $contact->zip_code;
                    $contact_archive_user->save();  
                }

            }
            
            else if ($type == 'client&seller' || $type == 3)
            {
                $archiveContact = function ($user_id, $contact, $company = null) {
                    
                    $contact_archive_user = new Contact_Archive();
                    $contact_archive_user->user_id = $user_id;
                    $contact_archive_user->name_surname = $contact->name . ' ' . $contact->surname;
                    $contact_archive_user->phone_number = $contact->phone_number ?? null;
                    
                    if($contact->street != null || $contact->house_number != null || $contact->city != null || $contact->zip_code != null ||$company != null) {
                        $contact_archive_user->street = $contact->street ?? $company->street;
                        $contact_archive_user->house_number = $contact->house_number ?? $company->house_number;
                        $contact_archive_user->apartment_number = $contact->apartment_number ?? $contact->local_number ?? null;
                        $contact_archive_user->city = $contact->city ?? $company->city;
                        $contact_archive_user->zip_code = $contact->zip_code ?? $company->zip_code;
                    }

                    $contact_archive_user->name_company = $company->name ?? null;
                    
                    $contact_archive_user->save();
                };

                if ($account_hybrid_seller_clients === 'client') {
                    $archiveContact($user_id, $contact_client, $company);
                } elseif ($account_hybrid_seller_clients === 'seller') {
                    $archiveContact($user_id, $contact_seller, $company);
                } elseif ($account_hybrid_seller_clients === 'client&seller') {
                    $archiveContact($user_id, $contact_client, $company);
                    $archiveContact($user_id, $contact_seller, $company);
                }
            }   
        }
    
}

    /**
     * Display the specified resource.
     */
    public function show(Message_Archive $messages_Archive)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Message_Archive $messages_Archive)
    {
        //No update in archive
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $message_archive = Message_Archive::where('chat_id', $id)->get();

            if ($message_archive->isNotEmpty()) 
            {
                foreach ($message_archive as $message) 
                {
                    $attachment_id = $message->attachment_id;

                    $attachment = Attachment_Archive::where('attachment_id', $attachment_id)->first();
                    if ($attachment) { $attachment->delete(); }

                    $message->delete();
                }

                DB::commit();
                return response()->json(['success' => true, 'message' => 'Konwersacja została usunięta.'], 200, [], JSON_UNESCAPED_UNICODE);
            } 
            else 
            {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Konwersacja nie istnieje w archiwum.'], 404, [], JSON_UNESCAPED_UNICODE);
            }
        } catch (\Exception $e) {

            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Wystąpił błąd podczas przetwarzania żądania.'], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }
}
