<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message_Archive extends Model
{
    public $timestamps = false; 
 

    protected $table = 'messages_archive'; 
     
    
    protected $primaryKey = 'message_archive_id'; 
     
     
    protected $fillable = ['message_id','chat_id','sender_id','reciver_id','contents','date_time_of_send','attachment_id','archive_date'];



    
    // Relational mapping

    public function attachment_archive() 
    {
        return $this->belongsTo(Attachment_Archive::class, 'attachment_id', 'attachment_id');
    }

    public function user_sender_archive() 
    {
        return $this->belongsTo(User_Archive::class, 'sender_id', 'user_archive_id');
    }

    public function user_reciver_archive() 
    {
        return $this->belongsTo(User_Archive::class, 'reciver_id', 'user_archive_id');
    }


      
}
