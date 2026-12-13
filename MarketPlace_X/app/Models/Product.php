<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{  
    public $timestamps = true; 
 

    protected $table = 'products'; 
     
    
    protected $primaryKey = 'product_id'; 
     
     
    protected $fillable = ['seller_id','name','description','price','quantity','condition','category_id','created_at','updated_at','length','width','height','weight'];
    

    use HasFactory;
    


    
    // Relational mapping

        //Relation one to many
        
        public function category()
        {
            return $this->belongsTo(Categorie::class, 'category_id' , 'category_id');
        }
        
        public function image_product() 
        {
            return $this->hasMany(Image_Product::class, 'product_id' , 'product_id');
        }

        public function product_rating() 
        {
            return $this->hasMany(Product_Rating::class, 'product_id' , 'product_id');
        }

        public function seller() 
        {
            return $this->belongsTo(Seller::class, 'seller_id' , 'seller_id');
        }

        public function list_order_items() 
        {
            return $this->hasMany(List_Order_Items::class, 'product_id' , 'product_id');
        }

        public function content_basket() 
        {
            return $this->hasMany(Content_Basket::class, 'product_id' , 'product_id');
        }

        public function favorite() 
        {
            return $this->hasMany(Favorite::class, 'product_id' , 'product_id');
        }

        public function main_image()
        {
            return $this->hasOne(Image_Product::class,'product_id' , 'product_id')->orderBy('image_product_id', 'asc');
        }


        //Relation many to many

        public function user() 
        {
            return $this->belongsToMany(User::class, 'product_rating', 'product_id', 'user_id')->withPivot('content','rating','created_at','updated_at');
        }

        public function detail_order() 
        {
            return $this->belongsToMany(Detail_Order::class, 'list_order_items', 'product_id', 'order_id')->withPivot('quantity','price','created_at','updated_at');
        }

        public function client() 
        {
            return $this->belongsToMany(Client::class, 'favorites' , 'product_id', 'client_id')->withPivot('created_at');
        }
}
