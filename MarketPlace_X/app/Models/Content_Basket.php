<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Content_Basket extends Model
{
    public $timestamps = false; 
 

    protected $table = 'content_basket'; 
     
    
    protected $primaryKey = 'id'; 
     
     
    protected $fillable = ['basket_id','product_id','quantity','price'];


    use HasFactory;



    
    // Relational mapping
    
    public function basket() 
    {
        return $this->belongsTo(Basket::class, 'basket_id' , 'basket_id');
    }

    public function product() 
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
