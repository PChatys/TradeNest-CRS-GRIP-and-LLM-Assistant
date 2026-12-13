<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Seller extends Model
{
    public $timestamps = false; 
 

    protected $table = 'sellers'; 
     
    
    protected $primaryKey = 'seller_id'; 
     
     
    protected $fillable = ['user_id','company_id','name','surname','phone_number']; 
    

    use HasFactory;



    
    //Relational mapping

        //Relation one to many
        public function company() 
        {
            return $this->belongsTo(Company::class, 'company_id', 'company_id');
        }

        public function user() 
        {
            return $this->belongsTo(User::class, 'user_id', );
        }

        public function point() 
        {
            return $this->hasMany(Point::class, 'seller_id', 'seller_id');
        }
        
        public function prize() 
        {
            return $this->hasMany(Prize::class, 'seller_id', 'seller_id');
        }

        public function product() 
        {
            return $this->hasMany(Product::class, 'seller_id', 'seller_id');
        }

        public function seller_rating() 
        {
            return $this->hasMany(Seller_Rating::class, 'seller_id' , 'seller_id');
        }

        public function conditions_for_awarding_points() 
        {
            return $this->hasMany(Conditions_For_Awarding_Points::class, 'seller_id', 'seller_id');
        }

        public function order_seller() 
        {
            return $this->hasMany(Order_Seller::class, 'seller_id' , 'seller_id');
        }

        //Relation many to many

        public function client() 
        {
            return $this->belongsToMany(Client::class, 'points', 'seller_id', 'client_id')->withPivot('points');
        }

        public function user_to_many() 
        {
            return $this->belongsToMany(User::class, 'sellers_rating', 'seller_id', 'user_id')->withPivot('rating','content','created_at','updated_at');
        }

        public function detail_order() 
        {
            return $this->belongsToMany(Detail_Order::class, 'orders_seller', 'seller_id', 'order_id')->withPivot('total','status_order');
        }



     

}
