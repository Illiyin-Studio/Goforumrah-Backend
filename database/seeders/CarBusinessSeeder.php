<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class CarBusinessSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        // =====================================================================
        // TRUNCATE
        // =====================================================================
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        DB::table('car_booking')->truncate();
        DB::table('car_allocation')->truncate();
        DB::table('car_business_fleet_facilities')->truncate();
        DB::table('car_business_fleet_photo')->truncate();
        DB::table('car_business_fleet')->truncate();
        DB::table('car_business_working_time')->truncate();
        DB::table('car_business_location')->truncate();
        DB::table('car_business_company_details')->truncate();
        DB::table('car_business')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');

        // =====================================================================
        // UNSPLASH CAR PHOTOS
        // =====================================================================
        $carPhotos = [
            'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?w=800',
            'https://images.unsplash.com/photo-1494976388531-d1058494cdd8?w=800',
            'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800',
            'https://images.unsplash.com/photo-1542362567-b07e54358753?w=800',
            'https://images.unsplash.com/photo-1605559424843-9e4c228bf1c2?w=800',
            'https://images.unsplash.com/photo-1583121274602-3e2820c69888?w=800',
            'https://images.unsplash.com/photo-1580273916550-e323be2ae537?w=800',
        ];

        // =====================================================================
        // CAR BUSINESS DATA — 1 per city
        // =====================================================================
        $carBusinesses = [
            [
                'city'    => 'Makkah',
                'region'  => 'Mecca Province',
                'account' => [
                    'firstname' => 'Ahmad',
                    'lastname'  => 'Al-Ghamdi',
                    'email'     => 'ahmadghamdi_car@goforumrah.com',
                    'phone'     => '+966512345001',
                ],
                'company' => [
                    'company_name'        => 'Al-Ghamdi Car Rental Makkah',
                    'trading_as'          => 'GhamdiCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic, English',
                    'vat_number'          => 'SA300001234500003',
                    'registration_number' => 'CR-MK-001234',
                ],
                'location' => [
                    'location_name' => 'Al-Ghamdi Cars Makkah Branch',
                    'address_line'  => 'Ibrahim Al Khalil Road, Ajyad, Makkah',
                    'postcode'      => '24231',
                    'lat'           => '21.4225',
                    'long'          => '39.8262',
                ],
                'fleets' => [
                    ['brand' => 'Toyota',  'model' => 'Camry',       'edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 120, 'qty' => 5],
                    ['brand' => 'Toyota',  'model' => 'Land Cruiser','edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 250, 'qty' => 3],
                    ['brand' => 'Hyundai', 'model' => 'Sonata',      'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 100, 'qty' => 4],
                ],
            ],
            [
                'city'    => 'Madinah',
                'region'  => 'Medina Province',
                'account' => [
                    'firstname' => 'Khalid',
                    'lastname'  => 'Al-Rashidi',
                    'email'     => 'khalidrashidi_car@goforumrah.com',
                    'phone'     => '+966512345002',
                ],
                'company' => [
                    'company_name'        => 'Al-Rashidi Car Rental Madinah',
                    'trading_as'          => 'RashidiCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic, English',
                    'vat_number'          => 'SA300001234500013',
                    'registration_number' => 'CR-MD-001234',
                ],
                'location' => [
                    'location_name' => 'Al-Rashidi Cars Madinah Branch',
                    'address_line'  => 'King Fahd Road, Al-Aziziyah, Madinah',
                    'postcode'      => '42311',
                    'lat'           => '24.5247',
                    'long'          => '39.5692',
                ],
                'fleets' => [
                    ['brand' => 'Toyota', 'model' => 'Corolla',   'edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 95,  'qty' => 6],
                    ['brand' => 'Nissan', 'model' => 'Patrol',    'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 220, 'qty' => 3],
                    ['brand' => 'Kia',    'model' => 'Sportage',  'edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 110, 'qty' => 4],
                ],
            ],
            [
                'city'    => 'Rabigh',
                'region'  => 'Mecca Province',
                'account' => [
                    'firstname' => 'Siti',
                    'lastname'  => 'Rahmawati',
                    'email'     => 'sitirahmawati_car@goforumrah.com',
                    'phone'     => '+966512345003',
                ],
                'company' => [
                    'company_name'        => 'Rahmawati Car Rental Rabigh',
                    'trading_as'          => 'RabighCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic, English, Indonesian',
                    'vat_number'          => 'SA300001234500023',
                    'registration_number' => 'CR-RB-001234',
                ],
                'location' => [
                    'location_name' => 'Rahmawati Cars Rabigh Branch',
                    'address_line'  => 'King Abdulaziz Road, Rabigh',
                    'postcode'      => '21911',
                    'lat'           => '22.8029',
                    'long'          => '39.0335',
                ],
                'fleets' => [
                    ['brand' => 'Toyota',  'model' => 'Yaris',  'edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 75,  'qty' => 5],
                    ['brand' => 'Hyundai', 'model' => 'Tucson', 'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 130, 'qty' => 3],
                ],
            ],
            [
                'city'    => 'Masturah',
                'region'  => 'Mecca Province',
                'account' => [
                    'firstname' => 'Omar',
                    'lastname'  => 'Al-Zahrani',
                    'email'     => 'alzahrani_car@goforumrah.com',
                    'phone'     => '+966512345004',
                ],
                'company' => [
                    'company_name'        => 'Al-Zahrani Car Rental Masturah',
                    'trading_as'          => 'ZahraniCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic',
                    'vat_number'          => 'SA300001234500033',
                    'registration_number' => 'CR-MS-001234',
                ],
                'location' => [
                    'location_name' => 'Al-Zahrani Cars Masturah Branch',
                    'address_line'  => 'Main Street, Masturah, Mecca Province',
                    'postcode'      => '21921',
                    'lat'           => '22.9580',
                    'long'          => '38.8390',
                ],
                'fleets' => [
                    ['brand' => 'Toyota',     'model' => 'Hilux',  'edition' => '2022', 'fuel' => 'Diesel', 'transmission' => 'Manual',    'price' => 140, 'qty' => 4],
                    ['brand' => 'Mitsubishi', 'model' => 'Pajero', 'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 160, 'qty' => 3],
                ],
            ],
            [
                'city'    => 'Al-Hawiyah',
                'region'  => 'Mecca Province',
                'account' => [
                    'firstname' => 'Faisal',
                    'lastname'  => 'Al-Qahtani',
                    'email'     => 'alqahtani_car@goforumrah.com',
                    'phone'     => '+966512345005',
                ],
                'company' => [
                    'company_name'        => 'Al-Qahtani Car Rental Al-Hawiyah',
                    'trading_as'          => 'QahtaniCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic',
                    'vat_number'          => 'SA300001234500043',
                    'registration_number' => 'CR-AH-001234',
                ],
                'location' => [
                    'location_name' => 'Al-Qahtani Cars Al-Hawiyah Branch',
                    'address_line'  => 'Al-Hawiyah District, Taif Road, Mecca Province',
                    'postcode'      => '26511',
                    'lat'           => '21.3611',
                    'long'          => '40.4897',
                ],
                'fleets' => [
                    ['brand' => 'Nissan', 'model' => 'Sunny', 'edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 80,  'qty' => 5],
                    ['brand' => 'Toyota', 'model' => 'RAV4',  'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 145, 'qty' => 3],
                ],
            ],
            [
                'city'    => 'Al-Huda',
                'region'  => 'Mecca Province',
                'account' => [
                    'firstname' => 'Abdullah',
                    'lastname'  => 'Al-Harbi',
                    'email'     => 'alharbi_car@goforumrah.com',
                    'phone'     => '+966512345006',
                ],
                'company' => [
                    'company_name'        => 'Al-Harbi Car Rental Al-Huda',
                    'trading_as'          => 'HarbiCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic',
                    'vat_number'          => 'SA300001234500053',
                    'registration_number' => 'CR-AHD-001234',
                ],
                'location' => [
                    'location_name' => 'Al-Harbi Cars Al-Huda Branch',
                    'address_line'  => 'Al-Huda District, Mecca Province',
                    'postcode'      => '21955',
                    'lat'           => '21.4858',
                    'long'          => '39.9774',
                ],
                'fleets' => [
                    ['brand' => 'Kia',     'model' => 'Cerato', 'edition' => '2023', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 85, 'qty' => 4],
                    ['brand' => 'Hyundai', 'model' => 'Accent', 'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 70, 'qty' => 5],
                ],
            ],
            [
                'city'    => 'Juranah',
                'region'  => 'Mecca Province',
                'account' => [
                    'firstname' => 'Hassan',
                    'lastname'  => 'Al-Otaibi',
                    'email'     => 'alotaibi_car@goforumrah.com',
                    'phone'     => '+966512345007',
                ],
                'company' => [
                    'company_name'        => 'Al-Otaibi Car Rental Juranah',
                    'trading_as'          => 'OtaibiCars',
                    'country'             => 'Saudi Arabia',
                    'currency'            => 'SAR',
                    'language'            => 'Arabic',
                    'vat_number'          => 'SA300001234500063',
                    'registration_number' => 'CR-JR-001234',
                ],
                'location' => [
                    'location_name' => 'Al-Otaibi Cars Juranah Branch',
                    'address_line'  => 'Juranah District, Mecca Province',
                    'postcode'      => '21944',
                    'lat'           => '21.4667',
                    'long'          => '39.7167',
                ],
                'fleets' => [
                    ['brand' => 'Toyota', 'model' => 'Fortuner', 'edition' => '2023', 'fuel' => 'Diesel', 'transmission' => 'Automatic', 'price' => 190, 'qty' => 3],
                    ['brand' => 'Nissan', 'model' => 'Altima',   'edition' => '2022', 'fuel' => 'Petrol', 'transmission' => 'Automatic', 'price' => 105, 'qty' => 4],
                ],
            ],
        ];

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        foreach ($carBusinesses as $index => $cb) {

            // 1. CAR BUSINESS ACCOUNT
            $carBusinessId = DB::table('car_business')->insertGetId([
                'firstname'           => $cb['account']['firstname'],
                'lastname'            => $cb['account']['lastname'],
                'email'               => $cb['account']['email'],
                'phone'               => $cb['account']['phone'],
                'password'            => Hash::make('Password123!'),
                'status'              => 2,
                'completeness_status' => 3,
                'soft_delete'         => 0,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);

            // 2. COMPANY DETAILS
            DB::table('car_business_company_details')->insert([
                'id_car_business'     => $carBusinessId,
                'company_name'        => $cb['company']['company_name'],
                'trading_as'          => $cb['company']['trading_as'],
                'country'             => $cb['company']['country'],
                'currency'            => $cb['company']['currency'],
                'language'            => $cb['company']['language'],
                'vat_number'          => $cb['company']['vat_number'],
                'registration_number' => $cb['company']['registration_number'],
                'soft_delete'         => 0,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);

            // 3. LOCATION
            DB::table('car_business_location')->insert([
                'id_car_business' => $carBusinessId,
                'location_name'   => $cb['location']['location_name'],
                'address_line'    => $cb['location']['address_line'],
                'city'            => $cb['city'],
                'region'          => $cb['region'],
                'postcode'        => $cb['location']['postcode'],
                'lat'             => $cb['location']['lat'],
                'long'            => $cb['location']['long'],
                'soft_delete'     => 0,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            // 4. WORKING TIME (Mon-Sat buka, Sun tutup)
            foreach ($days as $day) {
                $isOpen = $day !== 'Sunday';
                DB::table('car_business_working_time')->insert([
                    'id_car_business' => $carBusinessId,
                    'day_name'        => $day,
                    'status'          => $isOpen ? 1 : 0,
                    'from'            => $isOpen ? '08:00:00' : null,
                    'to'              => $isOpen ? '20:00:00' : null,
                    'soft_delete'     => 0,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }

            // 5. FLEETS
            foreach ($cb['fleets'] as $fi => $fleet) {
                $pricePayable = round($fleet['price'] * 0.85, 2);

                $fleetId = DB::table('car_business_fleet')->insertGetId([
                    'id_car_business' => $carBusinessId,
                    'fuel_type'       => $fleet['fuel'],
                    'car_brand'       => $fleet['brand'],
                    'model'           => $fleet['model'],
                    'edition'         => $fleet['edition'],
                    'transmission'    => $fleet['transmission'],
                    'aircon'          => 1,
                    'quantity'        => $fleet['qty'],
                    'total_car'       => $fleet['qty'],
                    'price'           => $fleet['price'],
                    'price_pay'       => $pricePayable,
                    'rented_count'    => rand(5, 80),
                    'soft_delete'     => 0,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                // Fleet photos (2 per fleet)
                for ($p = 0; $p < 2; $p++) {
                    DB::table('car_business_fleet_photo')->insert([
                        'id_car_business_fleet' => $fleetId,
                        'photo'                 => $carPhotos[($index + $fi + $p) % count($carPhotos)],
                        'soft_delete'           => 0,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]);
                }

                // Car allocation (30 hari ke depan)
                for ($d = 0; $d < 30; $d++) {
                    $date   = Carbon::now()->addDays($d)->format('Y-m-d');
                    $booked = rand(0, max(0, $fleet['qty'] - 1));
                    DB::table('car_allocation')->insert([
                        'id_car_business_fleet' => $fleetId,
                        'total_car'             => $fleet['qty'],
                        'booked'                => $booked,
                        'status_available'      => $booked < $fleet['qty'] ? 1 : 0,
                        'date'                  => $date,
                        'price'                 => $fleet['price'],
                        'soft_delete'           => 0,
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]);
                }
            }
        }

        // Fix Madinah duplikat di featured_city
        $madinahIds = DB::table('featured_city')->where('city', 'Madinah')->pluck('id_featured_city');
        if ($madinahIds->count() > 1) {
            DB::table('featured_city')->where('id_featured_city', $madinahIds->last())->delete();
        }

        $this->command->info('');
        $this->command->info('✅ CarBusinessSeeder selesai!');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('  7    car_business         (1 per city)');
        $this->command->info('  7    car_business_company_details');
        $this->command->info('  7    car_business_location');
        $this->command->info('  49   car_business_working_time');
        $this->command->info('  18   car_business_fleet');
        $this->command->info('  36   car_business_fleet_photo  (2 per fleet)');
        $this->command->info('  540  car_allocation            (30 hari x 18 fleet)');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }
}
