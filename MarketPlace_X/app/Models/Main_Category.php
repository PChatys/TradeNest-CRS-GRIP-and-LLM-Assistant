<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Main_Category extends Model
{
    public $timestamps = true; 
 

    protected $table = 'main_categories'; 
     
    
    protected $primaryKey = 'main_category_id'; 
     
     
    protected $fillable = ['name'];  
     
     
    use HasFactory;



    
    // Relational mapping
    
    public function group_category() 
    {
        return $this->hasMany(Group_Category::class, 'main_category_id' , 'main_category_id');
    }
}
