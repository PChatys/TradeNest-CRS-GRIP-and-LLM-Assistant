<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attachment_Archive extends Model
{
    public $timestamps = false; 
 

    protected $table = 'attachments_archive'; 
     
    
    protected $primaryKey = 'attachment_archive_id'; 
     
     
    protected $fillable = ['attachment_id','name','proper_name','path','archive_date'];
      

    use HasFactory;



    
    // Relational mapping
    
    public function message_archive() 
    {
        return $this->hasOne(Message_Archive::class, 'attachment_id', 'attachment_id');
    }



}
