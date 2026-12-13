<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    public $timestamps = true; 
 

    protected $table = 'payments'; 
     
    
    protected $primaryKey = 'payment_id';  // Primary key


    public $incrementing = false;          // If primary key is autoincrementing


    protected $keyType = 'string';         // If primary key is not integer
     
     
    protected $fillable = ['payment_type','external_payment_id','status'];  // DELETE COMPANY
    
    
    use HasFactory;



    
    // Relational mapping
    
    public function detail_order() 
    {
        return $this->hasOne(Detail_Order::class, 'payment_id', 'payment_id');
    }

    public function order_archive() 
    {
        return $this->hasMany(Order_Archive::class, 'payment_id' , 'payment_id');
    }
}
