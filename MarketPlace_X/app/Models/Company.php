<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    public $timestamps = false; 
 

    protected $table = 'company'; 
    

    protected $primaryKey = 'company_id'; 
    
    
    protected $fillable = ['name','street','house_number','local_number','city','zip_code','NIP']; 

    
    use HasFactory;



    
    // Relational mapping
    
    public function seller() 
    {
        return $this->hasOne(Seller::class, 'company_id' , 'company_id');
    }

    public function client() 
    {
        return $this->hasOne(Client::class, 'company_id', 'company_id');
    }

    public function image_company() 
    {
        return $this->hasMany(Image_Company::class, 'company_id', 'company_id');
    }
}
