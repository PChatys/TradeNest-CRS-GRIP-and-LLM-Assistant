<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User_Archive;

class Contact_Archive extends Model
{
    public $timestamps = true; 
 

    protected $table = 'contact_archive'; 
     
    
    protected $primaryKey = 'contact_id'; 
     
     
    protected $fillable = ['user_id','name_surname','phone_number','street','house_number','apartment_number','city','zip_code','name_company'];  
   

    use HasFactory;



    
    // Relational mapping
    
    public function archive_user() 
    {
        return $this->belongsTo(User_Archive::class, 'user_id', 'user_id');
    }
}
