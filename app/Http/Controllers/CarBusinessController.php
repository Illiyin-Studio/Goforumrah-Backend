<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\CarBusiness;
use App\Models\CarBusinessCompanyDetails;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessLocation;
use App\Models\CarBusinessWorkingTime;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

use function PHPSTORM_META\map;

class CarBusinessController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/details/store",
     *      operationId="storeDetailsBusiness",
     *      tags={"Car Business"},
     *      summary="Store new or update car business details",
     *      description="Returns car business details data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="company_name", type="string", example="Solikin Company"),
     *              @OA\Property(property="trading_as", type="string", example="SC Cars"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="currency", type="string", example="Riyal"),
     *              @OA\Property(property="language", type="string", example="Arab"),
     *              @OA\Property(property="vat_number", type="string", example="SA0123456789"),
     *              @OA\Property(property="registration_number", type="string", example="CSA987654321"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function detailsStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'company_name',
            'trading_as',
            'country',
            'currency',
            'language',
            'vat_number',
            'registration_number'
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $company_name = $requestData['company_name'] ?? null;
        $trading_as = $requestData['trading_as'] ?? null;
        $country = $requestData['country'] ?? null;
        $currency = $requestData['currency'] ?? null;
        $language = $requestData['language'] ?? null;
        $vat_number = $requestData['vat_number'] ?? null;
        $registration_number = $requestData['registration_number'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        $data = CarBusinessCompanyDetails::where('id_car_business', $id_car_business)
            ->first();

        if (!$data) {
            $data = new CarBusinessCompanyDetails();
            $data->id_car_business = $id_car_business;
        }

        $company_name && $data->company_name = $company_name;
        $trading_as && $data->trading_as = $trading_as;
        $country && $data->country = $country;
        $currency && $data->currency = $currency;
        $language && $data->language = $language;
        $vat_number && $data->vat_number = $vat_number;
        $registration_number && $data->registration_number = $registration_number;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/details/show",
     *      operationId="showDetailsBusiness",
     *      tags={"Car Business"},
     *      summary="Show new or update car business details",
     *      description="Returns car business details data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function detailsShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        $data = CarBusinessCompanyDetails::where('id_car_business', $id_car_business)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/location/store",
     *      operationId="storeLocationBusiness",
     *      tags={"Car Business"},
     *      summary="Store new or update car business location",
     *      description="Returns car business location data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="location_name", type="string", example="Abraj Al Bait"),
     *              @OA\Property(property="address_line", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Mecca, Saudi Arabia"),
     *              @OA\Property(property="city", type="string", example="Mecca"),
     *              @OA\Property(property="region", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="postcode", type="string", example="11461"),
     *              @OA\Property(property="lat", type="string", example="24.72375"),
     *              @OA\Property(property="long", type="string", example="46.1630586"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function locationStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'location_name',
            'address_line',
            'city',
            'region',
            'postcode',
            'lat',
            'long',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $location_name = $requestData['location_name'] ?? null;
        $address_line = $requestData['address_line'] ?? null;
        $city = $requestData['city'] ?? null;
        $region = $requestData['region'] ?? null;
        $postcode = $requestData['postcode'] ?? null;
        $lat = $requestData['lat'] ?? null;
        $long = $requestData['long'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        $data = CarBusinessLocation::where('id_car_business', $id_car_business)
            ->first();

        if (!$data) {
            $data = new CarBusinessLocation();
            $data->id_car_business = $id_car_business;
        }

        $location_name && $data->location_name = $location_name;
        $address_line && $data->address_line = $address_line;
        $city && $data->city = $city;
        $region && $data->region = $region;
        $postcode && $data->postcode = $postcode;
        $lat && $data->lat = $lat;
        $long && $data->long = $long;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/location/show",
     *      operationId="showLocationBusiness",
     *      tags={"Car Business"},
     *      summary="Show new or update car business location",
     *      description="Returns car business location data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function locationShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        $data = CarBusinessLocation::where('id_car_business', $id_car_business)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/working-time/store",
     *      operationId="storeWorkingTimeBusiness",
     *      tags={"Car Business"},
     *      summary="Store new or update car business working time",
     *      description="Returns car business working time data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - day_name is <b>required</b>
                    <br> - Empty object if you don't want to change data
                    <br> - Status (0 = closed, 1 = open)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="day_name", type="string", example="Monday"),
     *              @OA\Property(property="status", type="string", example="1"),
     *              @OA\Property(property="from", type="string", example="09:00"),
     *              @OA\Property(property="to", type="string", example="20:00"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function workingTimeStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'day_name',
            'status',
            'from',
            'to',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $day_name = $requestData['day_name'] ?? null;
        $status = $requestData['status'] ?? null;
        $from = $requestData['from'] ?? null;
        $to = $requestData['to'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        if (!$day_name) return ResultHelpers::errors('Day Name is required.', 400, false);
        $data = CarBusinessWorkingTime::where('id_car_business', $id_car_business)
            ->where('day_name', $day_name)
            ->first();

        if (!$data) {
            $data = new CarBusinessWorkingTime();
            $data->id_car_business = $id_car_business;
            $data->day_name = $day_name;
        }

        $status != null && $data->status = $status;
        $from && $data->from = $from;
        $to && $data->to = $to;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /**
     * @OA\Post(
     *      path="/car-business/working-time/store-array",
     *      operationId="arrayStoreWorkingTimeBusiness",
     *      tags={"Car Business"},
     *      summary="Store new or update car business working time",
     *      description="Returns car business working time data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b><br> - day_name is <b>required</b><br> - Empty object if you don't want to change data<br> - Status (0 = closed, 1 = open)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  type="object",
     *                  @OA\Property(property="id_car_business", type="int"),
     *                  @OA\Property(property="day_name", type="string"),
     *                  @OA\Property(property="status", type="string"),
     *                  @OA\Property(property="from", type="string"),
     *                  @OA\Property(property="to", type="string")
     *              ),
     *              example={
     *                  {"id_car_business": 1, "day_name": "Monday", "status": "1", "from": "09:00", "to": "20:00"},
     *                  {"id_car_business": 1, "day_name": "Tuesday", "status": "1", "from": "09:00", "to": "20:00"},
     *                  {"id_car_business": 1, "day_name": "Wednesday", "status": "1", "from": "09:00", "to": "20:00"},
     *                  {"id_car_business": 1, "day_name": "Thursday", "status": "1", "from": "09:00", "to": "20:00"},
     *                  {"id_car_business": 1, "day_name": "Friday", "status": "1", "from": "09:00", "to": "20:00"},
     *                  {"id_car_business": 1, "day_name": "Saturday", "status": "1", "from": "09:00", "to": "20:00"},
     *                  {"id_car_business": 1, "day_name": "Sunday", "status": "1", "from": "09:00", "to": "20:00"}
     *              }
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized"
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */

    public function workingTimeStoreArray(Request $request)
    {

        $requestData = $request->json()->all();
        foreach ($requestData as $item) {

            $id_car_business = $item['id_car_business'] ?? null;
            $day_name = $item['day_name'] ?? null;
            $status = $item['status'] ?? null;
            $from = $item['from'] ?? null;
            $to = $item['to'] ?? null;

            if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
            if (!$day_name) return ResultHelpers::errors('Day Name is required.', 400, false);
            $data = CarBusinessWorkingTime::where('id_car_business', $id_car_business)
                ->where('day_name', $day_name)
                ->first();

            if (!$data) {
                $data = new CarBusinessWorkingTime();
                $data->id_car_business = $id_car_business;
                $data->day_name = $day_name;
            }

            $status != null && $data->status = $status;
            $from && $data->from = $from;
            $to && $data->to = $to;
            $data->save();
        }
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/working-time/show",
     *      operationId="showWorkingTimeBusiness",
     *      tags={"Car Business"},
     *      summary="Show new or update car business working time",
     *      description="Returns car business working time data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function workingTimeShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        $data = CarBusinessWorkingTime::where('id_car_business', $id_car_business)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/fleet/store",
     *      operationId="storeFleetBusiness",
     *      tags={"Car Business"},
     *      summary="Store new or update car business fleet",
     *      description="Returns car business fleet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_car_business_fleet object for create new data Car Business Fleet <b>or</b>
                    <br> - Fill in the id_car_business_fleet object for update data Car Business Fleet
                    <br> - id_car_business is required for new data
                    <br> - fuel_type is required for new data
                    <br> - car_brand is required for new data
                    <br> - model is required for new data
                    <br> - edition is required for new data
                    <br> - transmission is required for new data
                    <br> - aircon (1 = yes, 0 = no)
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="fuel_type", type="string", example="Hydrogen"),
     *              @OA\Property(property="car_brand", type="string", example="BMW"),
     *              @OA\Property(property="model", type="string", example="1 Series"),
     *              @OA\Property(property="edition", type="string", example="11 6i 5dr"),
     *              @OA\Property(property="transmission", type="string", example="Automatic"),
     *              @OA\Property(property="aircon", type="string", example="1"),
     *              @OA\Property(property="quantity", type="string", example="4"),
     *              @OA\Property(property="total_car", type="string", example="4"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function fleetStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'id_car_business',
            'fuel_type',
            'car_brand',
            'model',
            'edition',
            'transmission',
            'aircon',
            'quantity',
            'total_car'
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $id_car_business = $requestData['id_car_business'] ?? null;
        $fuel_type = $requestData['fuel_type'] ?? null;
        $car_brand = $requestData['car_brand'] ?? null;
        $model = $requestData['model'] ?? null;
        $edition = $requestData['edition'] ?? null;
        $transmission = $requestData['transmission'] ?? null;
        $aircon = $requestData['aircon'] ?? null;
        $quantity = $requestData['quantity'] ?? null;
        $total_car = $requestData['total_car'] ?? null;

        if ($id_car_business_fleet != null) {
            $data = CarBusinessFleet::find($id_car_business_fleet);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            if (!$id_car_business) return ResultHelpers::errors('ID Car Business must filled for new data.', 400, false);
            if (!$fuel_type) return ResultHelpers::errors('Fuel Type must filled for new data.', 400, false);
            if (!$car_brand) return ResultHelpers::errors('Car Brand must filled for new data.', 400, false);
            if (!$model) return ResultHelpers::errors('Model must filled for new data', 400, false);
            if (!$edition) return ResultHelpers::errors('Edition must filled for new data', 400, false);
            if (!$transmission) return ResultHelpers::errors('Transmission must filled for new data', 400, false);

            $data = new CarBusinessFleet();
        }

        $id_car_business && $data->id_car_business = $id_car_business;
        $fuel_type && $data->fuel_type = $fuel_type;
        $car_brand && $data->car_brand = $car_brand;
        $model && $data->model = $model;
        $edition && $data->edition = $edition;
        $transmission && $data->transmission = $transmission;
        $aircon && $data->aircon = $aircon;
        $quantity && $data->quantity = $quantity;
        $total_car && $data->total_car = $total_car;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/fleet/show",
     *      operationId="showFleetBusiness",
     *      tags={"Car Business"},
     *      summary="Show new or update car business fleet",
     *      description="Returns car business fleet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b>- Fill id_car_business_fleet to retrieve only one data
                    <br> - Fill id_car_business to retrieve group by id_car_business",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function fleetShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'id_car_business',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $id_car_business = $requestData['id_car_business'] ?? null;

        $data = CarBusinessFleet::where('id_car_business', $id_car_business)
            ->with('Photo')
            ->get();

        if ($id_car_business_fleet) {
            $data = CarBusinessFleet::with('Photo')->find($id_car_business_fleet);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            $data = CarBusinessFleet::where('soft_delete', 0)
                ->where(function ($q) use ($id_car_business) {
                    $id_car_business && $q->where('id_car_business', $id_car_business);
                })
                ->with('Photo')
                ->get();
        }

        return ResultHelpers::success($data, 200, true);
    }
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/fleet/show-v2",
     *      operationId="showFleetBusinessV2",
     *      tags={"Car Business"},
     *      summary="Show new or update car business fleet",
     *      description="Returns car business fleet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b>- Fill id_car_business_fleet to retrieve only one data
                    <br> - Fill id_car_business to retrieve group by id_car_business",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function fleetShowV2(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'id_car_business',
        ]);


        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $id_car_business = $requestData['id_car_business'] ?? null;

        $data = CarBusinessFleet::where('id_car_business', $id_car_business)
            ->with('Photo')
            ->get();

        if ($id_car_business_fleet) {
            $data = CarBusinessFleet::with('Photos')->find($id_car_business_fleet);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            $data = CarBusinessFleet::where('soft_delete', 0)
                ->where(function ($q) use ($id_car_business) {
                    $id_car_business && $q->where('id_car_business', $id_car_business);
                })
                ->with('Photos')
                ->get();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/allocate-fleet",
     *      operationId="allocateFleetBusiness",
     *      tags={"Car Business"},
     *      summary="Allocate car business fleet",
     *      description="Returns car business fleet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="total_car", type="int", example="6"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function allocateFleet(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'total_car',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $total_car = $requestData['total_car'] ?? null;

        if ($id_car_business_fleet != null) {
            $data = CarBusinessFleet::find($id_car_business_fleet);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        }

        $total_car != null && $data->total_car = $total_car;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/set-pricing",
     *      operationId="setPricingBusiness",
     *      tags={"Car Business"},
     *      summary="Set pricing of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="price", type="int", example="112.75"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function setPricing(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'price',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $price = $requestData['price'] ?? null;

        if ($id_car_business_fleet != null) {
            $data = CarBusinessFleet::find($id_car_business_fleet);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        }

        if ($price) {
            $price_pay = 0.85 * $price;
            $price_pay = number_format((float)$price_pay, 2, '.', '');

            $data->price = $price;
            $data->price_pay = $price_pay;
        }
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }
}
