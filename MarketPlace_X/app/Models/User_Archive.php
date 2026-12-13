<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class User_Archive extends Model
{
    public $timestamps = true; 
 

    protected $table = 'users_archive'; 
     
    
    protected $primaryKey = 'user_archive_id'; 
     
     
    protected $fillable = ['user_id','email','type_account','NIP','created_at','updated_at'];
     

    use HasFactory;



    
    // Relational mapping

    public function message_archive_sender() 
    {
        return $this->hasMany(Message_Archive::class, 'sender_id', 'user_id');
    }

    public function message_archive_reciver() 
    {
        return $this->hasMany(Message_Archive::class, 'reciver_id', 'user_id');
    }

    public function product_archive() 
    {
        return $this->hasMany(Product_Archive::class, 'user_id', 'user_id');
    }

    public function contact_archive() 
    {
        return $this->hasMany(Contact_Archive::class, 'user_id', 'user_id');
    }
}
