<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Message;

class Chat extends Model
{
    public $timestamps = false; 
 

    protected $table = 'chats'; 
    

    protected $primaryKey = 'chat_id'; 
 

    use HasFactory;



    
    // Relational mapping

    public function message()
    {
        return $this->hasOne(Message::class, 'chat_id' , 'chat_id');
    }
}
