<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipping_Address_List extends Model
{

    public $timestamps = true; 
 

    protected $table = 'shipping_addresses_list'; 
     
    
    protected $primaryKey = 'shipping_address_id'; 
     
     
    protected $fillable = ['user_id','name','surname','phone_number','street','house_number','apartment_number','city','zip_code','company_name','NIP'];
      

    use HasFactory;



    
    // Relational mappin
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

}
