<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class List_Order_Items extends Model
{
    public $timestamps = true; 
 

    protected $table = 'list_order_items'; 
     
    
    protected $primaryKey = 'order_item_id'; 
     
     
    protected $fillable = ['order_id','product_id','quantity','price','created_at','updated_at'];
    
      
    use HasFactory;



    
    // Relational mapping

    public function detail_order() 
    {
        return $this->belongsTo(Detail_Order::class, 'order_id' , 'order_id');
    }

    public function product() 
    {
        return $this->belongsTo(Product::class, 'product_id' , 'product_id');
    }
}

