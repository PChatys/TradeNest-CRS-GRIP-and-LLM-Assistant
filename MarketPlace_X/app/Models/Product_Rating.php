<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Products;
use App\Models\User;



class Product_Rating extends Model
{
    public $timestamps = true; 
 

    protected $table = 'products_rating'; 
     
    
    protected $primaryKey = 'rating_id'; 
     
     
    protected $fillable = ['product_id','user_id','content','rating'];
      

    use HasFactory;



    
    // Relational mappin

    public function user() 
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product() 
    {
        return $this->belongsTo(Product::class, 'product_id' , 'product_id');
    }
   
}
