<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackageIDRequest;
use App\Http\Requests\PackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use Illuminate\Http\Request;
use App\Models\Package;


class RestApiPackageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $package = Package::all();

        if($package->isEmpty()) {
            return $responseContent = json_encode(['success' => false, 'message' => 'Brak rodzajów paczek w bazie danych']);
        }

        return $responseContent = json_encode(['success' => true, 'data' => $package]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PackageRequest $request)
    {
        try {
            
            $data = $request->validated();

            $package = Package::create($data);

            return $responseContent = json_encode(['success' => true, 'message' => 'Pomyślnie dodano nowy rodzaj paczki'], JSON_UNESCAPED_UNICODE, 201);
           
        } catch (\Exception $e) {

            return $responseContent = json_encode(['success' => false,'message' => 'Wystąpił problem podczas dodawania paczki.','error' => $e->getMessage()], JSON_UNESCAPED_UNICODE, 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePackageRequest $request)
    {
        
        $data = $request->validated();

        $package = Package::find($data['package_id']);

        if($package === null) {
            return $responseContent = json_encode(['success' => false, 'message' => 'Nie znaleziono paczki o podanym ID'], JSON_UNESCAPED_UNICODE, 404);
        }

        $package->length = $data['length'] ?? $package->length;
        $package->width = $data['width'] ?? $package->width;
        $package->height = $data['height'] ?? $package->height;
        $package->weight = $data['weight'] ?? $package->weight;
        $package->price = $data['price'] ?? $package->price;
        $package->volume = $data['volume'] ?? $package->volume;
        $package->company = $data['company'] ?? $package->company;
        $package->package_type = $data['package_type'] ?? $package->package_type;
        $package->size_category = $data['size_category'] ?? $package->size_category;
        $package->save();

        return $responseContent = json_encode(['success' => true, 'message' => 'Pomyślnie zaktualizowano dane paczki'], JSON_UNESCAPED_UNICODE, 200);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PackageIDRequest $request)
    {
        $data = $request->validated();


        $package = Package::find($data['package_id']);

        if($package === null) {
            return $responseContent = json_encode(['success' => false, 'message' => 'Nie znaleziono paczki o podanym ID'], JSON_UNESCAPED_UNICODE, 404);
        }

        $package->delete();

        return $responseContent = json_encode(['success' => true, 'message' => 'Pomyślnie usunięto paczkę'], JSON_UNESCAPED_UNICODE, 200);
    }
}
