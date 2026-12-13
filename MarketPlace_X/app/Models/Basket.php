<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Basket extends Model
{
    public $timestamps = true; 
 

    protected $table = 'basket'; 
     
    
    protected $primaryKey = 'basket_id'; 
     
     
    protected $fillable = ['session_id','created_at','updated_at','end_date_basket'];
      

    use HasFactory;



    
    // Relational mapping
    
    public function content_basket() 
    {
        return $this->hasMany(Content_Basket::class, 'basket_id' , 'basket_id');
    }

    public function shopping_session() 
    {
        return $this->belongsTo(Shopping_Session::class, 'session_id' , 'session_id');
    }
}

