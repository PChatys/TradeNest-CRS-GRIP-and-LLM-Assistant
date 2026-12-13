<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    public $timestamps = false; 
 

    protected $table = 'attachments'; 
     
    
    protected $primaryKey = 'attachment_id'; 
     
     
    protected $fillable = ['name','proper_name','path'];  
   

    use HasFactory;



    
    // Relational mapping
    
    public function  attachment_message() 
    {
        return $this->hasOne(Message::class, 'attachment_id', 'attachment_id');
    }
}
