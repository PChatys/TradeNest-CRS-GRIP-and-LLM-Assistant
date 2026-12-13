<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    public $timestamps = false; 
 

    protected $table = 'messages'; 
    

    protected $primaryKey = 'message_id'; 
    
    
    protected $fillable = ['chat_id','sender_id','reciver_id','content','date_of_time_sender', 'attachment_id'];  
 
 
    use HasFactory;



    
    // Relational mapping
    
    public function  message_sender_id() 
    {
        return $this->belongsTo(User::class, 'sender_id', 'id');
    }

    public function  message_reciver_id() 
    {
        return $this->belongsTo(User::class, 'reciver_id', 'id');
    }
    
    public function  message_attachment_id() 
    {
        return $this->belongsTo(Attachment::class, 'attachment_id', 'attachment_id');
    }

    public function chat() 
    {
        return $this->belongsTo(Chat::class, 'chat_id', 'chat_id');
    }

}
