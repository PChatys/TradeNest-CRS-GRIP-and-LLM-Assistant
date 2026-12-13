<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Point extends Model
{   public $timestamps = false; 
 

    protected $table = 'points'; 
     
    
    protected $primaryKey = 'id'; 
     
     
    protected $fillable = ['client_id','seller_id','points']; 


    use HasFactory;



    
    // Relational mapping

    public function client() 
    {
        return $this->belongsTo(Client::class, 'client_id' , 'client_id');
    }

    public function seller() 
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
    }
}
