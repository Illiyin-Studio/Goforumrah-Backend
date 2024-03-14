<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\CarBusiness;
use App\Models\CarBusinessCompanyDetails;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessLocation;
use App\Models\Customer;
use App\Models\CarBooking;
use App\Models\CarBookingPayment;
use App\Models\CarBusinessFleetFacilities;
use App\Models\CarReview;
use Illuminate\Support\Facades\Storage;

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
     * @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used1",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="drop_off", type="string", example="Jeddah"),
     *              @OA\Property(property="check_in", type="string", example="2023-03-11"),
     *              @OA\Property(property="check_out", type="string", example="2023-03-12"),
     *              @OA\Property(property="price_range", type="string", example="100-1000"),
     *          )
     *      ),
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - This API is for retrieve list filters at booking car page",
     *       ),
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
        $requestData = $request->only([
            'drop_off',
            'check_in',
            'check_out',
            'price_range',
        ]);

        $drop_off = $requestData['drop_off'] ?? null;
        $check_in = $requestData['check_in'] ?? null;
        $check_out = $requestData['check_out'] ?? null;
        $price_range = $requestData['price_range'] ?? null;

        $price_low = 0;
        $price_high = 100000;
        if ($price_range) {
            $price_range = explode('-', $price_range);
            $price_low = $price_range[0];
            $price_high = $price_range[1];
        }

        // $dropoff = CarBusinessLocation::where('soft_delete', 0)
        //     ->select('city')
        //     ->distinct()
        //     ->get();

        $supplier = CarBusinessCompanyDetails::where('car_business_company_details.soft_delete', 0)
            ->select(
                'car_business_company_details.id_car_business',
                'car_business_company_details.trading_as',
            )
            ->rightJoin('car_business_location', 'car_business_location.id_car_business', '=', 'car_business_company_details.id_car_business')
            ->where(function ($q) use ($drop_off) {
                $drop_off && $q->where('car_business_location.city', 'LIKE', '%' . $drop_off . '%');
            })
            ->get();

        foreach ($supplier as $key => $value) {
            $fleet = CarBusinessFleet::where('id_car_business', $value->id_car_business)
                ->where(function ($q) use ($price_low, $price_high) {
                    $q->where('price', '>=', $price_low);
                    $q->where('price', '<=', $price_high);
                })
                ->where('soft_delete', 0)
                ->count();

            $value['fleet_count'] = $fleet;
        }

        $carBrands = CarBusinessFleet::where('soft_delete', 0)
            ->select('car_brand as brand_name')
            ->distinct()
            ->get();

        $carBrandCounts = [];
        foreach ($carBrands as $carBrand) {
            $brandName = $carBrand->brand_name;
            $brandTotal = CarBusinessFleet::where('car_business_fleet.car_brand', $brandName)
                ->where('car_business_fleet.soft_delete', 0)
                ->rightJoin('car_business_location', 'car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business')
                ->where(function ($q) use ($drop_off) {
                    $drop_off && $q->where('car_business_location.city', 'LIKE', '%' . $drop_off . '%');
                })
                ->where(function ($q) use ($price_low, $price_high) {
                    $q->where('car_business_fleet.price', '>=', $price_low);
                    $q->where('car_business_fleet.price', '<=', $price_high);
                })
                ->count();

            $carBrandCounts[] = [
                'brand_name' => $brandName,
                'brand_total' => $brandTotal,
            ];
        }

        $specification = ['Air-Conditioning', 'Automatic', 'Manual'];
        $specificationCounts = [];

        foreach ($specification as $spec) {
            $specTotal = CarBusinessFleet::where('car_business_fleet.soft_delete', 0)
                ->where($spec == 'Air-Conditioning' ? 'aircon' : 'transmission', $spec == 'Air-Conditioning' ? 1 : $spec)
                ->rightJoin('car_business_location', 'car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business')
                ->where(function ($q) use ($drop_off) {
                    $drop_off && $q->where('car_business_location.city', 'LIKE', '%' . $drop_off . '%');
                })
                ->where(function ($q) use ($price_low, $price_high) {
                    $q->where('car_business_fleet.price', '>=', $price_low);
                    $q->where('car_business_fleet.price', '<=', $price_high);
                })
                ->count();

            $specificationCounts[] = [
                'spec_name' => $spec,
                'spec_total' => $specTotal,
            ];
        }

        // $data['dropoff'] = $dropoff;
        $data['supplier'] = $supplier;
        $data['car_brand'] = $carBrandCounts;
        $data['specification'] = $specificationCounts;

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/show",
     *      operationId="showFleetCarBusinessBooking",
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
     *              @OA\Property(property="autocomplete", type="string", example="saudi"),
     *              @OA\Property(property="drop_off", type="string", example="Riyadh"),
     *              @OA\Property(property="check_in", type="string", example="2023-03-11"),
     *              @OA\Property(property="check_out", type="string", example="2023-03-12"),
     *              @OA\Property(property="price_range", type="string", example="100-1000"),
     *              @OA\Property(property="passenger", type="int", example="2"),
     *              @OA\Property(property="sort_by", type="int", example="1"),
     *              @OA\Property(property="show_per_page", type="int", example="10"),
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
            'autocomplete',
            'drop_off',
            'check_in',
            'check_out',
            'price_range',
            'passenger',
            'supplier',
            'car_brand',
            'specification',
            'sort_by',
            'show_per_page'
        ]);

        $autocomplete = $requestData['autocomplete'] ?? null;
        $drop_off = $requestData['drop_off'] ?? null;
        $check_in = $requestData['check_in'] ?? null;
        $check_out = $requestData['check_out'] ?? null;
        $price_range = $requestData['price_range'] ?? null;
        $passenger = $requestData['passenger'] ?? null;
        $supplier = $requestData['supplier'] ?? null;
        $car_brand = $requestData['car_brand'] ?? null;
        $specification = $requestData['specification'] ?? null;
        $sort_by = $requestData['sort_by'] ?? 1;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $sort = 'ASC';
        if ($sort_by == 1) $sort = "ASC";
        else if ($sort_by == 2) $sort = "DESC";

        $price_low = 0;
        $price_high = 0;
        if ($price_range) {
            $price_range = explode('-', $price_range);
            $price_low = $price_range[0];
            $price_high = $price_range[1];
        }

        $data = CarBusinessFleet::with(['Photo' => function ($query) {
            $query->select('id_car_business_fleet', 'photo');
        }])
            ->where(function ($q) use ($car_brand) {
                if ($car_brand) {
                    foreach ($car_brand as $key => $value) {
                        $q->orwhere('car_business_fleet.car_brand', $value);
                    }
                }
            })
            ->where(function ($q2) use ($specification, $price_range, $price_low, $price_high, $passenger) {
                if ($specification) {
                    foreach ($specification as $key => $value) {
                        if ($value == "Air-Conditioning") {
                            $q2->where('car_business_fleet.aircon', 1);
                        } else if ($value == "Automatic" || $value == "Manual") {
                            $q2->where('car_business_fleet.transmission', $value);
                        }
                    }
                }
                if ($price_range) {
                    $q2->where('car_business_fleet.price', '>=', $price_low);
                    $q2->where('car_business_fleet.price', '<=', $price_high);
                }
                if ($passenger == 1) $q2->where('car_business_fleet.quantity', '<', 5);
                else if ($passenger == 2) {
                    $q2->where('car_business_fleet.quantity', '<=', 6);
                    $q2->where('car_business_fleet.quantity', '>=', 5);
                } else if ($passenger == 3) $q2->where('car_business_fleet.quantity', '>', 6);
            })
            ->rightjoin('car_business_location', function ($join) use ($drop_off) {
                $join->on('car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business');
                $drop_off && $join->where('car_business_location.city', $drop_off);
            })
            ->rightJoin('car_business_company_details', function ($join) use ($supplier) {
                $join->on('car_business_company_details.id_car_business', '=', 'car_business_fleet.id_car_business');
                if ($supplier) {
                    $join->whereIn('car_business_company_details.trading_as', $supplier);
                }
            })
            ->rightJoin('car_business', 'car_business_fleet.id_car_business', '=', 'car_business.id_car_business')
            ->where(function ($q) use ($autocomplete) {
                $autocomplete && $q->where('car_business_company_details.company_name', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('car_business_company_details.trading_as', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('car_business_company_details.country', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('car_business_location.address_line', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('car_business_location.region', 'LIKE', '%' . $autocomplete . '%');
            })
            ->where('car_business_fleet.soft_delete', 0)
            ->select([
                'car_business_fleet.id_car_business',
                'car_business_fleet.id_car_business_fleet',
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
                'car_business_company_details.company_name',
                'car_business_company_details.trading_as',
                'car_business_company_details.country',
                'car_business_location.address_line',
                'car_business_location.city',
                'car_business_location.region',
                'car_business_company_details.company_name',
                'car_business.profile_photo as profile_icon',
            ]);

        if ($sort_by < 3) $data = $data->orderBy('car_business_fleet.price', $sort);
        else $data = $data->orderBy('car_business_fleet.rented_count', "DESC");
        $data = $data->paginate($show_per_page);

        foreach ($data as $item) {
            if ($item->profile_icon) {
                $url_photo = Storage::disk('public')->url($item->profile_icon);
                $item->profile_icon = $url_photo;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/car-details",
     *      operationId="showCarDetailsFleetCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Show car details of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is <b>required</b>
                    <br> - pickup_date_time is <b>required</b>
                    <br> - dropoff_date_time is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="pickup_date_time", type="string", example="2023-03-01 09:00"),
     *              @OA\Property(property="dropoff_date_time", type="string", example="2023-03-04 15:00"),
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
    public function carDetails(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'pickup_date_time',
            'dropoff_date_time',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'];
        $pickup_date_time = $requestData['pickup_date_time'];
        $dropoff_date_time = $requestData['dropoff_date_time'];

        $data = CarBusinessFleet::with(['Photos' => function ($query) {
            $query->select('id_car_business_fleet', 'photo');
        }])
            ->leftjoin('car_business_location', 'car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business')
            ->where('car_business_fleet.soft_delete', 0)
            ->where('car_business_fleet.id_car_business_fleet', $id_car_business_fleet)
            ->select([
                'car_business_fleet.id_car_business_fleet',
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
                'car_business_location.address_line',
                'car_business_location.city',
                'car_business_location.region',
            ])
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        $car_review = CarReview::leftJoin('car_booking', function ($join) use ($id_car_business_fleet) {
            $join->on('car_booking.id_car_booking', '=', 'car_review.id_car_booking')
                ->where('car_booking.id_car_business_fleet', $id_car_business_fleet);
        })->avg('car_review.star');

        $car_company = CarBusinessFleet::leftJoin('car_business_company_details', 'car_business_company_details.id_car_business', '=', 'car_business_fleet.id_car_business')
            ->leftJoin('car_business', 'car_business_fleet.id_car_business', '=', 'car_business.id_car_business')
            ->select(['car_business_company_details.company_name', 'car_business.profile_photo as profile_icon'])
            ->where('car_business_fleet.id_car_business_fleet', $id_car_business_fleet)
            ->first();

        $data['car_company'] = [
            'name' => optional($car_company)->company_name,
            'profile_icon' => optional($car_company)->profile_icon && strpos($car_company->profile_icon, 'http') === 0
                ? $car_company->profile_icon
                : ($car_company->profile_icon !== null ? Storage::disk('public')->url($car_company->profile_icon) : null),
            'rating' => round($car_review, 2),
        ];


        $car_facilities = CarBusinessFleetFacilities::where('car_business_fleet_facilities.id_car_business_fleet', $id_car_business_fleet)
            ->leftJoin('car_facilities', 'car_business_fleet_facilities.id_car_facilities', '=', 'car_facilities.id_car_facilities')
            ->where('car_business_fleet_facilities.soft_delete', 0)
            ->orderBy('car_business_fleet_facilities.id_fleet_facilities', 'ASC')
            ->select([
                'car_business_fleet_facilities.status',
                'car_business_fleet_facilities.amount',
                'car_facilities.name_facility',
            ])
            ->get();

        $data['car_facilities'] = $car_facilities;

        $carbon_pickup = Carbon::parse($pickup_date_time);
        $carbon_dropoff = Carbon::parse($dropoff_date_time);

        $diff_day = $carbon_pickup->diffInDays($carbon_dropoff);
        if ($diff_day == 0) $diff_day = 1;

        $book_details['pickup'] = $data->address_line;
        $book_details['dropoff'] = $data->address_line;
        $book_details['pickup_date_time'] = $carbon_pickup->copy()->toDateTimeString();
        $book_details['dropoff_date_time'] = $carbon_dropoff->copy()->toDateTimeString();
        $book_details['total_day_for_rent'] = $diff_day;
        $book_details['total_price'] = $diff_day * $data->price;

        $data['book_details'] = $book_details;
        unset($data['address_line']);

        $related_car = CarBusinessFleet::leftjoin('car_business_location', 'car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business')
            ->where('car_business_fleet.soft_delete', 0)
            ->where('car_business_fleet.id_car_business_fleet', '!=', $data->id_car_business_fleet)
            ->where('car_business_fleet.transmission', 'LIKE', '%' . $data->transmission . '%')
            ->with(['Photo' => function ($query) {
                $query->select('id_car_business_fleet', 'photo');
            }])
            ->select([
                'car_business_fleet.id_car_business_fleet',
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
                'car_business_location.address_line',
                'car_business_location.city',
                'car_business_location.region',
            ])
            ->inRandomOrder()
            ->limit(4)
            ->get();

        $data['related_car'] = $related_car;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/passengers-reviews",
     *      operationId="carBusinessBookingPassengersReviews",
     *      tags={"Car Business Booking"},
     *      summary="passengers Reviews",
     *      description="Returns passengers reviews data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b>
                    <br> - filter <b>( 1 = Highest Rating, 2 Lowest Rating )</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="id_car_business_fleet", type="int", example=1),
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

    public function passengersReviews(Request $request)
    {

        $requestData = $request->only([
            'filter',
            'id_car_business_fleet'
        ]);

        $filter = $requestData['filter'] ?? null;
        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;

        if (!$id_car_business_fleet) {
            return ResultHelpers::errors('id_car_business_fleet', 400, false);
        }

        $carReviewBase = CarReview::rightJoin('car_booking', 'car_review.id_car_booking', '=', 'car_booking.id_car_booking')
            ->where('car_booking.id_car_business_fleet', $id_car_business_fleet);

        $passengers_rate['overall'] = $carReviewBase->where('car_review.soft_delete', 0)->avg('car_review.star');
        $passengers_rate['money'] = round($carReviewBase->avg('money'), 2);
        $passengers_rate['condition'] = round($carReviewBase->avg('condition'), 2);
        $passengers_rate['clean'] = round($carReviewBase->avg('clean'), 2);
        $passengers_rate['facilities'] = round($carReviewBase->avg('facilities'), 2);
        $passengers_rate['comfortable'] = round($carReviewBase->avg('comfortable'), 2);
        $passengers_rate['staff'] = round($carReviewBase->avg('staff'), 2);

        $data['passengers_rate'] = $passengers_rate;

        $carReview = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_review.id_car_booking', '=' , 'car_booking.id_car_booking')
            ->rightJoin('customer_personal', 'car_review.id_customer', '=', 'customer_personal.id_customer')
            ->where('car_booking.id_car_business_fleet', $id_car_business_fleet);

        if ($filter === 1) {
            $carReview->orderBy('car_review.star', 'desc');
        } else if ($filter === 2) {
            $carReview->orderBy('car_review.star', 'asc');
        }

        $carReview = $carReview->select([
            'customer_personal.profile_photo as photo',
            'customer_personal.fullname as name',
            'customer_personal.address',
            'car_review.star',
            'car_review.description',
            'customer_personal.city',
            'customer_personal.country'
        ])->get();

        foreach($carReview as $review){
            $review->photo = Storage::disk('public')->url($review->photo);
        }

        $data['passengers_reviews'] = $carReview;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/show-booking",
     *      operationId="showBookingCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Show list booking of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Fill id_car_booking to retrieve based on id_car_booking
                <br> - Fill id_car_business to retrieve based on id_car_business account
                <br> - Fill id_customer to retrieve based on id_customer account
                <br> - Remove all object to retrieve all cars booking
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - Sort (1 = Newest, 2 = Oldest) default: 1
                <br> - Completed (1: completed, 0: on-going) default: null",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="sort", type="int", example="1"),
     *              @OA\Property(property="completed", type="int", example="null"),
     *              @OA\Property(property="payment_intent", type="string", example="11223344"),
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
    public function showBooking(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'id_car_business',
            'id_customer',
            'sort',
            'completed',
            'payment_intent'
        ]);

        $id_car_booking = $requestData['id_car_booking'] ?? null;
        $id_car_business = $requestData['id_car_business'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $sort = $requestData['sort'] ?? 1;
        $sort == 1 ? $sort = "DESC" : $sort = "ASC";
        $completed = $requestData['completed'] ?? null;
        $payment_intent = $requestData['payment_intent'] ?? null;

        if ($id_customer) {
            $customer = Customer::find($id_customer);
            if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);
        }
        if ($id_car_booking) {
            $car_booking = CarBooking::find($id_car_booking);
            if (!$car_booking) return ResultHelpers::errors('Car booking not found.', 400, false);
        }
        if ($id_car_business) {
            $car_business = CarBusiness::find($id_car_business);
            if (!$car_business) return ResultHelpers::errors('Car business account not found.', 400, false);
        }

        if (!$completed || $completed == 0) {
            $data = CarBooking::where(function ($q) use ($id_car_booking, $id_customer, $payment_intent) {
                $id_car_booking && $q->where('id_car_booking', $id_car_booking);
                $id_customer && $q->where('id_customer', $id_customer);
                $payment_intent && $q->where('car_booking.payment_intent', $payment_intent);
            })
                ->rightjoin('car_business_fleet', function ($join) use ($id_car_business) {
                    $join->on('car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet');
                })
                ->leftJoin('car_business_fleet_photo', 'car_booking.id_car_business_fleet', '=', 'car_business_fleet_photo.id_car_business_fleet')
                ->rightjoin('car_business', function ($join) use ($id_car_business) {
                    $join->on('car_business.id_car_business', '=', 'car_business_fleet.id_car_business');
                    $id_car_business && $join->where('car_business.id_car_business', $id_car_business);
                })
                ->where('car_booking.soft_delete', 0)
                ->with(['CarReview'])
                ->groupBy('car_booking.id_car_booking')
                ->orderBy('car_booking.id_car_booking', $sort)
                ->select([
                    'car_booking.id_car_booking',
                    'car_booking.id_customer',
                    'car_booking.id_car_business_fleet',
                    'car_booking.title',
                    'car_booking.fullname',
                    'car_booking.country',
                    'car_booking.phone',
                    'car_booking.email',
                    'car_booking.passenger_title',
                    'car_booking.passenger_firstname',
                    'car_booking.passenger_lastname',
                    'car_booking.passenger_nationality',
                    'car_booking.passenger_datebirth',
                    'car_booking.passenger_passport',
                    'car_booking.passenger_issued_date',
                    'car_booking.passenger_issueing_country',
                    'car_booking.passenger_expiry_date',
                    'car_booking.insurance',
                    'car_booking.smoking',
                    'car_booking.personal_request',
                    'car_booking.pickup',
                    'car_booking.dropoff',
                    'car_booking.pickup_date_time',
                    'car_booking.dropoff_date_time',
                    'car_booking.total_day_for_rent',
                    'car_booking.total_price',
                    'car_booking.status',
                    'car_booking.payment_intent',
                    'car_booking.reservation_status',
                    'car_booking.note',
                    'car_booking.created_at',
                    'car_business_fleet.fuel_type',
                    'car_business_fleet.car_brand',
                    'car_business_fleet.model',
                    'car_business_fleet.edition',
                    'car_business_fleet.transmission',
                    'car_business_fleet.aircon',
                    'car_business_fleet.quantity',
                    'car_business_fleet.total_car',
                    'car_business_fleet.price',
                    'car_business_fleet.price_pay',
                    'car_business_fleet_photo.photo'
                ])
                ->get();

            foreach ($data as $key => $booking) {
                $id_car_business_fleet = $booking->id_car_business_fleet;
                $car_review = CarReview::leftJoin('car_booking', function ($join) use ($id_car_business_fleet) {
                    $join->on('car_booking.id_car_booking', '=', 'car_review.id_car_booking')
                        ->where('car_booking.id_car_business_fleet', $id_car_business_fleet);
                })->avg('car_review.star');

                $car_company = CarBusinessFleet::leftJoin('car_business_company_details', 'car_business_company_details.id_car_business', '=', 'car_business_fleet.id_car_business')
                    ->leftJoin('car_business', 'car_business_fleet.id_car_business', '=', 'car_business.id_car_business')
                    ->select(['car_business_company_details.company_name', 'car_business.profile_photo as profile_icon'])
                    ->where('car_business_fleet.id_car_business_fleet', $booking->id_car_business_fleet)
                    ->first();

                $data[$key]['car_company'] = [
                    'name' => optional($car_company)->company_name,
                    'profile_icon' => optional($car_company)->profile_icon && strpos($car_company->profile_icon, 'http') === 0
                        ? $car_company->profile_icon
                        : ($car_company->profile_icon !== null ? Storage::disk('public')->url($car_company->profile_icon) : null),
                    'rating' => round($car_review, 2),
                ];

                $car_facilities = CarBusinessFleetFacilities::where('car_business_fleet_facilities.id_car_business_fleet', $id_car_business_fleet)
                    ->leftJoin('car_facilities', 'car_business_fleet_facilities.id_car_facilities', '=', 'car_facilities.id_car_facilities')
                    ->where('car_business_fleet_facilities.soft_delete', 0)
                    ->orderBy('car_business_fleet_facilities.id_fleet_facilities', 'ASC')
                    ->select([
                        'car_business_fleet_facilities.status',
                        'car_business_fleet_facilities.amount',
                        'car_facilities.name_facility',
                    ])
                    ->get();

                $data[$key]['car_facilities'] = $car_facilities;
                $data[$key]->photo = $data[$key]->photo && strpos($data[$key]->photo, 'http') === 0
                    ? $data[$key]->photo
                    : ($data[$key]->photo !== null ? Storage::disk('public')->url($data[$key]->photo) : null);
            }
        } else {
            $now = Carbon::now();

            $data = CarBooking::where(function ($q) use ($id_car_booking, $id_customer, $payment_intent) {
                $id_car_booking && $q->where('id_car_booking', $id_car_booking);
                $id_customer && $q->where('id_customer', $id_customer);
                $payment_intent && $q->where('car_booking.payment_intant', $payment_intent);
            })
                ->rightjoin('car_business_fleet', function ($join) use ($id_car_business) {
                    $join->on('car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet');
                })
                ->leftJoin('car_business_fleet_photo', 'car_booking.id_car_business_fleet', '=', 'car_business_fleet_photo.id_car_business_fleet')
                ->rightjoin('car_business', function ($join) use ($id_car_business) {
                    $join->on('car_business.id_car_business', '=', 'car_business_fleet.id_car_business');
                    $id_car_business && $join->where('car_business.id_car_business', $id_car_business);
                })
                ->where('car_booking.dropoff_date_time', '<=', $now->copy()->toDateTimeString())
                ->where('car_booking.soft_delete', 0)
                ->with(['CarReview'])
                ->groupBy('car_booking.id_car_booking')
                ->orderBy('car_booking.id_car_booking', $sort)
                ->select([
                    'car_booking.id_car_booking',
                    'car_booking.id_customer',
                    'car_booking.id_car_business_fleet',
                    'car_booking.title',
                    'car_booking.fullname',
                    'car_booking.country',
                    'car_booking.phone',
                    'car_booking.email',
                    'car_booking.passenger_title',
                    'car_booking.passenger_firstname',
                    'car_booking.passenger_lastname',
                    'car_booking.passenger_nationality',
                    'car_booking.passenger_datebirth',
                    'car_booking.passenger_passport',
                    'car_booking.passenger_issued_date',
                    'car_booking.passenger_issueing_country',
                    'car_booking.passenger_expiry_date',
                    'car_booking.insurance',
                    'car_booking.smoking',
                    'car_booking.personal_request',
                    'car_booking.pickup',
                    'car_booking.dropoff',
                    'car_booking.pickup_date_time',
                    'car_booking.dropoff_date_time',
                    'car_booking.total_day_for_rent',
                    'car_booking.total_price',
                    'car_booking.status',
                    'car_booking.reservation_status',
                    'car_booking.note',
                    'car_booking.payment_intent',
                    'car_booking.created_at',
                    'car_business_fleet.fuel_type',
                    'car_business_fleet.car_brand',
                    'car_business_fleet.model',
                    'car_business_fleet.edition',
                    'car_business_fleet.transmission',
                    'car_business_fleet.aircon',
                    'car_business_fleet.quantity',
                    'car_business_fleet.total_car',
                    'car_business_fleet.price',
                    'car_business_fleet.price_pay',
                    'car_business_fleet_photo.photo'
                ])
                ->get();

            foreach ($data as $key => $booking) {
                $id_car_business_fleet = $booking->id_car_business_fleet;
                $car_review = CarReview::leftJoin('car_booking', function ($join) use ($id_car_business_fleet) {
                    $join->on('car_booking.id_car_booking', '=', 'car_review.id_car_booking')
                        ->where('car_booking.id_car_business_fleet', $id_car_business_fleet);
                })->avg('car_review.star');

                $car_company = CarBusinessFleet::leftJoin('car_business_company_details', 'car_business_company_details.id_car_business', '=', 'car_business_fleet.id_car_business')
                    ->leftJoin('car_business', 'car_business_fleet.id_car_business', '=', 'car_business.id_car_business')
                    ->select(['car_business_company_details.company_name', 'car_business.profile_photo as profile_icon'])
                    ->where('car_business_fleet.id_car_business_fleet', $booking->id_car_business_fleet)
                    ->first();

                $data[$key]['car_company'] = [
                    'name' => optional($car_company)->company_name,
                    'profile_icon' => optional($car_company)->profile_icon && strpos($car_company->profile_icon, 'http') === 0
                        ? $car_company->profile_icon
                        : ($car_company->profile_icon !== null ? Storage::disk('public')->url($car_company->profile_icon) : null),
                    'rating' => round($car_review, 2),
                ];

                $car_facilities = CarBusinessFleetFacilities::where('car_business_fleet_facilities.id_car_business_fleet', $id_car_business_fleet)
                    ->leftJoin('car_facilities', 'car_business_fleet_facilities.id_car_facilities', '=', 'car_facilities.id_car_facilities')
                    ->where('car_business_fleet_facilities.soft_delete', 0)
                    ->orderBy('car_business_fleet_facilities.id_fleet_facilities', 'ASC')
                    ->select([
                        'car_business_fleet_facilities.status',
                        'car_business_fleet_facilities.amount',
                        'car_facilities.name_facility',
                    ])
                    ->get();

                $data[$key]['car_facilities'] = $car_facilities;
                $data[$key]->photo = $data[$key]->photo && strpos($data[$key]->photo, 'http') === 0
                    ? $data[$key]->photo
                    : ($data[$key]->photo !== null ? Storage::disk('public')->url($data[$key]->photo) : null);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/add-booking",
     *      operationId="addBookingCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Add booking of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - id_car_business_fleet is <b>required</b>
                    <br> - pickup_date_time is <b>required</b>
                    <br> - dropoff_date_time is <b>required</b>
                    <br> - title is <b>required</b>
                    <br> - fullname is <b>required</b>
                    <br> - country is <b>required</b>
                    <br> - phone is <b>required</b>
                    <br> - email is <b>required</b>
                    <br> - insurance (1 = Yes, 0 = No)
                    <br> - smoking (1 = Smoking, 0 = Non-smoking)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="pickup_date_time", type="string", example="2023-03-01 09:00"),
     *              @OA\Property(property="dropoff_date_time", type="string", example="2023-03-04 15:00"),
     *              @OA\Property(property="title", type="string", example="Solikin Title"),
     *              @OA\Property(property="fullname", type="string", example="Solikin Al Nasr"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="phone", type="string", example="+123456789"),
     *              @OA\Property(property="email", type="string", example="solikin@mail.co"),
     *              @OA\Property(property="passenger_title", type="string", example="Solikin Title"),
     *              @OA\Property(property="passenger_firstname", type="string", example="Solikin"),
     *              @OA\Property(property="passenger_lastname", type="string", example="Nasr"),
     *              @OA\Property(property="passenger_nationality", type="string", example="Saudis"),
     *              @OA\Property(property="passenger_datebirth", type="string", example="1997-01-10"),
     *              @OA\Property(property="passenger_passport", type="string", example="771IDN8123889123"),
     *              @OA\Property(property="passenger_issued_date", type="string", example="2022-10-10"),
     *              @OA\Property(property="passenger_issueing_country", type="string", example="Indonesia"),
     *              @OA\Property(property="passenger_expiry_date", type="string", example="2024-10-09"),
     *              @OA\Property(property="insurance", type="int", example="0"),
     *              @OA\Property(property="smoking", type="int", example="0"),
     *              @OA\Property(property="personal_request", type="string", example="Special request example"),
     *          ),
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
    public function addBooking(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'id_car_business_fleet',
            'pickup_date_time',
            'dropoff_date_time',
            'title',
            'fullname',
            'country',
            'phone',
            'email',
            'passenger_title',
            'passenger_firstname',
            'passenger_lastname',
            'passenger_nationality',
            'passenger_datebirth',
            'passenger_passport',
            'passenger_issued_date',
            'passenger_issueing_country',
            'passenger_expiry_date',
            'insurance',
            'smoking',
            'personal_request'
        ]);

        $id_customer = $requestData['id_customer'];
        $id_car_business_fleet = $requestData['id_car_business_fleet'];
        $pickup_date_time = $requestData['pickup_date_time'];
        $dropoff_date_time = $requestData['dropoff_date_time'];
        $title = $requestData['title'];
        $fullname = $requestData['fullname'];
        $country = $requestData['country'];
        $phone = $requestData['phone'];
        $email = $requestData['email'];
        $passenger_title = $requestData['passenger_title'];
        $passenger_firstname = $requestData['passenger_firstname'];
        $passenger_lastname = $requestData['passenger_lastname'];
        $passenger_nationality = $requestData['passenger_nationality'];
        $passenger_datebirth = $requestData['passenger_datebirth'];
        $passenger_passport = $requestData['passenger_passport'] ?? null;
        $passenger_issued_date = $requestData['passenger_issued_date'] ?? null;
        $passenger_issueing_country = $requestData['passenger_issueing_country'] ?? null;
        $passenger_expiry_date = $requestData['passenger_expiry_date'] ?? null;
        $insurance = $requestData['insurance'];
        $smoking = $requestData['smoking'];
        $personal_request = $requestData['personal_request'];

        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Data customer not found.', 400, false);
        $car_business_fleet = CarBusinessFleet::leftjoin('car_business_location', 'car_business_location.id_car_business', '=', 'car_business_fleet.id_car_business')
            ->where('car_business_fleet.soft_delete', 0)
            ->where('car_business_fleet.id_car_business_fleet', $id_car_business_fleet)
            ->select([
                'car_business_fleet.id_car_business_fleet',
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
                'car_business_location.address_line',
                'car_business_location.city',
                'car_business_location.region',
            ])
            ->first();
        if (!$car_business_fleet) return ResultHelpers::errors('Data car fleet not found.', 400, false);

        if (!$pickup_date_time) return ResultHelpers::errors('Pickup date time is required.', 400, false);
        if (!$dropoff_date_time) return ResultHelpers::errors('Dropoff date time is required.', 400, false);
        if (!$title) return ResultHelpers::errors('Title is required.', 400, false);
        if (!$fullname) return ResultHelpers::errors('Fullname is required.', 400, false);
        if (!$country) return ResultHelpers::errors('Country is required.', 400, false);
        if (!$phone) return ResultHelpers::errors('Phone is required.', 400, false);
        if (!$email) return ResultHelpers::errors('Email is required.', 400, false);

        $carbon_pickup = Carbon::parse($pickup_date_time);
        $carbon_dropoff = Carbon::parse($dropoff_date_time);

        $diff_day = $carbon_pickup->diffInDays($carbon_dropoff);
        if ($diff_day == 0) $diff_day = 1;

        $total_price = $diff_day * $car_business_fleet->price;
        if ($insurance == 1) $total_price += 40;

        $data = new CarBooking();
        $data->id_customer = $id_customer;
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->title = $title;
        $data->fullname = $fullname;
        $data->country = $country;
        $data->phone = $phone;
        $data->email = $email;
        $data->passenger_title = $passenger_title;
        $data->passenger_firstname = $passenger_firstname;
        $data->passenger_lastname = $passenger_lastname;
        $data->passenger_nationality = $passenger_nationality;
        $data->passenger_datebirth = $passenger_datebirth;
        $data->passenger_passport = $passenger_passport;
        $data->passenger_issued_date = $passenger_issued_date;
        $data->passenger_issueing_country = $passenger_issueing_country;
        $data->passenger_expiry_date = $passenger_expiry_date;
        $data->insurance = $insurance;
        $data->smoking = $smoking;
        $data->personal_request = $personal_request;

        $data->pickup = $car_business_fleet->address_line;
        $data->dropoff = $car_business_fleet->address_line;
        $data->pickup_date_time = $carbon_pickup->copy()->toDateTimeString();
        $data->dropoff_date_time = $carbon_dropoff->copy()->toDateTimeString();
        $data->total_day_for_rent = $diff_day;
        $data->total_price = $total_price;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/update-booking-details",
     *      operationId="updateBookingDetailsCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Update booking details of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="title", type="string", example="Solikin Title"),
     *              @OA\Property(property="fullname", type="string", example="Solikin Al Nasr"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="phone", type="string", example="+123456789"),
     *              @OA\Property(property="email", type="string", example="solikin@mail.co"),
     *              @OA\Property(property="passenger_title", type="string", example="Solikin Title"),
     *              @OA\Property(property="passenger_firstname", type="string", example="Solikin"),
     *              @OA\Property(property="passenger_lastname", type="string", example="Nasr"),
     *              @OA\Property(property="passenger_nationality", type="string", example="Saudis"),
     *              @OA\Property(property="passenger_datebirth", type="string", example="1997-01-10"),
     *              @OA\Property(property="passenger_passport", type="string", example="771IDN8123889123"),
     *              @OA\Property(property="passenger_issued_date", type="string", example="2022-10-10"),
     *              @OA\Property(property="passenger_issueing_country", type="string", example="Indonesia"),
     *              @OA\Property(property="passenger_expiry_date", type="string", example="2024-10-09"),
     *              @OA\Property(property="personal_request", type="string", example="Special request example"),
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
    public function updateBookingDetails(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'title',
            'fullname',
            'country',
            'phone',
            'email',
            'passenger_title',
            'passenger_firstname',
            'passenger_lastname',
            'passenger_nationality',
            'passenger_datebirth',
            'passenger_passport',
            'passenger_issued_date',
            'passenger_issueing_country',
            'passenger_expiry_date',
            'personal_request',
        ]);

        $id_car_booking = $requestData['id_car_booking'];
        $title = $requestData['title'];
        $fullname = $requestData['fullname'];
        $country = $requestData['country'];
        $phone = $requestData['phone'];
        $email = $requestData['email'];
        $passenger_title = $requestData['passenger_title'];
        $passenger_firstname = $requestData['passenger_firstname'];
        $passenger_lastname = $requestData['passenger_lastname'];
        $passenger_nationality = $requestData['passenger_nationality'];
        $passenger_datebirth = $requestData['passenger_datebirth'];
        $passenger_passport = $requestData['passenger_passport'];
        $passenger_issued_date = $requestData['passenger_issued_date'];
        $passenger_issueing_country = $requestData['passenger_issueing_country'];
        $passenger_expiry_date = $requestData['passenger_expiry_date'];
        $personal_request = $requestData['personal_request'];

        $data = CarBooking::find($id_car_booking);
        if (!$data) return ResultHelpers::errors('Data booking not found.', 400, false);

        $id_car_booking && $data->id_car_booking = $id_car_booking;
        $title && $data->title = $title;
        $fullname && $data->fullname = $fullname;
        $country && $data->country = $country;
        $phone && $data->phone = $phone;
        $email && $data->email = $email;
        $passenger_title && $data->passenger_title = $passenger_title;
        $passenger_firstname && $data->passenger_firstname = $passenger_firstname;
        $passenger_lastname && $data->passenger_lastname = $passenger_lastname;
        $passenger_nationality && $data->passenger_nationality = $passenger_nationality;
        $passenger_datebirth && $data->passenger_datebirth = $passenger_datebirth;
        $passenger_passport && $data->passenger_passport = $passenger_passport;
        $passenger_issued_date && $data->passenger_issued_date = $passenger_issued_date;
        $passenger_issueing_country && $data->passenger_issueing_country = $passenger_issueing_country;
        $passenger_expiry_date && $data->passenger_expiry_date = $passenger_expiry_date;
        $personal_request && $data->personal_request = $personal_request;

        $data->save();

        return ResultHelpers::success('Car booking updated successfully.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/add-payment",
     *      operationId="addPaymentCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Add payment of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="card_name", type="string", example="Solikin"),
     *              @OA\Property(property="card_number", type="string", example="8823994311925543"),
     *              @OA\Property(property="card_type", type="string", example="Visa"),
     *              @OA\Property(property="expired_date", type="string", example="10/25"),
     *              @OA\Property(property="cvv", type="string", example="122"),
     *              @OA\Property(property="payment_intent", type="string", example="11223344"),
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
    public function addPayment(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'card_name',
            'card_number',
            'card_type',
            'expired_date',
            'cvv',
            'payment_intent'
        ]);

        $id_car_booking = $requestData['id_car_booking'];
        $card_name = $requestData['card_name'] ?? null;
        $card_number = $requestData['card_number'] ?? null;
        $card_type = $requestData['card_type'] ?? null;
        $expired_date = $requestData['expired_date'] ?? null;
        $cvv = $requestData['cvv'] ?? null;
        $payment_intent = $requestData['payment_intent'] ?? null;

        $car_booking = CarBooking::find($id_car_booking);
        if (!$car_booking) return ResultHelpers::errors('Data booking not found.', 400, false);

        $data = CarBookingPayment::where('id_car_booking', $id_car_booking)
            ->first();
        if (!$data) $data = new CarBookingPayment();

        $id_car_booking && $data->id_car_booking = $id_car_booking;
        $card_name && $data->card_name = $card_name;
        $card_number && $data->card_number = $card_number;
        $card_type && $data->card_type = $card_type;
        $expired_date && $data->expired_date = $expired_date;
        $cvv && $data->cvv = $cvv;

        $data->save();

        if ($car_booking->status < 1) {
            $car_booking->status = 1;
            $car_booking->save();
        }

        if ($car_booking) {

            $car_booking->payment_intent = $payment_intent;
            if ($car_booking->status < 1) {
                $car_booking->status = 1;
            }

            $car_booking->save();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/confirm",
     *      operationId="confirmCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Confirm booking of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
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
    public function confirm(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
        ]);

        $id_car_booking = $requestData['id_car_booking'];

        $data = CarBooking::find($id_car_booking);
        if (!$data) return ResultHelpers::errors('Data booking not found.', 400, false);

        $data->status = 2;
        $data->save();

        return ResultHelpers::success('Data car booking was confirmed', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/cancel",
     *      operationId="cancelCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Cancel booking of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="note", type="string", example="Aant to change to a bigger car."),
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
    public function cancel(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'note',
        ]);

        $id_car_booking = $requestData['id_car_booking'];
        $note = $requestData['note'];

        $data = CarBooking::find($id_car_booking);
        if (!$data) return ResultHelpers::errors('Data booking not found.', 400, false);

        $data->status = 4;
        $data->note = $note;
        $data->save();

        return ResultHelpers::success('Data car booking was cancelled', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/reschedule",
     *      operationId="rescheduleCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="Add booking of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is <b>required</b>
                    <br> - <b>total rental days must be the same as the previous booking</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="pickup_date_time", type="string", example="2023-03-01 09:00"),
     *              @OA\Property(property="dropoff_date_time", type="string", example="2023-03-04 15:00"),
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
    public function reschedule(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'pickup_date_time',
            'dropoff_date_time',
        ]);

        $id_car_booking = $requestData['id_car_booking'];
        $pickup_date_time = $requestData['pickup_date_time'];
        $dropoff_date_time = $requestData['dropoff_date_time'];

        if (!$id_car_booking) return ResultHelpers::errors('ID car booking is required.', 400, false);
        if (!$pickup_date_time) return ResultHelpers::errors('Pickup date time is required.', 400, false);
        if (!$dropoff_date_time) return ResultHelpers::errors('Dropoff date time is required.', 400, false);

        $data = CarBooking::find($id_car_booking);
        if (!$data) return ResultHelpers::errors('Data booking not found.', 400, false);

        $carbon_pickup = Carbon::parse($pickup_date_time);
        $carbon_dropoff = Carbon::parse($dropoff_date_time);

        $diff_day = $carbon_pickup->diffInDays($carbon_dropoff);
        if ($diff_day == 0) $diff_day = 1;

        if ($data->total_day_for_rent == $diff_day) {
            $data->pickup_date_time = $carbon_pickup->copy()->toDateTimeString();
            $data->dropoff_date_time = $carbon_dropoff->copy()->toDateTimeString();
            $data->save();

            return ResultHelpers::success($data, 200, true);
        } else {
            return ResultHelpers::errors('Total rental days must be the same as the previous booking!', 400, false);
        }
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-booking/mark-as",
     *      operationId="markAsCarBusinessBooking",
     *      tags={"Car Business Booking"},
     *      summary="mark as picked up / dropoffed of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="pickup_date_time", type="int", example="2023-03-01 09:00:00"),
     *              @OA\Property(property="dropoff_date_time", type="int", example="2023-03-04 09:00:00"),
     *              @OA\Property(property="status", type="int", example="1"),
     *              @OA\Property(property="reservation_status", type="int", example="1"),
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

    public function markAs(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'pickup_date_time',
            'dropoff_date_time',
            'status',
            'reservation_status'
        ]);

        $id_car_booking = $requestData['id_car_booking'] ?? null;
        $pickup_date_time = $requestData['pickup_date_time'] ?? null;
        $dropoff_date_time = $requestData['dropoff_date_time'] ?? null;
        $status = $requestData['status'] ?? null;
        $reservation_status = $requestData['reservation_status'] ?? null;

        if (!$id_car_booking) return ResultHelpers::errors('id_car_booking is required', 400, false);

        $carBooking = CarBooking::find($id_car_booking);

        if (!$carBooking) return ResultHelpers::errors('car booking not found', 400, false);

        $pickup_date_time && $carBooking->pickup_date_time = $pickup_date_time;
        $dropoff_date_time && $carBooking->dropoff_date_time = $dropoff_date_time;
        $status && $carBooking->status = $status;
        $status && $carBooking->reservation_status = $reservation_status;
        $carBooking->save();

        return ResultHelpers::success($carBooking, 200, true);
    }
}
