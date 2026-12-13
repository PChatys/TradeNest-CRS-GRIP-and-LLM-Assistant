<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    public $timestamps = true; 
 

    protected $table = 'categories'; 
     
    
    protected $primaryKey = 'category_id'; 
     
     
    protected $fillable = ['name'];  
     
     
    use HasFactory;



    
    // Relational mapping
    
    public function product() 
    {
        return $this->hasMany(Product::class, 'category_id' , 'category_id');
    }

    public function group_category() 
    {
        return $this->belongsTo(Group_Category::class, 'group_category_id' , 'group_category_id');
    }
}
