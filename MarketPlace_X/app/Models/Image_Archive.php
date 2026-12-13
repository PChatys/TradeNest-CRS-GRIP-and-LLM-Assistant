<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Image_Archive extends Model
{
    public $timestamps = false; 
 

    protected $table = 'images_archive'; 
    
    
    protected $primaryKey = 'image_proper_name'; 


    protected $keyType = 'string';

    
    public  $incrementing = false;
    
    
    protected $fillable = ['path','created_at'];
    
    
    use HasFactory;



    
    // Relational mapping

        //Relation one to many
        public function image_product_archive() 
        {
            return $this->hasMany(Image_Product_Archive::class, 'image_proper_name' , 'image_proper_name');
        }


        //Relation many to many

        public function product_archive() 
        {
            return $this->belongsToMany(Product_Archive::class, 'image_products_archive', 'image_proper_name', 'product_archive_id')->withPivot('created_at');
        }
}
