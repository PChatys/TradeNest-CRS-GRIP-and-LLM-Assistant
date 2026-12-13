<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Conditions_For_Awarding_Points extends Model
{
    public $timestamps = false; 
 

    protected $table = 'conditions_for_awarding_points'; 
     
    
    protected $primaryKey = 'id'; 
     
     
    protected $fillable = ['seller_id','amount_divisor','points','start_date','end_date'];  
   

    use HasFactory;



    
    // Relational mapping
    
    public function seller() 
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
    }
  
}

