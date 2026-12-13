<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterProductBySellerIDRequest;
use App\Http\Requests\FilterProductRequest;
use App\Http\Requests\OrderIDRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\SellerIDRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Models\Image_Product;
use Illuminate\Http\Request;
use App\Models\Product_Rating;
use Illuminate\Support\Facades\DB;
USE Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Crypt;
use App\Http\Requests\UpdateProductPhotoRequest;
use App\Models\Detail_Order;
use App\Models\Group_Category;
use App\Models\Main_Category;
use PHPUnit\Framework\Attributes\Group;
use Illuminate\Support\Facades\Auth;
use App\Models\Seller;
use App\Models\Employee;

class RestApiProductController extends Controller
{
    protected $path_defult = 'product_img/'; // Default path for the image
    protected $perPage = 21; // Number of products per page
    /**
     * Display a listing of the resource.
     */
    
    public function index()
    {
        // Fetch all products with their related category, image products, and average product rating
        $products = Product::with([
            'category' => function ($query) {
                $query->select('category_id', 'name');  // Select only the necessary columns
            }, 
            'image_product' => function ($query) {
                $query->select('image_product_id', 'product_id', 'image_name', 'path', 'image_proper_name');  // Select only the necessary columns
            },
            'product_rating' => function ($query) {
                $query->select('product_id', DB::raw('AVG(rating) as average_rating'), DB::RAW('COUNT(rating) as count_rating'))  // Calculate the average rating
                    ->groupBy('product_id');  // Group by product ID
            }
        ])->paginate($this->perPage);

        // Check if products are empty
        if ($products->isEmpty()) 
        {
            return response()->json(['success' => false, 'message' => 'Brak produktów w bazie danych!'], 200);
        } 
        else {  
             return response()->json($products); }
    }
       



