<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class PackagesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $packages = [
            // [
            //     'company' => 'dhl',
            //     'size_category' => 'XS',
            //     'length' => 35, 
            //     'width' => 26,
            //     'height' => 8,
            //     'weight' => 1,
            //     'price' => 11.50,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dhl',
            //     'size_category' => 'S',
            //     'length' => 64, 
            //     'width' => 38,
            //     'height' => 8,
            //     'weight' => 25,
            //     'price' => 14.50,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dhl',
            //     'size_category' => 'M',
            //     'length' => 64, 
            //     'width' => 38,
            //     'height' => 15,
            //     'weight' => 25,
            //     'price' => 17.50,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dhl',
            //     'size_category' => 'L',
            //     'length' => 64, 
            //     'width' => 38,
            //     'height' => 41,
            //     'weight' => 25,
            //     'price' => 19.00,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            [
                'company' => 'dhl',
                'size_category' => 'XS',
                'length' => 35, 
                'width' => 26,
                'height' => 8,
                'weight' => 1,
                'price' => 18.60,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dhl',
                'size_category' => 'S',
                'length' => 64, 
                'width' => 38,
                'height' => 8,
                'weight' => 25,
                'price' => 20.80,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dhl',
                'size_category' => 'M',
                'length' => 64, 
                'width' => 38,
                'height' => 15,
                'weight' => 25,
                'price' => 23.90,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dhl',
                'size_category' => 'L',
                'length' => 64, 
                'width' => 38,
                'height' => 41,
                'weight' => 25,
                'price' => 37.50,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dhl',
                'size_category' => 'XL',
                'length' => 80, 
                'width' => 60,
                'height' => 40,
                'weight' => 31.5,
                'price' => 41.00,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dhl',
                'size_category' => 'XXL',
                'length' => 120, 
                'width' => 60,
                'height' => 60,
                'weight' => 31.5,
                'price' => 57.00,
                'package_type' => 'paczka-kraj'
            ],
            // ---------------------------------------------
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 1,
                'price' => 23.85,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 5,
                'price' => 29.14,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 10,
                'price' => 31.43,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 20,
                'price' => 35.99,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 30,
                'price' => 40.57,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 40,
                'price' => 50.85,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 50,
                'price' => 61.14,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 60,
                'price' => 71.42,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'fedex',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 70,
                'price' => 81.70,
                'package_type' => 'paczka-kraj'
            ],
            // ---------------------------------------------
            // [
            //     'company' => 'dpd',
            //     'size_category' => null,
            //     'length' => 59, 
            //     'width' => 44,
            //     'height' => 50,
            //     'weight' => 0.5,
            //     'price' => 12.99,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dpd',
            //     'size_category' => null,
            //     'length' => 59, 
            //     'width' => 44,
            //     'height' => 50,
            //     'weight' => 1,
            //     'price' => 13.99,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dpd',
            //     'size_category' => null,
            //     'length' => 59, 
            //     'width' => 44,
            //     'height' => 50,
            //     'weight' => 3,
            //     'price' => 15.99,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dpd',
            //     'size_category' => null,
            //     'length' => 59, 
            //     'width' => 44,
            //     'height' => 50,
            //     'weight' => 5,
            //     'price' => 17.99,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dpd',
            //     'size_category' => null,
            //     'length' => 59, 
            //     'width' => 44,
            //     'height' => 50,
            //     'weight' => 10,
            //     'price' => 21.99,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            // [
            //     'company' => 'dpd',
            //     'size_category' => null,
            //     'length' => 59, 
            //     'width' => 44,
            //     'height' => 50,
            //     'weight' => 20,
            //     'price' => 26.99,
            //     'package_type' => 'paczka-kraj-aut'
            // ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 0.5,
                'price' => 15.99,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 1,
                'price' => 16.99,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 3,
                'price' => 18.99,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 5,
                'price' => 21.99,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 10,
                'price' => 25.99,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 20,
                'price' => 31.00,
                'package_type' => 'paczka-kraj'
            ],
            [
                'company' => 'dpd',
                'size_category' => null,
                'length' => 120, 
                'width' => 120,
                'height' => 120,
                'weight' => 31.5,
                'price' => 35.99,
                'package_type' => 'paczka-kraj'
            ],

        ];

        $packages = array_map(function ($package) {
            $package['volume'] = $this->calculateVolume($package['length'], $package['width'], $package['height']);
            return $package;
        }, $packages);
        

        DB::table('packages')->insert($packages);
    }

        /**
     * Calculate the volume of a package.
     *
     * @param float $length
     * @param float $width
     * @param float $height
     * @return float
     */
    private function calculateVolume(float $length, float $width, float $height): float
    {
        return $length * $width * $height;
    }
}
