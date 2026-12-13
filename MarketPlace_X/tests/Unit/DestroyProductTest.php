<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\Seller;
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



class DestroyProductTest extends TestCase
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
            $this->assertTrue(Storage::disk('public')
            ->exists($this->path_defult . $image['image_proper_name']));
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

    public function test_destroy_product_successfully()
    {
        // Loggin user
        Auth::login($this->user);

        // Deleting product
        $response = $this->deleteJson('/api/products/delete/' . $this->product->product_id);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Produkt został pomyślnie usunięty'
        ]);

        // Check if the product has been deleted from the database
        $this->assertDatabaseMissing('products', ['product_id' => $this->product->product_id]);
        $this->assertDatabaseMissing('image_products', ['product_id' => $this->product->product_id]);

        // Check if the images have been deleted from the disk
        foreach ($this->image_paths as $image){
            $this->assertFalse(Storage::disk('public')->exists($this->path_defult . $image['image_proper_name']));
        }

    }

    public function test_destroy_product_without_access()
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
        // Deleting product
        $response = $this->deleteJson('/api/products/delete/' . 
        $this->product->product_id);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'message' => 'Brak dostepu do zasobu!'
        ]);
    }

    public function test_destroy_product_not_found()
    {
        // Loggin user
        Auth::login($this->user);

        // Deleting product
        $response = $this->deleteJson('/api/products/delete/999999');
        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'message' => 'Produkt nie istnieje'
        ]);
    }

    public function test_destroy_product_with_error()
    {
        // Loggin user
        Auth::login($this->user);
        // Simulating an error in the transaction
        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('rollBack')->once();
        Log::shouldReceive('error')->once();

        // Attempt to delete product
        $response = $this->deleteJson('/api/products/delete/' . 
        $this->product->product_id);

        $response->assertStatus(500);
        $response->assertJson([
            'success' => false,
            'message' => 'Błąd podczas usuwania produktu'
        ]);
    }



}
