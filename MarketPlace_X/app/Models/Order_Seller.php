<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order_Seller extends Model
{
    public $timestamps = true; 
 

    protected $table = 'orders_seller'; 
     
    
    protected $primaryKey = 'order_seller_id'; 
     
     
    protected $fillable = ['order_id','seller_id','total','status_order'];
      

    use HasFactory;



    
    // Relational mapping

    public function detail_order()
    {
        return $this->belongsTo(Detail_Order::class, 'order_id', 'order_id');
    }

    public function seller()
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
    }
}
