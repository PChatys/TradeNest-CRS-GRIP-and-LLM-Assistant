<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipping_Address_Archive extends Model
{
    public $timestamps = false; 
 

    protected $table = 'shipping_address_archive'; 
     
    
    protected $primaryKey = 'address_id'; 
     
     
    protected $fillable = ['name','surname','phone_number','street','house_number','apartment_number','city','zip_code','name_company']; 
    

    use HasFactory;



    
    //Relational mapping
    function order_archive()
    {
        return $this->hasMany(Order_Archive::class, 'address_id', 'address_id');
    }
}
