<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use App\Models\CarBusiness;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessLocation;

class CarController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car/show",
     *      operationId="showCar",
     *      tags={"Car"},
     *      summary="Show list of cars for customer",
     *      description="Returns car data with filters by city, region, brand, and price range",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
     *              - Remove the object or fill with null value if the filter is not used <br>
     *              - price_range format: '100-1000' <br>
     *              - sort (1: Recommended, 2: lowest_price, 3: highest_price) default = 1 <br>
     *              - show_per_page default = 10",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="city", type="string", example="Makkah"),
     *              @OA\Property(property="region", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="car_brand", type="string", example="Toyota"),
     *              @OA\Property(property="price_range", type="string", example="100-1000"),
     *              @OA\Property(property="sort", type="int", example="1"),
     *              @OA\Property(property="show_per_page", type="int", example="10"),
     *          )
     *      ),
     *      @OA\Response(response=200, description="Successful Operation"),
     *      @OA\Response(response=400, description="Bad Request"),
     *      @OA\Response(response=500, description="Server Error")
     * )
     */
    public function show(Request $request)
    {
        $requestData = $request->only([
            'city',
            'region',
            'car_brand',
            'price_range',
            'sort',
            'show_per_page',
        ]);

        $city        = $requestData['city'] ?? null;
        $region      = $requestData['region'] ?? null;
        $car_brand   = $requestData['car_brand'] ?? null;
        $price_range = $requestData['price_range'] ?? null;
        $sort        = $requestData['sort'] ?? 1;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $price_low  = 0;
        $price_high = 0;
        if ($price_range) {
            $range      = explode('-', $price_range);
            $price_low  = $range[0] ?? 0;
            $price_high = $range[1] ?? 0;
        }

        // Sort logic
        if ($sort == 2) {
            $order_column = 'car_business_fleet.price';
            $order_type   = 'ASC';
        } elseif ($sort == 3) {
            $order_column = 'car_business_fleet.price';
            $order_type   = 'DESC';
        } else {
            // Recommended: most rented
            $order_column = 'car_business_fleet.rented_count';
            $order_type   = 'DESC';
        }

        $data = CarBusinessFleet::where('car_business_fleet.soft_delete', 0)
            ->whereNotNull('car_business_fleet.price')
            ->where('car_business_fleet.price', '>', 0)
            // Filter by car brand
            ->where(function ($q) use ($car_brand) {
                $car_brand && $q->where('car_business_fleet.car_brand', 'LIKE', '%' . $car_brand . '%');
            })
            // Filter by price range
            ->where(function ($q) use ($price_range, $price_low, $price_high) {
                if ($price_range) {
                    $q->where('car_business_fleet.price', '>=', $price_low);
                    $q->where('car_business_fleet.price', '<=', $price_high);
                }
            })
            // Join car_business
            ->join('car_business', function ($join) {
                $join->on('car_business.id_car_business', '=', 'car_business_fleet.id_car_business')
                    ->where('car_business.soft_delete', 0);
            })
            // Join car_business_location for city & region filter
            ->join('car_business_location', function ($join) use ($city, $region) {
                $join->on('car_business_location.id_car_business', '=', 'car_business.id_car_business')
                    ->where('car_business_location.soft_delete', 0);

                $city   && $join->where('car_business_location.city', 'LIKE', '%' . $city . '%');
                $region && $join->where('car_business_location.region', 'LIKE', '%' . $region . '%');
            })
            ->with(['Photos'])
            ->select([
                'car_business_fleet.id_car_business_fleet',
                'car_business_fleet.id_car_business',
                'car_business_fleet.car_brand',
                'car_business_fleet.model',
                'car_business_fleet.edition',
                'car_business_fleet.fuel_type',
                'car_business_fleet.transmission',
                'car_business_fleet.aircon',
                'car_business_fleet.quantity',
                'car_business_fleet.total_car',
                'car_business_fleet.price',
                'car_business_fleet.rented_count',
                'car_business.id_car_business',
                'car_business_location.location_name',
                'car_business_location.address_line',
                'car_business_location.city',
                'car_business_location.region',
                'car_business_location.postcode',
                'car_business_location.lat',
                'car_business_location.long',
            ])
            ->orderBy($order_column, $order_type)
            ->groupBy('car_business_fleet.id_car_business_fleet')
            ->paginate($show_per_page);

        // Resolve photo URLs
        foreach ($data as $fleet) {
            if ($fleet->Photos) {
                foreach ($fleet->Photos as $photo) {
                    if ($photo->photo && strpos($photo->photo, 'http') !== 0) {
                        $photo->photo = Storage::disk('public')->url($photo->photo);
                    }
                }
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car/detail",
     *      operationId="detailCar",
     *      tags={"Car"},
     *      summary="Show detail of a car fleet",
     *      description="Returns car fleet detail with photos, facilities, and business info",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(response=200, description="Successful Operation"),
     *      @OA\Response(response=400, description="Bad Request"),
     *      @OA\Response(response=500, description="Server Error")
     * )
     */
    public function detail(Request $request)
    {
        $requestData = $request->only(['id_car_business_fleet']);
        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;

        if (!$id_car_business_fleet) return ResultHelpers::errors('id_car_business_fleet is required.', 400, false);

        $data = CarBusinessFleet::where('soft_delete', 0)
            ->with(['Photos', 'Facilities'])
            ->find($id_car_business_fleet);

        if (!$data) return ResultHelpers::errors('Car not found.', 400, false);

        // Get car business location
        $location = CarBusinessLocation::where('id_car_business', $data->id_car_business)
            ->where('soft_delete', 0)
            ->select([
                'location_name',
                'address_line',
                'city',
                'region',
                'postcode',
                'lat',
                'long',
            ])
            ->first();

        // Get car business info
        $car_business = CarBusiness::where('soft_delete', 0)
            ->find($data->id_car_business);

        // Resolve photo URLs
        if ($data->Photos) {
            foreach ($data->Photos as $photo) {
                if ($photo->photo && strpos($photo->photo, 'http') !== 0) {
                    $photo->photo = Storage::disk('public')->url($photo->photo);
                }
            }
        }

        $data['location']     = $location;
        $data['car_business'] = $car_business ? [
            'id_car_business' => $car_business->id_car_business,
            'status'          => $car_business->status,
        ] : null;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car/filters/city",
     *      operationId="filterCarCity",
     *      tags={"Car"},
     *      summary="Get list of available cities for car",
     *      description="Returns distinct cities from car_business_location",
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\JsonContent(type="object")
     *      ),
     *      @OA\Response(response=200, description="Successful Operation"),
     *      @OA\Response(response=500, description="Server Error")
     * )
     */
    public function filtersCity(Request $request)
    {
        $data = CarBusinessLocation::where('soft_delete', 0)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->pluck('city')
            ->values();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car/filters/region",
     *      operationId="filterCarRegion",
     *      tags={"Car"},
     *      summary="Get list of available regions for car",
     *      description="Returns distinct regions from car_business_location",
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\JsonContent(type="object")
     *      ),
     *      @OA\Response(response=200, description="Successful Operation"),
     *      @OA\Response(response=500, description="Server Error")
     * )
     */
    public function filtersRegion(Request $request)
    {
        $data = CarBusinessLocation::where('soft_delete', 0)
            ->whereNotNull('region')
            ->where('region', '!=', '')
            ->distinct()
            ->pluck('region')
            ->values();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car/filters/brand",
     *      operationId="filterCarBrand",
     *      tags={"Car"},
     *      summary="Get list of available car brands",
     *      description="Returns distinct car brands from car_business_fleet",
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\JsonContent(type="object")
     *      ),
     *      @OA\Response(response=200, description="Successful Operation"),
     *      @OA\Response(response=500, description="Server Error")
     * )
     */
    public function filtersBrand(Request $request)
    {
        $data = CarBusinessFleet::where('soft_delete', 0)
            ->whereNotNull('car_brand')
            ->distinct()
            ->pluck('car_brand')
            ->values();

        return ResultHelpers::success($data, 200, true);
    }
}