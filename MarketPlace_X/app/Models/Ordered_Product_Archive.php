<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ordered_Product_Archive extends Model
{
    public $timestamps = false; 
 

    protected $table = 'ordered_products_archive'; 
     
    
    protected $primaryKey = 'ordered_product_id'; 
     
     
    protected $fillable = ['product_archive_id','order_id','quantity','price','buying_date'];  
     
     
    use HasFactory;



    
    // Relational mapping
    
    public function order_archive() 
    {
        return $this->belongsTo(Order_Archive::class, 'order_id' , 'order_archive_id');
    }

    public function product_archive() 
    {
        return $this->belongsTo(Product_Archive::class, 'product_archive_id' , 'product_archive_id');
    }

        
}