    public function products_filter(FilterProductRequest $request)
    {
        $data = $request->validated();          
        $products = Product::query();  

        // Add filters by category if provided
        if (isset($data['category_id']) && $data['category_id'] != null) {
            $products = $products->where('category_id', $data['category_id']);
        }

        if(isset($data['group_category_id']) && $data['group_category_id'] != null){
            $group_catgeory = Group_Category::where('group_category_id', $data['group_category_id'])
            ->with('category')->get();
            $category_id = [];

            foreach($group_catgeory as $cat){
                foreach($cat->category as $c){ $category_id[] = $c->category_id; } }

            foreach ($category_id as $cat_id){
                 $products = $products->orWhere('category_id', $cat_id); }
        }

        if(isset($data['main_category_id']) && $data['main_category_id'] != null){
           $categories =  Main_Category::where('main_category_id', $data['main_category_id'])
           ->with('group_category', 'group_category.category')->get();

           //Download all categories_id
            foreach($categories as $cat)
            {
                foreach($cat->group_category as $group)
                {
                    foreach($group->category as $c) { $category_id[] = $c->category_id; }
                }
            }

            foreach ($category_id as $cat_id)
            { $products = $products->whereIn('category_id', $category_id); }
        }

        // Process filter type if provided 
        if (isset($data['filter_type']) && $data['filter_type'] != null) {
            switch ($data['filter_type']) {
                case 'price_asc':
                    $products = $products->orderBy('price', 'asc')->orderBy('name', 'asc');
                    break;
                case 'price_desc':
                    $products = $products->orderBy('price', 'desc')->orderBy('name', 'asc');
                    break;
                case 'rating_asc':
                    $products = $products
                    ->leftJoin('products_rating', 'products.product_id', '=', 'products_rating.product_id')
                    ->select('products.*', DB::raw('COALESCE(AVG(products_rating.rating), 0) as avg_rating'))
                                        ->groupBy('products.product_id')
                                        ->orderBy('avg_rating', 'asc')->orderBy('name', 'asc');
                    break;
                case 'rating_desc':
                    $products = $products
                    ->leftJoin('products_rating', 'products.product_id', '=', 'products_rating.product_id')
                    ->select('products.*', DB::raw('COALESCE(AVG(products_rating.rating), 0) as avg_rating'))
                                        ->groupBy('products.product_id')
                                        ->orderBy('avg_rating', 'desc')->orderBy('name', 'asc');
                    break;
                case 'name_asc':
                    $products = $products->orderBy('name', 'asc');
                    break;
                case 'name_desc':
                    $products = $products->orderBy('name', 'desc');
                    break;
                default:
                    break;
            }
        }

        if (isset($data['seller_id']) && $data['seller_id'] != null) { $products = $products->where('seller_id', $data['seller_id']); }

        //Search phrase 
        if (isset($data['search_phrase']) && !empty($data['search_phrase'])) {
            $searchPhrase = strtolower($data['search_phrase']); 
        
            // Download all categories with their relationships
            $categories = Main_Category::with(['group_category.category'])->get();
        
            // Filtering category IDs that match the phrase
            $category_ids = $categories->flatMap(function ($cat) use ($searchPhrase) {
                $matchedCategories = collect();
        
                // Main category name matching
                if (str_contains(strtolower($cat->name), $searchPhrase)) {
                    $matchedCategories = $matchedCategories->merge(
                        $cat->group_category->flatMap(fn($group) => $group->category)
                    );
                }
                // Matching group category names
                foreach ($cat->group_category as $group) {
                    if (str_contains(strtolower($group->name), $searchPhrase)) {
                        $matchedCategories = $matchedCategories->merge($group->category);
                    }
        
                    // Matching category names
                    foreach ($group->category as $category) {
                        if (str_contains(strtolower($category->name), $searchPhrase)) {
                            $matchedCategories->push($category);
                        }
                    }
                }
                return $matchedCategories->pluck('category_id');
            })->unique();
            // Filtering products based on the phrase and categories
            $products = $products->where(function ($query) use ($searchPhrase, $category_ids) {
                $query->whereIn('category_id', $category_ids)
                      ->orWhereRaw('LOWER(name) LIKE ?', ['%' . $searchPhrase . '%'])
                      ->orWhereRaw('LOWER(description) LIKE ?', ['%' . $searchPhrase . '%']);
            });
        }
        $products = $products->with([
            'category' => function ($query) {
                $query->select('category_id', 'name');  // Select only the necessary columns
            }, 
            'image_product' => function ($query) {
                $query->select('image_product_id', 'product_id', 'image_name', 'path',
                 'image_proper_name'); 
            },
            'product_rating' => function ($query) {
                    $query->select('product_id', DB::raw('AVG(rating) as average_rating'), 
                    DB::RAW('COUNT(rating) as count_rating'))  // Calculate the average rating
                    ->groupBy('product_id');  // Group by product ID
                }
        ])->paginate($this->perPage);
        // Return a response if no products are found
        if ($products->total() === 0) {
            return response()->json([
                'success' => false, 'message' => 'Brak produktów w bazie danych!'], 
                200, [], JSON_UNESCAPED_UNICODE);
        } else { return response()->json($products); }
    }
    
    public function filter_product_seller_id(FilterProductRequest $request)
    {
        $data = $request->validated();

        
    // Validate the seller ID
    $validator = validator($data, [
        'seller_id' => 'required|integer|exists:sellers,seller_id'
    ], [
        'seller_id.required' => 'Seller_id jest wymagany!', 
        'seller_id.integer' => 'Seller_id musi być liczbą całkowitą!',
        'seller_id.exists' => 'Seller_id nie istnieje w bazie!'
    ]);

    
    if ($validator->fails()) {
        
        return response()->json(['success' => false,'message' => $validator->errors()->first()], 422);
    }

    $product = $this->products_filter($request);

    return response()->json(['success' => true,'product' => $product]);

        
    }



