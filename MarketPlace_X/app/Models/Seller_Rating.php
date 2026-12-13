<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Seller_Rating extends Model
{
    protected $table = 'sellers_rating'; 
     
    
    protected $primaryKey = 'rating_id'; 
     
     
    protected $fillable = ['seller_id','user_id','rating','content','created_at','updated_at'];
    

    use HasFactory;



    
    // Relational mapping

    public function user() 
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function seller() 
    {
        return $this->belongsTo(Seller::class, 'seller_id' , 'seller_id');
    }
}
