<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{

    public $timestamps = false; 
    

    protected $table = 'clients'; 
    

    protected $primaryKey = 'client_id'; 
    
    
    protected $fillable = ['user_id','name','surname','street','house_number','apartment_number','city','zip_code','company_id','phone_number']; 
    

    use HasFactory;




    // Relational mapping

        //Relation one to many

        public function user() 
        {
            return $this->belongsTo(User::class, 'user_id' , 'id');
        }

        public function company() 
        {
            return $this->belongsTo(Company::class, 'company_id' , 'company_id');
        }

        public function point() 
        {
            return $this->hasMany(Point::class, 'client_id' , 'client_id');
        }

        public function prize_used() 
        {
            return $this->hasMany(Prize_Used::class, 'client_id', 'client_id');
        }

        public function favorite() 
        {
            return $this->hasMany(Favorite::class, 'client_id', 'client_id');
        }

        //Relation many to many
        
        public function seller() 
        {
            return $this->belongsToMany(Seller::class ,'points','client_id','seller_id' )->withPivot('points');
        } 
        
        public function prize() 
        {
            return $this->belongsToMany(Prize::class, 'prizes_used', 'client_id', 'prize_id')->withPivot('used_date');
        }  

        public function product()
        {
            return $this->belongsToMany(Product::class, 'favorites', 'client_id', 'product_id')->withPivot('created_at');
        }

}
