<?php

namespace App\Imports;

use App\Models\CarBusiness;
use App\Models\CarBusinessCompanyDetails;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessFleetPhoto;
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
                $carBusiness->phone = $row['phone'];
                $carBusiness->pasword = Hash::make($row['pasword']);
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
                $carFleet->price_day = $row['price_day'];
                $carFleet->ranted_count = $row['ranted_count'];
                $carFleet->save();
            } catch (\Throwable $th) {
            }

            try {
                $carPhotos = explode(';', $row['car_photos']);
                foreach ($carPhotos as $value) {
                    $value = ltrim(preg_replace('/\s+/', ' ', $value));
                    if ($value != 'None' && $value != 'none' && $value != null) {
                        $carFleetPhotos = CarBusinessFleetPhoto::where('id_car_business', $carBusiness->id_car_business)->first();
                        if (!$carFleetPhotos) {
                            $carFleetPhotos = new CarBusinessFleetPhoto();
                            $carFleetPhotos->id_car_business_fleet = $carFleet->id_car_business_fleet;
                            $carFleetPhotos->photo = $value;
                            $carFleetPhotos->save();
                        }
                    }
                }
            } catch (\Throwable $th) {
            }
        }
    }
}
