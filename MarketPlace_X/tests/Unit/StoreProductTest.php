<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Models\Company;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Illuminate\Support\Facades\Artisan;

class StoreProductTest extends TestCase
{
    use RefreshDatabase;
    protected $user, $seller, $company, $path_defult = 'product_img/';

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
    }


    public function test_store_product_successfully()
    {

        // Loggin user
        Auth::login($this->user);

        // Prepare data for request product
        $data = [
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
            'image_name' => ['image1.webp'],
            'image_file' => [
                UploadedFile::fake()->image('image1.jpg'),
            ]
        ];

        // Manually create a fake disk
        Storage::fake('public');

        // Execute request
        $response = $this->postJson('/api/products/add', $data);

        // Check if response has status 200
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Produkt utworzony pomyślnie',
        ]);

        // Check if product is saved in database
        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'price' => 100.0,
        ]);

        // Check if image is saved in storage
        Storage::disk('public')->put($this->path_defult .'image1.webp', UploadedFile::fake()->image('image1.jpg')->getContent());
        $this->assertTrue(Storage::disk('public')->exists($this->path_defult . 'image1.webp'));
    }

    public function test_store_product_with_image_validation_error()
    {
        // Loggin user
         Auth::login($this->user);

        // Prepare data for request product without image
        $data = [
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
            'image_name' => [],
            'image_file' => [],  // Empty image
        ];

        // Execute request
        $response = $this->postJson('/api/products/add', $data);

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'message' => 'Plik nie został przesłany',
        ]);
    }

    public function test_store_product_with_missing_and_invalid_data()
    {
        // Loggin user
        Auth::login($this->user);

        // Prepare data with missing fields and invalid values
        $data = [
            'seller_id' => $this->seller->seller_id,
            'name' => '',  // Missing name
            'price' => -10.0,  // Negative price
            'quantity' => -5,  // Negative quantity
            'condition' => 'new',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 10,
            'description' => 'Product description',
            'category_id' => 1,
            'image_name' => ['image1.webp'],
            'image_file' => [
                UploadedFile::fake()->image('image1.jpg'),
            ]
        ];

        // Execute request
        $response = $this->postJson('/api/products/add', $data);

        // Check if response has status 422 and message about validation error
        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Błąd walidacji danych!',
            'data' => [
                'name' => ['Nazwa produktu jest wymagana'],
                'price' => ['Cena produktu musi być większa lub równa 0'],
                'quantity' => ['Ilość produktu musi być większa lub równa 0']
            ]
        ]);
    }


    public function test_store_product_without_permission()
    {
        // Prepare data for request product without permission no login user
        $data = [
            'seller_id' => $this->seller->seller_id,
            'name' => 'Test Product',
            'price' => 100.0,
            'quantity' => 10,
            'condition' => 'new',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 10,
            'description' => 'Product description',
            'category_id' => 1,
            'image_name' => ['image1.webp'],
            'image_file' => [
                UploadedFile::fake()->image('image1.jpg'),
            ]
        ];

        // Execute request
        $response = $this->postJson('/api/products/add', $data);

        // Check if response has status 403 and messagen 'Empty access to resource'
        $response->assertStatus(403);
        $response->assertJson([
            'status' => 'error',
            'code' => 403,
            'message' => 'Odmowa dostępu',
            'details' => 'Nie masz uprawnień do dostępu do tego zasobu. Musisz być zalogowany.',
        ]);
    }
}
