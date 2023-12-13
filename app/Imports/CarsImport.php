<?php

namespace App\Imports;

use App\Models\CarBusiness;
use App\Models\CarBusinessCompanyDetails;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessFleetFacilities;
use App\Models\CarBusinessFleetPhoto;
use App\Models\CarBusinessLocation;
use App\Models\CarBusinessWorkingTime;
use App\Models\CarFacilities;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;

class CarsImport implements ToModel, WithHeadingRow
{

    public function model(array $row)
    {

        if ($row['firstname'] !== null) {
            $carBusiness = CarBusiness::where('email', $row['email'])->first();

            if (!$carBusiness) {
                $carBusiness = new CarBusiness();
                $carBusiness->firstname = $row['firstname'];
                $carBusiness->lastname = $row['lastname'];
                $carBusiness->email = $row['email'];
                $carBusiness->phone = $row['phone'];
                $carBusiness->password = Hash::make($row['password']);
                $carBusiness->profile_photo = $row['profile_photo'];
                $carBusiness->status = 1;
                $carBusiness->save();
            }

            try {
                $companyDetials = CarBusinessCompanyDetails::where('id_car_business', $carBusiness->id_car_business)->first();

                if (!$companyDetials) {
                    $companyDetials = new CarBusinessCompanyDetails();
                    $companyDetials->id_car_business = $carBusiness->id_car_business;
                    $companyDetials->company_name = $row['company_name'];
                    $companyDetials->trading_as = $row['trading_as'];
                    $companyDetials->country = $row['country'];
                    $companyDetials->currency = $row['currency'];
                    $companyDetials->language = $row['language'];
                    $companyDetials->vat_number = $row['vat_number'];
                    $companyDetials->registration_number = $row['registration_number'];
                    $companyDetials->save();
                }
            } catch (\Throwable $th) {
                throw $th;
            }

            try {
                $CarBusinessLocation = CarBusinessLocation::where('id_car_business', $carBusiness->id_car_business)->first();
                if (!$CarBusinessLocation) {
                    $CarBusinessLocation = new CarBusinessLocation();
                }
                $CarBusinessLocation->id_car_business = $carBusiness->id_car_business;
                $CarBusinessLocation->location_name = $row['location_name'];
                $CarBusinessLocation->address_line = $row['address_line'];
                $CarBusinessLocation->city = $row['city'];
                $CarBusinessLocation->region = $row['country'];
                $CarBusinessLocation->postcode = $row['postcode'];
                $CarBusinessLocation->lat = $row['lat'];
                $CarBusinessLocation->long = $row['long'];
                $CarBusinessLocation->save();
            } catch (\Throwable $th) {
                throw $th;
            }

            try {
                $carFleet = new CarBusinessFleet();
                $carFleet->id_car_business = $carBusiness->id_car_business;
                $carFleet->fuel_type = $row['fuel_type'];
                $carFleet->car_brand = $row['car_brand'];
                $carFleet->model = $row['model'];
                $carFleet->edition = $row['edition'];
                $carFleet->transmission = $row['transmission'];
                $carFleet->aircon = $row['aircon'];
                $carFleet->quantity = $row['quantity'];
                $carFleet->total_car = $row['total_car'];
                $carFleet->price = $row['price'];
                $carFleet->price_pay = $row['price_pay'];
                $carFleet->rented_count = $row['rented_count'];
                $carFleet->save();
            } catch (\Throwable $th) {
                throw $th;
            }

            try {
                $carPhotos = explode(';', $row['car_photos']);
                foreach ($carPhotos as $value) {
                    $value = ltrim(preg_replace('/\s+/', ' ', $value));
                    if ($value != 'None' && $value != 'none' && $value != null) {
                        $carFleetPhotos = CarBusinessFleetPhoto::where('id_car_business_fleet', $carFleet->id_car_business_fleet)->first();
                        if (!$carFleetPhotos) {
                            $carFleetPhotos = new CarBusinessFleetPhoto();
                            $carFleetPhotos->id_car_business_fleet = $carFleet->id_car_business_fleet;
                            $carFleetPhotos->photo = $value;
                            $carFleetPhotos->save();
                        }
                    }
                }
            } catch (\Throwable $th) {
                throw $th;
            }

            try {
                $rowFacilities = [
                    [
                        'field' => 'Seat',
                        'row' => $row['seat_facility']
                    ],
                    [
                        'field' => 'Doors',
                        'row' => $row['door_facility'],
                    ],
                    [
                        'field' => 'Transmission',
                        'row' => $row['transmission_facility'],
                    ],
                    [
                        'field' => 'Air Condition',
                        'row' => $row['air_condition_facility'],
                    ],
                    [
                        'field' => 'Baggage',
                        'row' => $row['baggage_facility'],
                    ],
                    [
                        'field' => 'Baby Seat',
                        'row' => $row['baby_seat_facility'],
                    ],
                    [
                        'field' => 'Wifi',
                        'row' => $row['wifi_facility'],
                    ],
                    [
                        'field' => 'Child Seat',
                        'row' => $row['child_seat_facility'],
                    ],
                    [
                        'field' => 'GPS',
                        'row' => $row['gps_facility'],
                    ]
                ];

                foreach ($rowFacilities as $key => $facility) {

                    $carFacility = CarFacilities::where('name_facility', $facility['field'])->first();
                    $FleetFacilities = CarBusinessFleetFacilities::where('id_car_business_fleet', $carFleet->id_car_business_fleet)
                        ->where('id_car_facilities', $carFacility->id_car_facilities)
                        ->first();
                    if (!$FleetFacilities) {
                        $FleetFacilities = new CarBusinessFleetFacilities();
                        $FleetFacilities->id_car_facilities = $carFacility->id_car_facilities;
                        $FleetFacilities->id_car_business_fleet = $carFleet->id_car_business_fleet;
                        $FleetFacilities->amount = $facility['row'];
                        $FleetFacilities->save();
                    }
                }
            } catch (\Throwable $th) {
                throw $th;
            }

            try {
                $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                foreach ($days as $day) {
                    $workingTimes  = CarBusinessWorkingTime::where('id_car_business', $carBusiness->id_car_business)
                        ->where('day_name', $day)
                        ->first();

                    if (!$workingTimes) {
                        $workingTimes = new CarBusinessWorkingTime();
                        $workingTimes->id_car_business = $carBusiness->id_car_business;
                    }

                    $timeValue = $row[(string)$day];

                    if ($timeValue == 'closed') {
                        $from = null;
                        $to = null;
                        $workingTimes->status = 1;
                    } else {
                        $time = explode('-', $timeValue);
                        $from = trim($time[0]);
                        $to = trim($time[1]);
                        $workingTimes->status = 1;
                    }
                    $workingTimes->from = $from;
                    $workingTimes->to = $to;
                    $workingTimes->day_name = ucwords($day);
                    $workingTimes->save();
                }
            } catch (\Throwable $th) {
                throw $th;
            }
        }
    }
}
