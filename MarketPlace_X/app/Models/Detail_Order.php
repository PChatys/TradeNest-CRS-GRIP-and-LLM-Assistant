<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Detail_Order extends Model
{
    public $timestamps = true; 
 

    protected $table = 'details_order'; 
     
    
    protected $primaryKey = 'order_id';


    public $incrementing = false;
    

    protected $keyType = 'string';
     
     
    protected $fillable = ['order_id','user_id','name','surname','phone_number','street','house_number','apartment_number','city','zip_code','company_name','NIP','total','delivery_type','payment_id','order_status','created_at','updated_at'];
    
    
    use HasFactory;



    
    // Relational mapping

        //Relation one to many

        public function user()
        {
            return $this->belongsTo(User::class, 'user_id'); 
        }

        public function payment() 
        {
            return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
        }

        public function list_order_items() 
        {
            return $this->hasMany(List_Order_Items::class, 'order_id', 'order_id');
        }

        public function delivery() 
        {
            return $this->hasMany(Delivery::class, 'order_id' , 'order_id'); 
        }

        public function order_seller() 
        {
            return $this->hasMany(Order_Seller::class, 'order_id' , 'order_id');
        }

        //Relation many to many
        public function product() 
        {
            return $this->belongsToMany(Product::class, 'list_order_items', 'order_id', 'product_id')->withPivot('quantity','price','created_at','updated_at');
        }
        
        public function seller() 
        {
            return $this->belongsToMany(Seller::class, 'orders_seller', 'order_id', 'seller_id')->withPivot('total','status_order');
        }
}
