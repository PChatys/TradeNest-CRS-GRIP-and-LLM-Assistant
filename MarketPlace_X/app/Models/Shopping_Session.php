<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shopping_Session extends Model
{
    public $timestamps = true; 
 

    protected $table = 'shopping_sessions'; 
     
    
    protected $primaryKey = 'session_id'; 


    public $incrementing = false;  


    protected $keyType = 'string';  
     
     
    protected $fillable = ['user_id'];  
     
     
    use HasFactory;



    
    // Relational mapping

    public function user() 
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function basket() 
    {
        return $this->hasMany(Basket::class, 'session_id' , 'session_id');
    }
}
