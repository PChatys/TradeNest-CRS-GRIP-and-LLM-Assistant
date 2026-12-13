<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Product_Rating;
use App\Models\Seller_Rating;
use App\Models\Shopping_session;
use App\Models\Details_Order;
use App\Models\Message;


class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'role',
        'status',
        'type',
        'password',
        'is_blocked',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relational mapping

        //Relation one to many
        public function product_rating()
        {
            return $this->hasMany(Product_Rating::class, 'id' , 'user_id');
        }
        public function client() 
        {
            return $this->hasOne(Client::class, 'user_id' , 'id');
        }

        public function seller() 
        {
            return $this->hasOne(Seller::class, 'user_id' , 'id');
        }
        public function seller_rating() 
        {
            return $this->hasMany(Seller_Rating::class, 'user_id' , 'id');
        }
        
        public function shopping_session() 
        {
            return $this->hasOne(Shopping_Session::class, 'user_id' , 'id');
        }

        public function employee() 
        {
            return $this->hasOne(Employee::class, 'user_id' , 'id');
        }


        public function detail_order() 
        {
            return $this->hasMany(Detail_Order::class, 'user_id' , 'id');
        }

        public function message_sender() 
        {
            return $this->hasMany(Message::class, 'sender_id' , 'id');
        }

        public function message_reciver() 
        {
            return $this->hasMany(Message::class, 'reciver_id' , 'id');
        }

        public function shipping_address_list() 
        {
            return $this->hasMany(Shipping_Address_List::class, 'user_id' , 'id');
        }
        

        //Relation many to many

        public function product() 
        {
            return $this->belongsToMany(Product::class, 'product_rating', 'user_id', 'product_id')->withPivot('content','rating','created_at','updated_at');
        }
        
        public function seller_to_many() 
        {
            return $this->belongsToMany(Seller::class, 'sellers_rating', 'user_id', 'seller_id')->withPivot('rating','content','created_at','updated_at');
        }

}
