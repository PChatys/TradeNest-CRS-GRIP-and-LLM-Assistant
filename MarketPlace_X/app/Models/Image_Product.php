<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Image_Product extends Model
{
    public $timestamps = false; 
 

    protected $table = 'image_products'; 
     
    
    protected $primaryKey = 'image_product_id'; 
     
     
    protected $fillable = ['image_name','path','image_proper_name','product_id'];  
     
     
    use HasFactory;




    // Relational mapping

        //Relation one to many

        public function product() 
        {
            return $this->belongsTo(Product::class, 'product_id' , 'product_id');
        }

        

        //Relation many to many

        public function product_archives() 
        {
            return $this->belongsToMany(Product_Archive::class, 'image_products_archive', 'image_proper_name', 'product_archive_id');
        }
}
