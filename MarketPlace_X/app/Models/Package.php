<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    public $timestamps = true; 
 
    
    protected $table = 'packages';

   
    protected $primaryKey = 'package_id';

   
    protected $fillable = ['length', 'width', 'height', 'volume', 'company', 'price', 'package_type', 'size_category', 'weight'];

    
    use HasFactory;
   
    


    // Relational mapping
    public function delivery() 
    {
        return $this->hasMany(Delivery::class, 'package_id', 'package_id');
    }
}
