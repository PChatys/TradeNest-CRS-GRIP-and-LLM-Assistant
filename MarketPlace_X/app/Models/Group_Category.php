<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group_Category extends Model
{
    public $timestamps = true; 
 

    protected $table = 'group_categories'; 
     
    
    protected $primaryKey = 'group_category_id'; 
     
     
    protected $fillable = ['name','main_category_id'];  
     
     
    use HasFactory;



    
    // Relational mapping
    
    public function category() 
    {
        return $this->hasMany(Categorie::class, 'group_category_id' , 'group_category_id');
    }

    public function main_category() 
    {
        return $this->belongsTo(Main_Category::class, 'main_category_id' , 'main_category_id');
    }
}
