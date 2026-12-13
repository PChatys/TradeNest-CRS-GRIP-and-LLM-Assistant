<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\Seller;
use PHPUnit\Framework\Attributes\Test;
use App\Models\User;
use App\Models\Company;
use App\Models\Image_Company;
use App\Models\Image_Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Log;

class UpdateProductTest extends TestCase
{
    use RefreshDatabase;
    protected $user, $seller, $company, $path_defult = 'product_img/' , $product, $image_paths , $files;
    
    public function setUp(): void
    {
        parent::setUp();
        Artisan::call('db:seed');

         //Create new User
        $this->user = User::factory()->create();

        //Create new Company
        $this->company = Company::create([
            'name' => 'Test Company',
            'street' => 'Test Street',
            'house_number' => '1',
            'local_number' => '1',
            'city' => 'Test City',
            'zip_code' => '12-345',
            'NIP' => '1234567890',
        ]);

        $this->seller = Seller::create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->company_id,
            'name' => 'Test Seller',
            'surname' => 'Test Surname',
            'phone_number' => '123456789',
        ]);

        $this->product = Product::create([
            'seller_id' => $this->seller->seller_id,
            'name' => 'Test Product',
            'price' => 100.0,
            'quantity' => 10,
            'condition' => 'new',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 10.0,
            'description' => 'Product description',
            'category_id' => 1,
        ]);

        // Use Storage fake
        Storage::fake('public');

        // Files that were passed to the test
        $this->files = [
            UploadedFile::fake()->image('test_image.jpg'),
            UploadedFile::fake()->image('test_image2.jpg')
        ];
        $this->image_paths = [];
        foreach ($this->files as $key => $file) {
            // Convert image to WebP
            $manager = ImageManager::gd();
            $image = $manager->read($file);
            $encoded_file = $image->toWebp(90);

            // Generate image name
            $image_name = 'test_image' . ($key + 1) . '.webp';
            $image_path = $this->path_defult . $image_name;

            // Save image to disk
            Storage::disk('public')->put($image_path, $encoded_file);

            $this->image_paths[] = [
                'image_proper_name' => 'test_image' . ($key + 1).'.webp',
                'path' => $image_path,
                'image_name' => $file->getClientOriginalName(),
            ];
        }

        // Check if the image was saved to disk
        foreach ($this->image_paths as $image) {
            $this->assertTrue(Storage::disk('public')->exists($this->path_defult . $image['image_proper_name']));
        }

        

        // Save images to database
        foreach($this->image_paths as $image_path){
             Image_Product::create([
                'product_id' => $this->product->product_id,
                'image_name' => $image_path['image_name'],
                'path' => $image_path['path'],
                'image_proper_name' => $image_path['image_proper_name'],
            ]);

        }
        

    }

    #[Test]
    public function seller_can_update_their_own_product()
    {
        // Loggin user
        Auth::login($this->user);
        // Data to update
        $updateData = [
            'seller_id' => $this->seller->seller_id,
            'name' => 'Zaktualizowany produkt',
            'price' => 99.99,
            'quantity' => 10,
            'condition' => 'Nowy',
            'description' => 'Opis produktu',
            'category_id' => 2,
            'weight' => 50.0,
            'length' => 18.0,
            'width' => 11.0,
            'height' => 15.0,
        ];
            // Execute request
            $response = $this->putJson('/api/products/update/' . 
            $this->product->product_id , $updateData);
            // Check if response has status 200
            $response->assertStatus(200)
                     ->assertJson([
                         'success' => true,
                         'message' => 'Produkt został zaktualizowany',
                     ]);
            // Check if the data in the database has been updated
            $this->assertDatabaseHas('products', [
                'product_id' => $this->product->product_id,
                'name' => 'Zaktualizowany produkt',
                'price' => 99.99,
                'quantity' => 10,
                'condition' => 'Nowy',
                'description' => 'Opis produktu',
                'category_id' => 2,
                'weight' => 50.0,
                'length' => 18.0,
                'width' => 11.0,
                'height' => 15.0,
            ]);    
    }
    #[Test]
    public function seller_cannot_update_product_if_not_owner()
    {
        $user_2 = User::factory()->create();

        //Create new Company
        $company_2 = Company::create([
            'name' => 'Test Company_2',
            'street' => 'Test Street_2',
            'house_number' => '2',
            'local_number' => '2',
            'city' => 'Test City_2',
            'zip_code' => '12-3225',
            'NIP' => '1200231223',
        ]);

        $seller_2 = Seller::create([
            'user_id' => $user_2->id,
            'company_id' => $company_2->company_id,
            'name' => 'Test Seller',
            'surname' => 'Test Surname',
            'phone_number' => '123456789',
        ]);

        // Loggin user
        Auth::login($user_2);

        $updateData = [
            'seller_id' => $seller_2->seller_id,
            'name '=> 'Nieautoryzowana zmiana nazwy',
        ];
        $response = $this->putJson('/api/products/update/' . $this->product->product_id , $updateData);

        $response->assertStatus(403)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Brak dostępu do zasobu!',
                 ]);

    }

    #[Test]
    public function update_fails_if_product_does_not_exist()
    {
        // Loggin user
        Auth::login($this->user);
        $updateData = [
            'seller_id' => $this->seller->seller_id,
            'name '=> 'Produkt nie istnieje',
        ];
        $response = $this->putJson('/api/products/update/' . 99999 , $updateData);



        $response->assertStatus(404)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Nie znaleziono produktu',
                 ]);


    }
}
