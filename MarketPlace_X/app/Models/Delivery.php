<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    public $timestamps = false; 
 

    protected $table = 'deliveries'; 
     
    
    protected $primaryKey = 'delivery_id'; 
     
     
    protected $fillable = ['order_id','user_id', 'seller_id', 'package_id'];
      

    use HasFactory;



    
    // Relational mapping   

    public function detail_order()
    {
        return $this->belongsTo(Detail_Order::class, 'order_id' , 'order_id'); 
    }

    public function package()
    {
        return $this->belongsTo(Package::class, 'package_id' , 'package_id');
    }

}