    public function product_is_exist_cookie(Request $request)
    {
        //Download cookies 'viewed_products'
        $cookies = $request->cookie('viewed_products');
        //Search product_id in cookies if exist
        $product_id_use = [];
        $product_id = [];
        //Search product_id in cookies if exist
        $product_exist = [];
        //Conver to table
        if($cookies != null)
        {
            $product = explode(',', $cookies);
            $product_id_use = preg_replace('/[^a-zA-Z 0-9]+/', '', $product);
        
            foreach ($product_id_use as $product_fetch_id)
            {
                if($product_fetch_id != null && substr($product_fetch_id , 0 ,2) =='id')
                {
                    $product_id[] = substr($product_fetch_id , 2);
                }

            }

            $image_product = null;

            // Check if the product exists in the database
            if (!empty($product_id)) 
            {
                
                $product_exist = Product::whereIn('product_id', $product_id)->orderby('product_id', 'desc')->get();
                $image_product = Image_Product::whereIn('product_id', $product_id)->orderby('product_id', 'desc')->get();
            }
           
            $cookie_product = "";

            if($product_exist->isNotEmpty())
            {
              
                $products_array = []; 

                // Create an array of products 
                foreach ($product_exist as $product) 
                {
                    $products_array[] = [
                        'id' => $product->product_id,
                        'name' => $product->name,
                        'price' => $product->price,
                        'image' => $image_product->where('product_id', $product->product_id)->first()->path
                    ];
                }
                
                // Convert the array to a JSON string
                $cookie_product = json_encode($products_array);
                return response()->json(['success' => true, 'product' => $cookie_product]);
            }

            return response()->json(['success' => false, 'message' => 'Brak oglądanych produktów'], 200);

        }
        else{ return response()->json(['success' => false, 'message' => 'Brak oglądanych produktów'], 200); }

    }





