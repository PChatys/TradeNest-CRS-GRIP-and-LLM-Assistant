<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    public $timestamps = false; 


    protected $table = 'employees'; 


    protected $primaryKey = 'employee_id'; 


    protected $fillable = ['user_id','name','surname','street','house_number','apartment_number','city','zip-code','phone_number'];
    

    use HasFactory;



    
    // Relational mapping

    public function user() 
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
