<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Image_Product_Archive extends Model
{
    public $timestamps = false; 
 

    protected $table = 'image_products_archive'; 
    
    
    protected $primaryKey = 'image_product_id'; 
    
    
    protected $fillable = ['product_archive_id','image_proper_name','created_at'];
    
    
    use HasFactory;



    
    // Relational mapping

    public function product_archive() 
    {
        return $this->belongsTo(Product_Archive::class, 'product_archive_id', 'product_archive_id');
    }

    public function image_archive() 
    {
        return $this->belongsTo(Image_Archive::class, 'image_proper_name', 'image_proper_name');
    }

    

    
}
