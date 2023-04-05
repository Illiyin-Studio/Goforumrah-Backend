<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\CarBusinessCompanyDetails;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessLocation;

class CarBusinessBookingController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/filters",
     *      operationId="filtersCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Show filters of cars car business booking",
     *      description="Returns cars car business booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - This API is for retrieve list filters at booking car page",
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
    public function filters(Request $request)
    {
        $dropoff = CarBusinessLocation::where('soft_delete', 0)
            ->select('region')
            ->distinct()
            ->get();

        $supplier = CarBusinessCompanyDetails::where('car_business_company_details.soft_delete', 0)
            ->select(
                'car_business_company_details.id_car_business',
                'car_business_company_details.trading_as',
            )
            ->get();

        foreach ($supplier as $key => $value) {
            $fleet = CarBusinessFleet::where('id_car_business', $value->id_car_business)
                ->where('soft_delete', 0)
                ->count();
            
            $value['fleet_count'] = $fleet;
        }

        $car_brand = CarBusinessFleet::where('soft_delete', 0)
            ->select('car_brand as brand_name')
            ->distinct()
            ->get();

        $specification = ['Air-Conditioning','Automatic','Manual'];

        $data['dropoff'] = $dropoff;
        $data['supplier'] = $supplier;
        $data['car_brand'] = $car_brand;
        $data['specification'] = $specification;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/show",
     *      operationId="showFleetCarBusiness",
     *      tags={"Car Business Booking"},
     *      summary="Show list of fleet car business",
     *      description="Returns fleet car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used
                    <br> - supplier is <b>array datatype</b>
                    <br> - car_brand is <b>array datatype</b>
                    <br> - specification is <b>array datatype</b>
                    <br> - passenger (1 = <5 passenger) / (2 = 5-6 passenger) / (3 = >6 passenger)
                    <br> - remove passenger object for retrieve with all passenger filter
                    <br> - sort_by (1 = cheapest, 2 = most expensive, 3 = most rented) default = 1",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="drop_off", type="string", example="Riyadh"),
     *              @OA\Property(property="check_in", type="string", example="2023-03-11"),
     *              @OA\Property(property="check_out", type="string", example="2023-03-12"),
     *              @OA\Property(property="price_range", type="string", example="100-1000"),
     *              @OA\Property(property="passenger", type="int", example="2"),
     *              @OA\Property(property="sort_by", type="int", example="1"),
     *              @OA\Property(
     *                  property="supplier",
     *                  type="array",
     *                  example={"SC Cars","SC Cars 2"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(
     *                  property="car_brand",
     *                  type="array",
     *                  example={"BMW","Toyota"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(
     *                  property="specification",
     *                  type="array",
     *                  example={"Air-Conditioning","Manual"},
     *                  @OA\Items(type="string"),
     *              ),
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'drop_off',
            'check_in',
            'check_out',
            'price_range',
            'passenger',
            'supplier',
            'car_brand',
            'specification',
            'sort_by',
        ]);

        $drop_off = $requestData['drop_off'] ?? null;
        $check_in = $requestData['check_in'] ?? null;
        $check_out = $requestData['check_out'] ?? null;
        $price_range = $requestData['price_range'] ?? null;
        $passenger = $requestData['passenger'] ?? null;
        $supplier = $requestData['supplier'] ?? null;
        $car_brand = $requestData['car_brand'] ?? null;
        $specification = $requestData['specification'] ?? null;
        $sort_by = $requestData['sort_by'] ?? 1;

        $sort = 'ASC';
        if($sort_by == 1) $sort = "ASC";
        else if($sort_by == 2) $sort = "DESC";

        $price_low = 0;
        $price_high = 0;
        if($price_range){
            $price_range = explode('-', $price_range);
            $price_low = $price_range[0];
            $price_high = $price_range[1];
        }

        $data = CarBusinessFleet::where(function($q) use($car_brand){
                if($car_brand){
                    foreach ($car_brand as $key => $value) {
                        $q->orwhere('car_business_fleet.car_brand', $value);
                    }
                }
            })
            ->where(function ($q2) use ($specification, $price_range, $price_low, $price_high, $passenger){
                if($specification){
                    foreach ($specification as $key => $value) {
                        if($value == "Air-Conditioning"){
                            $q2->where('car_business_fleet.aircon', 1);
                        }else if($value == "Automatic" || $value == "Manual"){
                            $q2->where('car_business_fleet.transmission', $value);
                        }
                    }
                }
                if($price_range){
                    $q2->where('car_business_fleet.price', '>=', $price_low);
                    $q2->where('car_business_fleet.price', '<=', $price_high);
                }
                if($passenger == 1) $q2->where('car_business_fleet.quantity', '<', 5);
                else if($passenger == 2){
                    $q2->where('car_business_fleet.quantity', '<=', 6);
                    $q2->where('car_business_fleet.quantity', '>=', 5);
                }else if($passenger == 3) $q2->where('car_business_fleet.quantity', '>', 6);
            })
            ->rightjoin('car_business_location', function($join) use($drop_off) {
                $join->on('car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business');
                $drop_off && $join->where('car_business_location.region', $drop_off);
            })
            ->rightjoin('car_business_company_details', function($join2) use($supplier) {
                $join2->on('car_business_company_details.id_car_business', '=', 'car_business_fleet.id_car_business');
                if($supplier){
                    foreach ($supplier as $key => $value) {
                        $join2->orwhere('car_business_company_details.trading_as', $value);
                    }
                }
            })
            ->where('car_business_fleet.soft_delete', 0)
            ->select([
                'car_business_fleet.id_car_business',
                'car_business_fleet.fuel_type',
                'car_business_fleet.car_brand',
                'car_business_fleet.model',
                'car_business_fleet.edition',
                'car_business_fleet.transmission',
                'car_business_fleet.aircon',
                'car_business_fleet.quantity',
                'car_business_fleet.total_car',
                'car_business_fleet.price',
                'car_business_fleet.rented_count',
                'car_business_company_details.trading_as',
                'car_business_company_details.country',
                'car_business_location.address_line1',
                'car_business_location.region',
            ]);

        if($sort_by < 3) $data = $data->orderBy('car_business_fleet.price', $sort);
        else $data = $data->orderBy('car_business_fleet.rented_count', "DESC");
        $data = $data->get();

        return ResultHelpers::success($data, 200, true);
    }
}
