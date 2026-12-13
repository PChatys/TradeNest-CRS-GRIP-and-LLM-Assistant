<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prize extends Model
{
    public $timestamps = false; 
 

    protected $table = 'prizes'; 
     
    
    protected $primaryKey = 'prize_id'; 
     
     
    protected $fillable = ['seller_id','min_points','type_discount','discount','name','start_date','end_date'];  


    use HasFactory;




    // Relational mapping
    
        //Relation one to many
        
        public function seller() 
        {
            return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
        }
        
        public function prize_used() 
        {
            return $this->hasMany(Prize_Used ::class, 'prize_id', 'prize_id');
        }

        //Relation many to many

        public function client() 
        {
            return $this->belongsToMany(Client::class, 'prizes_used', 'prize_id', 'clients_id')->withPivot('used_date');
        }
    
}
