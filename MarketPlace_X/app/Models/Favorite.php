<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    public $timestamps = false; 
 

    protected $table = 'favorites'; 
     
    
    protected $primaryKey = 'favorite_id'; 
     
     
    protected $fillable = ['product_id','client_id','created_at'];  
     
     
    use HasFactory;



    
    // Relational mapping
    
    public function product() 
    {
        return $this->belongsTo(Product::class, 'product_id' , 'product_id');
    }

    public function client() 
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }
}