    /**
     * Store a newly created resource in storage.
     */
   public function store(ProductRequest $request)
{
    // $user_session_id = Auth::id();
    // $seller = Seller::where('user_id', $user_session_id)->first();

    // // if (!$seller || $seller->seller_id != $request->seller_id) {
    // //     return response()->json([
    // //         'success' => false,
    // //         'message' => 'Brak dostępu do zasobu!'
    // //     ], 403);
    // // }

    $table_image_name = [];
    $table_path = [];

    DB::beginTransaction();
    try {
        $data = $request->validated();
        $imagesNames = (array) $request->input('image_name', []);

        // Upewnij się, że pliki to zawsze tablica
        $files = $request->file('image_file');
        if (!$files) {
            return response()->json(['success' => false, 'message' => 'Plik nie został przesłany'], 400);
        }
        if (!is_array($files)) {
            $files = [$files];
        }

        // Zabezpieczenie ukośnika na końcu ścieżki
        $targetDir = rtrim($this->path_defult, '/') . '/';
        if (!Storage::disk('public')->exists($targetDir)) {
            Storage::disk('public')->makeDirectory($targetDir);
        }

        $manager = ImageManager::gd();

        foreach ($files as $file) {
            if ($file->getSize() > 15728640) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Plik jest za duży'], 400);
            }

            $generateProperName = $this->generateProperName() . '.webp';
            $fullFilePath = $targetDir . $generateProperName;
            $path = asset('storage/' . $fullFilePath);

            $table_image_name[] = $generateProperName;
            $table_path[] = $path;

            // Konwersja i zapis binarny WebP
            $image = $manager->read($file->getRealPath());
            $encoded_file = $image->toWebp(90);

            Storage::disk('public')->put($fullFilePath, (string) $encoded_file);
        }

        $product = Product::create([
            'seller_id'   => $data['seller_id'],
            'name'        => $data['name'],
            'price'       => $data['price'],
            'quantity'    => $data['quantity'],
            'condition'   => $data['condition'],
            'length'      => $data['length'],
            'width'       => $data['width'],
            'height'      => $data['height'],
            'weight'      => $data['weight'],
            'description' => $data['description'],
            'category_id' => $data['category_id'],
        ]);

        $length = count($table_image_name);
        for ($i = 0; $i < $length; $i++) {
            Image_Product::create([
                'product_id'        => $product->product_id,
                'image_name'        => $imagesNames[$i] ?? $table_image_name[$i],
                'path'              => $table_path[$i],
                'image_proper_name' => $table_image_name[$i],
            ]);
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Produkt utworzony pomyślnie'
        ], 200);

    } catch (\Throwable $e) {
        DB::rollBack();

        return response()->json([
            'success' => false,
            'message' => 'Błąd podczas tworzenia produktu: ' . $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine()
        ], 500);
    }
}

    /**
     * Generate a unique proper name for the image.
     */
    private function generateProperName()
    {
        // Generate a random 7-digit number
        $randomNumber = random_int(1000000, 9999999);
        
        // Get the current date and time in 'YmdHis' format (YearMonthDayHourMinuteSecond)
        $currentDateTime = now()->format('YmdHis');
        
        // Combine the random number and the current date-time to form the proper name
        return $randomNumber . '_' . $currentDateTime;
    }

    /**
     * Display the specified product resource.
     */
    public function show($id)
    {
        // Find the product by ID with its related category and image products
        $product = Product::with([
            'category' => function ($query) {
                $query->select('category_id', 'name');  // Select only the necessary columns
            },
            'image_product' => function ($query) {
                $query->select('image_product_id', 'product_id', 'image_name', 'path', 'image_proper_name')->orderBy('image_product_id', 'asc');  // Select only the necessary columns
            },
            'seller' => function ($query) {
                $query->select('seller_id', 'company_id', 'name', 'surname', 'phone_number')  // Select necessary columns
                    ->with('company:company_id,name');  // Include company information
            }
            ])->find($id);
        if ($product) {
            return response()->json($product);
        } else {
            return  $responseContent = json_encode(['success' => false,'message' => 'Nie znaleziono produktu'], JSON_UNESCAPED_UNICODE,404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id, UpdateProductRequest $request)
    {     
        $user_session_id = Auth::id();
        $seller_session_id = Seller::where('user_id', $user_session_id)->first()->seller_id;
        $data = $request->validated();
        DB::beginTransaction();  
        try {
            $product = Product::with('image_product')->find($id);
            if ($product) {
                $data = $request->validated();
                 //Update the product with the validated data
                if($seller_session_id != $product->seller_id){
                     return response()->json(['success' => false, 'message' => 'Brak dostępu do zasobu!'], 403);  
                 }
                
                $product->seller_id = $data['seller_id'] ?? $product->seller_id;
                $product->name = $data['name'] ?? $product->name;
                $product->price = $data['price'] ?? $product->price;
                $product->quantity = $data['quantity'] ?? $product->quantity;
                $product->condition = $data['condition'] ?? $product->condition;
                $product->description = $data['description'] ?? $product->description;
                $product->category_id = $data['category_id'] ?? $product->category_id;
                $product->length = $data['length'] ?? $product->length;
                $product->width = $data['width'] ?? $product->width;
                $product->height = $data['height'] ?? $product->height;
                $product->weight = $data['weight'] ?? $product->weight;
                $product->save();
                DB::commit();
                return  $responseContent = json_encode(['success' => true,'message' => 'Produkt został zaktualizowany'], 
                JSON_UNESCAPED_UNICODE,200);   
            } 
            else {
                DB::rollBack();
                return  response()->json(['success' => false,'message' => 'Nie znaleziono produktu'],404);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            return  $responseContent = json_encode(['success' => false,'message' => 'Błąd podczas aktualizacji produktu'], 
            JSON_UNESCAPED_UNICODE,500);
        }
    }

    public function update_photo($id , UpdateProductPhotoRequest $request)
    {
        $data = $request->validated();
        $user_session_id = Auth::id();
        $seller_session_id = Seller::where('user_id', $user_session_id)->first()->seller_id;
        if ($seller_session_id != $data['seller_id']) {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak dostępu do zasobu!'], 
            JSON_UNESCAPED_UNICODE, 403);
        }
        // New file
        $fileNames = []; // name upload file 
        $imagesNamesNew = isset($data['image_name_new']) ? $data['image_name_new'] : []; // sequence of images names
        $files = $request->file('image_file'); // file upload
        // File names and paths on the server
        $table_path = isset($data['image_path']) && is_array($data['image_path']) ? $data['image_path'] : []; 
        $table_path = array_map(function ($value) { return $value === "undefined" ? null : $value; }, $table_path);
        
        // Check if the image file was uploaded
        if ($files) {
            foreach ($files as $file) { $fileNames[] = $file->getClientOriginalName(); }
        }

        // Check if the image name was provided 
        if (isset($data['image_name'])) {
            $imagesNames = $data['image_name']; 
        
            if (is_string($imagesNames)) {
                $imagesNames = trim($imagesNames); 
                $imageNames = explode(',', $imagesNames); 
            } else { $imageNames = $imagesNames;  }
        } 
        else { $imageNames = []; }
        // Check if the default path exists, if not, create it
        if (!Storage::disk('public')->exists($this->path_defult)) {
             Storage::disk('public')->makeDirectory($this->path_defult);
        }
        //delete old images
        if (count($imagesNamesNew) < count($imageNames)) { //|| count($imagesNamesNew)== 0
            echo "Usuwam stare zdjecia";
            $this->deleteOldImages($id, $imageNames, $imagesNamesNew);
        } 
        
        if (!is_null($files) && is_array($files)) {
            foreach ($imagesNamesNew as $image) {
             // Check if the image exists in the $fileNames array

                if (in_array($image, $fileNames)) {
                     // iF exist add new image
                    $search_file = array_search($image, $fileNames);
                    $file = $files[$search_file]; 
                    $this->addNewImage($fileNames, $file, $id,);
                }
            }
        }
        // Update Sequuence images 
        $this->change_sequence_images($imagesNamesNew , $table_path , $fileNames, $id);
    }



    function change_sequence_images($imagesNamesNew , $table_path , $fileNames, $id)
    {
        $product_images = Image_Product::where('product_id', $id)->orderBy('image_product_id', 'asc')->get();
        $sequention_name = [];
        $sequention_path = [];
        $sequention_proper_name = [];

        for($i = 0 ; $i < count($imagesNamesNew);$i++){
            if(count($product_images)-1 >=$i){
                //echo $i;
                // trzeba dodac warunek aby nie przegladął kiedy nie ma obrazów w bazie i kończył działanie
                if($product_images->isNotEmpty() && count($imagesNamesNew)!=0){
                    // Diffrent image
                    if($product_images[$i]->image_proper_name != $imagesNamesNew[$i] ){
                        
                        $search_new_image = $product_images->where('image_proper_name', $imagesNamesNew[$i])->first();
                        if($search_new_image == null )
                        {
                            $search_new_image = $product_images->where('image_name', $imagesNamesNew[$i])->first();
                        }
                        if($search_new_image != null)
                        {
                            $sequention_name[$i] = $search_new_image->image_name;
                            $sequention_path[$i] = $search_new_image->path;
                            $sequention_proper_name[$i] = $search_new_image->image_proper_name;
                        }
                    }
                    else{
                        $sequention_name[$i] = $product_images[$i]->image_name;
                        $sequention_path[$i] = $product_images[$i]->path;
                        $sequention_proper_name[$i] = $product_images[$i]->image_proper_name;
                    }
                }
            }
        }
        for($i = 0 ; $i < count($imagesNamesNew);$i++){
            if($product_images->isNotEmpty() && count($imagesNamesNew)!=0){
                if($product_images[$i]->image_proper_name != $imagesNamesNew[$i]){
                    echo "Zmieniam stare zdjecie na nowe?";
                    $product_images[$i]->update([
                        'image_proper_name' => $sequention_proper_name[$i],
                        'path' => $sequention_path[$i],
                        'image_name' => $sequention_name[$i]
                    ]);
                }
            }
        }
    }

    function addNewImage($fileNames, $file, $id)
    {
        if(count($fileNames)!=0){
            $size = $file->getSize();

            if($size > 1500000){
                return json_encode(['success' => false, 'message' => 'Plik jest za duży'], 
                JSON_UNESCAPED_UNICODE, 500);
            }
            
            // Create a new product using the validated data
            $generateProperName = $this->generateProperName() . '.webp';
            $path = asset('storage/' . $this->path_defult . $generateProperName);
            $table_image_name[] = $generateProperName;
            $table_path[] = $path;
        
            // Coverting the image to WebP format
            $manager = ImageManager::gd();
            $image = $manager->read($file);
            $encoded_file = $image->toWebp(90);

            // Save the image file to the server
            Storage::disk('public')->put($this->path_defult . $generateProperName, $encoded_file);

            Image_Product::create([
                'product_id' => $id,
                'image_name' => $file->getClientOriginalName(),
                'path' => $path,
                'image_proper_name' => $generateProperName, 
            ]);
        }
        $table_image_name = [];
        $table_path = [];
    }


    function deleteOldImages($productId, $imageNames, $imagesNamesNew)
    {
        // Find the images to delete
        $imagesToDelete = array_diff($imageNames, $imagesNamesNew);
        $product_images = Image_Product::where('product_id', $productId)
        ->orderBy('image_product_id', 'asc')->get();
        
        // Delete the old images
        if($imagesToDelete!=null){
            foreach ($imagesToDelete as $imageToDelete) {
                $image = $product_images->where('image_proper_name', $imageToDelete)->first();
                if ($image) {
                    // Delete the image from the database
                    $image->delete();
                    $product_images = $product_images->reject(function ($prodImage) use ($image) {
                        return $prodImage->image_product_id === $image->image_product_id;
                    });
                    
                    // Delete the image from the server
                    $path = $this->path_defult . $image->image_proper_name;
            
                    // Delete the file from the Laravel file system
                    if (Storage::disk('public')->delete($path)) {
                        // Delete the file from the local system
                        $fullPath = public_path('storage/product_img/' . $image->image_proper_name);
                        if (file_exists($fullPath)) {
                            unlink($fullPath); // Delete the file from the server
                        }
                    }
                }
            }
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user_session_id = Auth::id();
        DB::beginTransaction(); 
        try {
            $product = Product::where('product_id', $id)->first();
            if (!$product){
                DB::rollBack();
                return  response()->json(['success' => false,'message' => 'Produkt nie istnieje'],404); 
            }
            else {
                if($product->seller_id == Seller::where('user_id', $user_session_id)->first()->seller_id || 
                Employee::where('user_id', $user_session_id)->exists()){
                    
                    $image_produkt = Image_Product::where('product_id', $product->product_id)->get();
                    $product_rating = Product_Rating::where('product_id', $product->product_id)->get();

                    if ($image_produkt->isNotEmpty()) {
                        $image_produkt->each(function($image) {

                            $path = $this->path_defult . $image->image_proper_name;

                            if (Storage::disk('public')->delete($path)) {
                                // Delete the file from the local system
                                $fullPath = public_path('storage/product_img/' . $image->image_proper_name);
                                if (file_exists($fullPath)) {
                                    unlink($fullPath); // Delete the file from the server
                                }
                            }
                            $image->delete();
                        });
                    }
                    if ($product_rating->isNotEmpty()) {
                        $product_rating->each(function($rating) {
                            $rating->delete();
                        });
                    }
                    
                    $product->delete();
                    DB::commit();
                    return  $responseContent = json_encode(['success' => true,
                    'message' => 'Produkt został pomyślnie usunięty'], 
                    JSON_UNESCAPED_UNICODE,200);
                }
                else{
                    DB::rollBack();
                    return  response()->json(['success' => false,'message' => 'Brak dostepu do zasobu!'],403);
                }
            } 
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();
            return  response()->json(['success' => false,'message' => 'Błąd podczas usuwania produktu'],500);
        }
    }


   



    public function showByCategory($id)
    {
        // Find all products by category ID with their related category and image products
        $products = Product::where('category_id', $id)->with([
            'category' => function ($query) {
                $query->select('category_id', 'name');  // Select only the necessary columns
            }, 
            'image_product' => function ($query) {
                $query->select('image_product_id', 'product_id', 'image_name', 'path', 'image_proper_name');  // Select only the necessary columns
            }
            ])->paginate($this->perPage);
        if($products->isEmpty())
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak produktów w danej kategorii!'], JSON_UNESCAPED_UNICODE, 200);
        }
        else{   return response()->json($products);   }
        
    }
    public function showBySeller($id)
    {
        // Find all products by seller ID with their related category and image products
        $products = Product::where('seller_id', $id)->with([
            'category' => function ($query) {
                $query->select('category_id', 'name');  // Select only the necessary columns
            },
            'image_product' => function ($query) {
                $query->select('image_product_id', 'product_id', 'image_name', 'path', 'image_proper_name');  // Select only the necessary columns
            }
            ])->paginate($this->perPage);
        if($products->isEmpty())
        {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak produktów tego sprzedawcy!'], JSON_UNESCAPED_UNICODE, 200);
        }
        else{   return response()->json($products);   }
        
    }


    public function count_all_product_by_seller_id(SellerIDRequest $request)
    {
        
        $data = $request->validated();
        $seller_id = $data['seller_id'];
        $count = Product::where('seller_id', $seller_id)->count();
        return response()->json(['success' => true, 'count' => $count]);

    }


    public function change_size_quantity_down(OrderIDRequest $request)
    {
        

         //Begin transaction
        DB::beginTransaction();

        try {
            // 
            $order = Detail_Order::where('order_id', $request['order_id'])->with('list_order_items')->first();
            
            if (!$order) {
                return response()->json(['success' => false, 'message' => 'Nie znaleziono zamówienia'], 404);
            }

            $products_change_size = $order->list_order_items;
            
            foreach ($products_change_size as $product_list) {
                 // Lock the row in the database (for update) - prevents concurrent access
                $product = Product::where('product_id', $product_list->product_id)
                    ->lockForUpdate() // Lock the record for the transaction
                    ->first();

                // Check if the product exists
                if (!$product) {
                    // If the product does not exist, return an error
                    return response()->json(['success' => false, 'message' => 'Produkt o ID ' . $product_list->product_id . ' nie istnieje'], 404);
                }
                
                // Decrease the quantity
                if ($product->quantity >= $product_list->quantity) {
                    $product->quantity -= $product_list->quantity;
                    $product->save();
                    
                } else {
                    
                    // If there is not enough quantity
                    return response()->json(['success' => false, 'message' => 'Brak wystarczającej ilości produktów w magazynie'], 400);
                }
                
            }

            
            DB::commit();
            
            return response()->json(['success' => true, 'message' => 'Zmniejszono ilość produktów w magazynie'], 200);
        } catch (\Exception $e) {
            // If an error occurred, roll back the transaction
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    
    

    public function change_size_quantity_up(OrderIDRequest $request)
    {
        $data = $request->validated();

        $order = Detail_Order::where('order_id', $data['order_id'])->with('list_order_items.product', 'user.client')->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Nie znaleziono zamówienia'], 404);
        }

        return response()->json(['success' => true, 'order' => $order]);
    }





    

    
}