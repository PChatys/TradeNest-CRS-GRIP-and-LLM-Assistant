<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderIDRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\UserIDRequest;
use App\Models\Basket;
use App\Models\Content_Basket;
use App\Models\Delivery;
use App\Models\List_Order_Items;
use Illuminate\Http\Request;
use App\Models\Order_Seller;
use App\Models\Package;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Shopping_Session;
use Illuminate\Mail\Mailables\Content;

class RestApiDeliveryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    // public function store(Request $request)
    // {
    //     $order_seller = Order_Seller::where('order_id', $request->order_id)->get();

    //      // Create delivery label
    //      foreach ($order_seller as $seller) {
    //         $deliver = Delivery::create([
    //             'order_id' => $order_id,
    //             'user_id' => $order->user_id,
    //             'seller_id' => $seller->seller_id,
    //             'company_delivery' => $seller->company_delivery,
    //         ]);
    //     }
    // }


   

    /**
     * Sprawdza, czy paczka mieści się w produktach
     */
    public function calculatePackageSize(UserIDRequest $request)
    {
        $shopping_session = Shopping_Session::where('user_id', $request->user_id)->first();
        $Basket = Basket::where('session_id', $shopping_session->session_id)->get();
        $content_basket = Content_Basket::whereIn('basket_id', $Basket->pluck('basket_id'))->get();
        if($content_basket->isEmpty())
        {
            return response()->json(['message' => 'Brak produktów w koszyku'], 404);
        }
        
        $package_test = []; // Zainicjalizuj tablicę dla wyników
        $package = []; // Zainicjalizuj tablicę dla paczek
        $search_product = [];

        // Pobieranie identyfikatorów produktów z zamówienia
        foreach ($content_basket as $product) {
            $search_product[] = $product->product_id;
        }

        
        // Grupowanie produktów po sprzedawcy
        $products = Product::whereIn('product_id', $search_product)->get()->groupBy('seller_id');

        // Iteracja po sprzedawcach
        foreach ($products as $sellerId => $productGroup) {
            $totalWeight = 0; // Całkowita waga
            $totalVolume = 0; // Całkowita objętość

            // Oblicz wagę i objętość dla produktów danego sprzedawcy
            foreach ($productGroup as $product) {
                $quantity_product = Content_Basket::where('product_id', $product->product_id)
                    ->where('basket_id', $Basket->pluck('basket_id'))->first()->quantity;
                
                $totalWeight += $product->weight * $quantity_product;
                $totalVolume += ($product->width * $product->height * $product->length) * $quantity_product;
               
            }
            

            // Szukaj paczek dla całkowitej wagi i objętości
            $search_package = Package::where('weight', '>=', $totalWeight)
                ->where('volume', '>=', $totalVolume)
                ->orderBy('weight', 'asc')->get();
            
            if ($search_package->isEmpty()) {
                // Jeśli nie znaleziono, dziel produkty na pojedyncze 
                foreach ($productGroup as $product) {
                    $quantity_product = Content_Basket::where('product_id', $product->product_id)
                    ->where('basket_id', $Basket->pluck('basket_id'))->first()->quantity;
                    
                    $singleWeight = $product->weight * $quantity_product;
                    $singleVolume = $product->width * $product->height * $product->length * $quantity_product;

                    $search_package = Package::where('weight', '>=', $singleWeight)
                        ->where('volume', '>=', $singleVolume)
                        ->orderBy('weight', 'asc')->get();

                        $quantity_product_return = 0;
                    if($search_package->isEmpty())
                    {
                        $search_package= $this->count_product_in_one_package($product->weight, $product->length, $product->height, $product->width, $quantity_product );
                        $quantity_product_return = $search_package['quantity'];
                        $search_package = $search_package['search_package'];    
                    }
                    
                    if ($search_package == null) {// $search_package->isEmpty(
                        // If the package was not found, divide the products into singles
                            $singleWeight = $product->weight;
                            $singleVolume = $product->width * $product->height * $product->length;
                            $search_package = Package::where('weight', '>=', $singleWeight)
                                ->where('volume', '>=', $singleVolume)
                                ->orderBy('weight', 'asc')->get();
                                if ($search_package->isEmpty()) {
                                    $package_test[] = [
                                        'product_id' => $product->product_id,
                                        'name' => $product->name,
                                        'quantity' => $quantity_product,
                                        'package_id' => $search_package->isEmpty() ? null : $search_package[0]->package_id,
                                        'seller_id' => $sellerId,
                                        'basket_id' => $Basket->pluck('basket_id'),
                                        'type_search' => 'none',
                                    ];  
                                }
                                else
                                {
                                    // Add to $package_test even if the package was not found
                                    $package_test[] = [
                                        'product_id' => $product->product_id,
                                        'name' => $product->name,
                                        'quantity' => $quantity_product,
                                        'package_id' => $search_package->isEmpty() ? null : $search_package[0]->package_id,
                                        'seller_id' => $sellerId,
                                        'basket_id' => $Basket->pluck('basket_id'),
                                        'type_search' => 'single',
                                    ];
                                }
                    }
                    else{
                        // Add to $package_test even if the package was not found
                        $package_test[] = [
                            'product_id' => $product->product_id,
                            'name' => $product->name,
                            'quantity' =>$quantity_product_return, 
                            'package_id' => $search_package->isEmpty() ? null : $search_package[0]->package_id,
                            'seller_id' => $sellerId,
                            'basket_id' => $Basket->pluck('basket_id'),
                            'type_search' => 'single_group',
                        ];
                    }
                }
            } 
            else {
                // Jeśli paczka została znaleziona dla całej grupy
                foreach ($productGroup as $product) {
                    $quantity_product = Content_Basket::where('product_id', $product->product_id)
                    ->where('basket_id', $Basket->pluck('basket_id'))->first()->quantity;

                    $package_test[] = [
                        'product_id' => "all",
                        'name' => $product->name,
                        'quantity' => 1,
                        'package_id' => $search_package[0]->package_id,
                        'seller_id' => $sellerId,
                        'basket_id' => $Basket->pluck('basket_id'),
                        'type_search' => 'group',
                    ];
                }
            }
        }
        $delivers= null;
        // Check if the package fits in the products
        $package = $this->check_mesurement($package_test);
        if($package)
        { $delivers = $this->search_delivers($package); }
        if($delivers)
        { return response()->json($delivers); }
        else{ return response()->json(['message' => 'Nie znaleziono paczek dla zamówienia'], 404); }
    }

    public function search_delivers($package)
    {
        $DELIVERS_BOX = [];
        
        foreach ($package as $pack) 
        {
            $Box = Package::where('package_id', $pack['package_id'])->first();
            
            // Check if the package exists
            if (!$Box) {
            // If the package does not exist, we continue to the next package
                $DELIVERS_BOX[] = [
                    'product_id' => $pack['product_id'],
                    'name' => $pack['name'],
                    'quantity' => $pack['quantity'],
                    'seller_id' => $pack['seller_id'],
                    'type_search' => $pack['type_search'],

                    'dhl' => 
                    [
                        'company' => 'dhl', 
                        'package_id' => null,
                        'price' =>  null,
                        'quantity' => $pack['quantity'],
                        'size_category' => null,
                    ],
                    'dpd' => 
                    [
                        'company' => 'dpd', 
                        'package_id' => null,
                        'price' => null,
                        'quantity' => $pack['quantity'],
                        'size_category' => null,
                    ],
                    'fedex' => 
                    [
                        'company' => 'fedex', 
                        'package_id' =>  null,
                        'price' => null,
                        'quantity' => $pack['quantity'],
                        'size_category' => null,
                    ]
                ];
                continue;
            }
        
            // Dhl
            $dhl = Package::where('company', 'dhl')
                ->where('weight', '>=', $Box->weight)
                ->where('width', '>=', $Box->width)
                ->where('height', '>=', $Box->height)
                ->where('length', '>=', $Box->length)
                ->first();
        
            // Dpd
            $DPD = Package::where('company', 'dpd')
                ->where('weight', '>=', $Box->weight)
                ->where('width', '>=', $Box->width)
                ->where('height', '>=', $Box->height)
                ->where('length', '>=', $Box->length)
                ->first();
        
            // Fedex
            $Fedex = Package::where('company', 'fedex')
                ->where('weight', '>=', $Box->weight)
                ->where('width', '>=', $Box->width)
                ->where('height', '>=', $Box->height)
                ->where('length', '>=', $Box->length)
                ->first();
        
            if($pack['product_id'] == 'all')
            {
                $Seller = Seller::where('seller_id', $pack['seller_id'])->with('company')->first();
                
            
                $DELIVERS_BOX[] = [
                    'product_id' => $pack['product_id'],
                    'name' => 'Zamówienie od sprzedawcy '.$Seller->company->name,
                    'quantity' => $pack['quantity'],
                    'seller_id' => $pack['seller_id'],
                    'type_search' => $pack['type_search'],
                    'dhl' => 
                    [
                        'company' => 'dhl', 
                        'package_id' => $dhl ? $dhl->package_id : null,
                        'price' => $dhl ? $dhl->price : null,
                        'quantity' => $pack['quantity'],
                        'size_category' => $dhl ? $dhl->size_category : null,
                    ],
                    'dpd' => 
                    [
                        'company' => 'dpd', 
                        'package_id' => $DPD ? $DPD->package_id : null,
                        'price' => $DPD ? $DPD->price : null,
                        'quantity' => $pack['quantity'],
                        'size_category' => $DPD ? $DPD->size_category : null,
                    ],
                    'fedex' => 
                    [
                        'company' => 'fedex', 
                        'package_id' => $Fedex ? $Fedex->package_id : null,
                        'price' => $Fedex ? $Fedex->price : null,
                        'quantity' => $pack['quantity'],
                        'size_category' => $Fedex ? $Fedex->size_category : null,
                    ]
                ];

            }
            else{
                // Add data to the array, securing against null
                $DELIVERS_BOX[] = [
                    'product_id' => $pack['product_id'],
                    'name' => $pack['name'],
                    'quantity' => $pack['quantity'],
                    'seller_id' => $pack['seller_id'],
                    'type_search' => $pack['type_search'],
                    'dhl' => 
                    [
                        'company' => 'dhl', 
                        'package_id' => $dhl ? $dhl->package_id : null,
                        'price' => $dhl ? $dhl->price : null,
                        'quantity' => $pack['quantity'],
                        'size_category' => $dhl ? $dhl->size_category : null,
                    ],
                    'dpd' => 
                    [
                        'company' => 'dpd', 
                        'package_id' => $DPD ? $DPD->package_id : null,
                        'price' => $DPD ? $DPD->price : null,
                        'quantity' => $pack['quantity'],
                        'size_category' => $DPD ? $DPD->size_category : null,
                    ],
                    'fedex' => 
                    [
                        'company' => 'fedex', 
                        'package_id' => $Fedex ? $Fedex->package_id : null,
                        'price' => $Fedex ? $Fedex->price : null,
                        'quantity' => $pack['quantity'],
                        'size_category' => $Fedex ? $Fedex->size_category : null,
                    ]
                ];
            }
        }
        return $DELIVERS_BOX;
    }


    public function check_mesurement($package_test)
{
    $packages = [];  // Table to store all packages to return

    foreach ($package_test as $package) 
    {
        if ($package['type_search'] === 'single') 
        {
            $package_check = Package::where('package_id', $package['package_id'])->first();

            if ($package_check) 
            {
                // Measurements of the package in the database
                $packageDimensions = [
                    $package_check->height,
                    $package_check->width,
                    $package_check->length,
                ];

                $product = Product::where('product_id', $package['product_id'])->first();
                // Dimensions to check
                $dimensionsToCheck = [
                    $product->height,
                    $product->width,
                    $product->length,
                ];

                // Generate dimension permutations
                $isFit = false;
                foreach ($this->permutations($dimensionsToCheck) as $permutation) {
                    if ($packageDimensions[0] >= $permutation[0] &&
                        $packageDimensions[1] >= $permutation[1] &&
                        $packageDimensions[2] >= $permutation[2]) {
                        $isFit = true;
                        break;
                    }
                }

                if ($isFit) {
                // Add package to the table if it fits
                    $packages[] = [
                        'product_id' => $product->product_id,
                        'name' => $product->name,
                        'quantity' => $package['quantity'], // Assuming that quantity is in $package
                        'package_id' => $package['package_id'],
                        'seller_id' => $package['seller_id'],
                        'type_search' => 'single',
                    ];
                } else {
                    // Search for a package based on weight and dimensions
                    $quantity = Content_Basket::where('product_id', $product->product_id)->where('basket_id', $package['basket_id'])->first()->quantity;
                    $totalWeight = $product->weight * $quantity;
                    $search_package = Package::where('weight', '>=', $totalWeight)
                        ->where('width', '>=', $product->width)
                        ->where('height', '>=', $product->height)
                        ->where('length', '>=', $product->length)
                        ->orderBy('weight', 'asc')
                        ->first(); // Get only the first package

                    // Add package if found
                    $packages[] = [
                        'product_id' => $product->product_id,
                        'name' => $product->name,
                        'quantity' => $quantity,
                        'package_id' => $search_package[0]->package_id,
                        'seller_id' => $package['seller_id'],
                        'type_search' => 'single',
                    ];
                }
            }
            else{ $packages[] = $package; }
        } 
        else {
            // Add a package if it is not of type 'single'
            $packages[] = $package;
        }
    }
   return $packages;
}


    function permutations($array) {
        $results = [];
        // Recursive function to generate permutations
        $helper = function ($items, $current) use (&$results, &$helper) {
            if (empty($items)) {
                $results[] = $current;
            } else {
                for ($i = 0; $i < count($items); $i++) {
                    $newItems = $items;
                    $newCurrent = $current;
                    $newCurrent[] = $newItems[$i];
                    array_splice($newItems, $i, 1);
                    $helper($newItems, $newCurrent);
                }
            }
        };
        $helper($array, []);
        return $results;
    }


    public function count_product($weight_package, $volume_package, $weight, $volume)
    {
        $count_weight = 0;
        $count_volume = 0;
        $count = 0;
        while($weight_package > $count_weight && $volume_package > $count_volume)
        {
            $count_volume += $volume;
            $count_weight += $weight;
            $count +=1 ; 
        }

        return $count;
    }

    public function count_product_in_one_package($weight, $length , $height , $width , $quantity)
    {
        $search_package = [];
        // Check how many products of the same type will fit into the package
        $quantity_packages = 0;
        for($i = 1 ; $i < $quantity ; $i++)
        {
            $totalWeight = $weight * $i;
            $totalVolume = ($width * $height * $length) * $i;

            $search_package = Package::where('weight', '>=', $totalWeight)
                        ->where('volume', '>=', $totalVolume)
                        ->orderBy('weight', 'asc')->get();
            if($search_package->isEmpty())
            {

               $quantity_packages= $i-1;
                break;
            }
            else{ $archive_package = $search_package; }
        }
        
        if($quantity_packages == 0)
        {
           
             $search_package= [
                'search_package' => null,
                'quantity' => 0,
            ];
              
            return $search_package;
        }
        else
        {
            $quantity_per_package = floor($quantity / $quantity_packages);    // All products in one package
            $remaining_products = $quantity % $quantity_packages;   //products that do not fit in the full package

            if($remaining_products > 0){ $quantity_per_package += 1; }
            $search_package= [
                'search_package' => $archive_package,
                'quantity' => $quantity_per_package,
            ];
            return $search_package;
        }

    }

    /**
     * Generowanie permutacji dla wymiarów
     */

    /**
     * Display the specified resource.
     */
    public function show(Delivery $delivery)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Delivery $delivery)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Delivery $delivery)
    {
        //
    }
}
