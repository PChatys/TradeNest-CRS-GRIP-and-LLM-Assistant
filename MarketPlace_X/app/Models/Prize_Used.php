<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prize_Used extends Model
{
    public $timestamps = false; 
 

    protected $table = 'prizes_used'; 
     
    
    protected $primaryKey = 'prize_used_id'; 
     
     
    protected $fillable = ['client_id','used_date','prize_id'];

    
    use HasFactory;




    // Relational mapping

    public function client() 
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function prize() 
    {
        return $this->belongsTo(Prize::class, 'prize_id', 'prize_id');
    }

    


}
