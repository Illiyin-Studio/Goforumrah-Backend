<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Http;

use App\Models\Hotel;
use App\Models\HotelCategory;
use App\Models\HotelBusiness;
use App\Models\HotelAmenities;
use App\Models\HotelFacilities;
use App\Models\HotelPolicies;
use App\Models\HotelPhoto;
use App\Models\HotelLayout;
use App\Models\HotelBed;
use App\Models\HotelBooking;
use App\Models\HotelAvailability;
use App\Models\HotelReview;
use App\Models\HotelTermsPayment;

use App\Imports\HotelsImport;
use App\Models\HotelLayoutPhoto;
use App\Models\PriceCalculation;

class HotelController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/store",
     *      operationId="storeHotel",
     *      tags={"Hotel"},
     *      summary="Store new or update hotel",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel object for create new data Hotel <b>or</b>
                    <br> - Fill in the id_hotel object for update data Hotel
                    <br> - Empty object if you don't want to change data
                    <br> - id_hotel_business is get from Hotel Business Account <b>(required for new data)</b>
                    <br> - id_hotel_category is get from Hotel Category <b>(required for new data)</b>
                    <br> - type_hotel (1 = One Hotel, 2 = Multiple Hotel)
                    <br> - multiple_hotel (0 = No, 1 = Yes) for <b>''do you own multiple hotels?''</b>
                    <br> - draft (0 = Active, 1 = Drafted)
                    <br> - featured_status (0 = unfeatured, 1 = featured)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="id_hotel_category", type="int", example="1"),
     *              @OA\Property(property="type_hotel", type="int", example="1"),
     *              @OA\Property(property="property_name", type="string", example="Sheraton Makkah Jabal Al Kaaba Hotel"),
     *              @OA\Property(property="description", type="string", example="Description hotel"),
     *              @OA\Property(property="star_rating", type="double", example="4.5"),
     *              @OA\Property(property="contact_name", type="string", example="Tiffany Watt Smith"),
     *              @OA\Property(property="phone", type="string", example="+123456789"),
     *              @OA\Property(property="alternative_phone", type="string", example=null),
     *              @OA\Property(property="multiple_hotel", type="int", example="0"),
     *              @OA\Property(property="street_address", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Al-Hawiyah, Saudi Arabia"),
     *              @OA\Property(property="street_address2", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Al-Hawiyah, Saudi Arabia"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="city", type="string", example="Al-Hawiyah"),
     *              @OA\Property(property="postcode", type="string", example="15121"),
     *              @OA\Property(property="draft", type="int", example="0"),
     *              @OA\Property(property="featured_status", type="int", example="0"),
     *              @OA\Property(property="soft_delete", type="int", example="0"),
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
    public function store(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business',
            'id_hotel_category',
            'type_hotel',
            'property_name',
            'description',
            'star_rating',
            'contact_name',
            'phone',
            'alternative_phone',
            'multiple_hotel',
            'street_address',
            'street_address2',
            'country',
            'city',
            'postcode',
            'draft',
            'featured_status',
            'soft_delete',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $id_hotel_category = $requestData['id_hotel_category'] ?? null;
        $type_hotel = $requestData['type_hotel'] ?? null;
        $property_name = $requestData['property_name'] ?? null;
        $description = $requestData['description'] ?? null;
        $star_rating = $requestData['star_rating'] ?? null;
        $contact_name = $requestData['contact_name'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $alternative_phone = $requestData['alternative_phone'] ?? null;
        $multiple_hotel = $requestData['multiple_hotel'] ?? null;
        $street_address = $requestData['street_address'] ?? null;
        $street_address2 = $requestData['street_address2'] ?? null;
        $country = $requestData['country'] ?? null;
        $city = $requestData['city'] ?? null;
        $postcode = $requestData['postcode'] ?? null;
        $draft = $requestData['draft'] ?? null;
        $featured_status = $requestData['featured_status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_hotel != null) {
            $data = Hotel::find($id_hotel);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            $data = new Hotel();
        }

        $id_hotel_business && $data->id_hotel_business = $id_hotel_business;
        $id_hotel_category && $data->id_hotel_category = $id_hotel_category;
        $type_hotel && $data->type_hotel = $type_hotel;
        $property_name && $data->property_name = $property_name;
        $description && $data->description = $description;
        $star_rating && $data->star_rating = $star_rating;
        $contact_name && $data->contact_name = $contact_name;
        $phone && $data->phone = $phone;
        $alternative_phone && $data->alternative_phone = $alternative_phone;
        $multiple_hotel && $data->multiple_hotel = $multiple_hotel;
        $street_address && $data->street_address = $street_address;
        $street_address2 && $data->street_address2 = $street_address2;
        $country && $data->country = $country;
        $city && $data->city = $city;
        $postcode && $data->postcode = $postcode;
        $draft && $data->draft = $draft;
        $featured_status !== null && $data->featured_status = $featured_status;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/status",
     *      operationId="statusHotel",
     *      tags={"Hotel"},
     *      summary="Update status hotel",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = Need review, 1 = Getting Access, 2 = Getting Online (Approved), 3 = Rejected)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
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
    public function status(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'status',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $status = $requestData['status'] ?? null;

        if (!$status) return ResultHelpers::errors('Status is required.', 400, false);

        $data = Hotel::find($id_hotel);
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        $status && $data->status = $status;
        $data->save();

        return ResultHelpers::success('Success update data', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/show",
     *      operationId="showHotel",
     *      tags={"Hotel"},
     *      summary="Show list of hotel property",
     *      description="Returns hotel property data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used
                    <br> - benefits is <b>array datatype</b>
                    <br> - room_facilities is <b>array datatype</b>
                    <br> - sort (1: Recommended, 2: lowest_price, 3: highest_price, 4: rating, 5: hotel_star) default = 1
                    <br> - limit is for set limit retrive data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="autocomplete", type="string", example="Makkah"),
     *              @OA\Property(property="city", type="string", example="Al-Hawiyah"),
     *              @OA\Property(property="check_in", type="string", example="2023-03-11"),
     *              @OA\Property(property="check_out", type="string", example="2023-03-12"),
     *              @OA\Property(property="number_of_person", type="int", example="3"),
     *              @OA\Property(property="price_range", type="string", example="100-1000"),
     *              @OA\Property(
     *                  property="star_rating",
     *                  type="array",
     *                  example={"4.5","5"},
     *                  @OA\Items(type="double"),
     *              ),
     *              @OA\Property(
     *                  property="review_rating",
     *                  type="array",
     *                  example={"4.5","5"},
     *                  @OA\Items(type="double"),
     *              ),
     *              @OA\Property(
     *                  property="region",
     *                  type="array",
     *                  example={"Saudi Arabia","Yordania"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(
     *                  property="benefits",
     *                  type="array",
     *                  example={"Breakfast","Free Cancellation"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(
     *                  property="room_facilities",
     *                  type="array",
     *                  example={"Bathub"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(
     *                  property="property_type",
     *                  type="array",
     *                  example={"Hotel"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(property="sort", type="int", example="1"),
     *              @OA\Property(property="show_per_page", type="int", example="10"),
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
            'city',
            'check_in',
            'check_out',
            'number_of_person',
            'price_range',
            'star_rating',
            'review_rating',
            'region',
            'benefits',
            'room_facilities',
            'property_type',
            'sort',
            'show_per_page',
        ]);

        $autocomplete = $requestData['autocomplete'] ?? null;
        $city = $requestData['city'] ?? null;
        $check_in = $requestData['check_in'] ?? null;
        $check_out = $requestData['check_out'] ?? null;
        $number_of_person = $requestData['number_of_person'] ?? 1;
        $price_range = $requestData['price_range'] ?? null;
        $star_rating = $requestData['star_rating'] ?? null;
        $review_rating = $requestData['review_rating'] ?? null;
        $region = $requestData['region'] ?? null;
        $benefits = $requestData['benefits'] ?? null;
        $room_facilities = $requestData['room_facilities'] ?? null;
        $property_type = $requestData['property_type'] ?? null;
        $sort = $requestData['sort'] ?? 1;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $price_low = 0;
        $price_high = 0;
        if ($price_range) {
            $price_range = explode('-', $price_range);
            $price_low = $price_range[0];
            $price_high = $price_range[1];
        }

        if ($sort == 2) {
            $order_column = 'hotel_layout.price';
            $order_type = 'ASC';
        } else if ($sort == 3) {
            $order_column = 'hotel_layout.price';
            $order_type = 'DESC';
        } else if ($sort == 4) {
            $order_column = 'hotel_review.star';
            $order_type = 'DESC';
        } else if ($sort == 5) {
            $order_column = 'hotel.star_rating';
            $order_type = 'DESC';
        } else {
            $order_column = 'hotel.viewed';
            $order_type = 'DESC';
        }


        $data = Hotel::where(function ($q) use ($city, $property_type) {
            $city && $q->where('hotel.city', 'LIKE', '%' . $city . '%');

            if ($property_type) {
                foreach ($property_type as $key => $value) {
                    $q->orwhere('hotel.id_hotel_category', $value);
                }
            }
        })
            ->where(function ($q) use ($star_rating) {
                if ($star_rating) {
                    foreach ($star_rating as $key_rating => $sr) {
                        if ($sr) {
                            $math_rating = floor($sr);
                            if ($key_rating === 0 && $sr) {
                                $q->where('hotel.star_rating', '>=', $math_rating);
                                $q->where('hotel.star_rating', '<', (int)($math_rating + 1));
                            } else {
                                $q->orwhere(function ($q2) use ($math_rating) {
                                    $q2->where('hotel.star_rating', '>=', $math_rating);
                                    $q2->where('hotel.star_rating', '<', (int)($math_rating + 1));
                                });
                            }
                        }
                    }
                }
            })
            ->where(function ($q) use ($review_rating) {
                if ($review_rating) {
                    foreach ($review_rating as $key_rating => $sr) {
                        if ($sr) {
                            $math_rating = floor($sr);
                            if ($key_rating === 0 && $sr) {
                                $q->where('hotel_review.star', '>=', $math_rating);
                                $q->where('hotel_review.star', '<', (int)($math_rating + 1));
                            } else {
                                $q->orwhere(function ($q2) use ($math_rating) {
                                    $q2->where('hotel_review.star', '>=', $math_rating);
                                    $q2->where('hotel_review.star', '<', (int)($math_rating + 1));
                                });
                            }
                        }
                    }
                }
            })
            ->where(function ($q) use ($region) {
                if ($region) {
                    foreach ($region as $r) {
                        $r && $q->orWhere('hotel.country', 'LIKE', '%' . $r . '%');
                    }
                }
            })
            ->where(function ($q) use ($autocomplete) {
                $autocomplete && $q->where('hotel.property_name', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('hotel.street_address', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('hotel.street_address2', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('hotel.city', 'LIKE', '%' . $autocomplete . '%');
                $autocomplete && $q->orwhere('hotel.country', 'LIKE', '%' . $autocomplete . '%');
            })
            ->rightJoin('hotel_layout', function ($join) use ($price_range, $price_low, $price_high, $number_of_person) {
                $join->on('hotel_layout.id_hotel', '=', 'hotel.id_hotel')
                    ->orderBy('hotel_layout.price', 'ASC');

                if ($price_range) {
                    $join->where('hotel_layout.price', '>=', $price_low);
                    $join->where('hotel_layout.price', '<=', $price_high);
                }
                $number_of_person && $join->where('hotel_layout.guest_count', '>=', $number_of_person);
            })
            ->leftJoin('hotel_facilities', function ($join) use ($benefits, $room_facilities) {
                $join->on('hotel_facilities.id_hotel', '=', 'hotel.id_hotel');
                if ($benefits) {
                    $join->where('hotel_facilities.breakfast_price', '>', 0);
                }

                if ($room_facilities) {
                    foreach ($room_facilities as $key => $value) {
                        $join->orwhere('hotel_facilities.facilities', 'like', '%' . $value . '%');
                    }
                }
            })
            ->leftJoin('hotel_booking', function ($join) {
                $join->on('hotel_booking.id_hotel', '=', 'hotel.id_hotel');
                $join->leftJoin('hotel_review', 'hotel_review.id_hotel_booking', '=', 'hotel_booking.id_hotel_booking');
            })
            ->with(['HotelPhoto'])
            ->where('hotel.soft_delete', 0)
            ->select([
                'hotel.id_hotel',
                'hotel.hotel_id_bdc',
                'hotel.property_name',
                'hotel.description',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel_layout.room_name',
                'hotel_layout.room_type',
                'hotel_layout.price',
                'hotel_facilities.breakfast',
                'hotel_facilities.facilities',
                DB::raw('AVG(hotel_review.star) AS customer_rating')
            ])
            ->orderBy($order_column, $order_type)
            ->groupBy('hotel.id_hotel')
            ->paginate($show_per_page);

        $hotel_terms_payment = HotelTermsPayment::first();
        if (!$hotel_terms_payment) {
            $hotel_terms_payment = new HotelTermsPayment();
            $hotel_terms_payment->save();
        }
        $percent_price_hotel = round((100 - $hotel_terms_payment->discount_from_bookingdotcom) / 100, 2);

        $priceCalculation = PriceCalculation::where('soft_delete', 0)->first();

        foreach ($data as $key => $value) {
            if ($value->hotel_id_bdc) {
                try {
                    $response = Http::withHeaders([
                        'X-RapidAPI-Host' => env('RAPID_API_HOST'),
                        'X-RapidAPI-Key' => env('RAPID_API_KEY'),
                    ])->get('https://booking-com.p.rapidapi.com/v1/hotels/room-list?units=imperial&adults_number_by_rooms=' . $number_of_person . '&currency=USD&checkin_date=' . $check_in . '&hotel_id=' . $value->hotel_id_bdc . '&locale=en-gb&checkout_date=' . $check_out);

                    $result = json_decode($response->getBody());

                    if (count($result[0]->block)) {
                        if ($result[0]->block[0]->price_breakdown->all_inclusive_price != 0) {
                            $value['bookingdotcom_price'] = round($result[0]->block[0]->price_breakdown->all_inclusive_price, 2);
                        }
                    }
                } catch (\Throwable $th) {
                    // throw $th;
                    $value['bookingdotcom_price'] = null;
                }
            } else {
                $value['bookingdotcom_price'] = null;
            }
            $bookingComPrice = $value['bookingdotcom_price'] ?? null;

            // Represented as a percentage
            $wholesaleCost = $value->price ?? null;
            $commissionRate = $priceCalculation->commission_rate ?? null;
            $processingFeeRate = $priceCalculation->processing_fee_rate ?? null;
            $salesAndMarketingCostRate = $priceCalculation->sales_marketing_cost_rate ?? null;
            $profitMarginRate = $priceCalculation->profit_margin_rate ?? null;
            $sellingRateDiscount = $priceCalculation->selling_rate_discount ?? null;;

            $commission = $wholesaleCost   * ($commissionRate / 100);
            $processingFees =  $wholesaleCost * ($processingFeeRate / 100);
            $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
            $profitMargin = $wholesaleCost * ($profitMarginRate / 100);

            $otaSellingPrice = $bookingComPrice - ($sellingRateDiscount / 100 * $bookingComPrice);

            // Total price charged by OTA
            $totalPrice = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;
            if ($bookingComPrice == 0 || $bookingComPrice == null) {
                $finalPrice = $totalPrice;
            } else if ($bookingComPrice != 0 || $bookingComPrice != null) {
                $finalPrice = $otaSellingPrice;
            }
            $value['goforumrah_price'] = $value->price;
            $value['price'] = round($finalPrice, 2);
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/list-property",
     *      operationId="listPropertyHotel",
     *      tags={"Hotel"},
     *      summary="Show list of hotels",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_business is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="number", format="integer", example="1"),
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
    public function listProperty(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_business',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        $data = Hotel::where('soft_delete', 0)
            ->where('id_hotel_business', $id_hotel_business)
            ->select([
                'hotel.id_hotel',
                'hotel.property_name',
                'hotel.description',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
            ])
            ->with('HotelPhoto')
            ->orderBy('id_hotel', 'DESC')
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/showByStatus",
     *      operationId="showByStatusHotel",
     *      tags={"Hotel"},
     *      summary="Show list of hotels by status",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used
                    <br> - status (1 = Getting Access (Pending), 2 = Getting Online (Approved), 3 = Rejected)
                    <br> - limit for limit retrieve data (fill with -1 for unlimited retrieve data)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="int", example="1"),
     *              @OA\Property(property="limit", type="int", example="-1"),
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
    public function showByStatus(Request $request)
    {
        $requestData = $request->only([
            'status',
            'limit',
        ]);

        $status = $requestData['status'] ?? null;
        $limit = $requestData['limit'] ?? null;

        $data = Hotel::where(function ($q) use ($status) {
            if ($status == 1) {
                $q->where('hotel.status', '<=', $status);
            } else {
                $q->where('hotel.status', $status);
            }
        })
            ->with('HotelLayout')
            ->where('hotel.soft_delete', 0)
            ->select([
                'hotel.id_hotel',
                'hotel.property_name',
                'hotel.description',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel.created_at',
            ])
            ->limit($limit)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/detail",
     *      operationId="detailHotel",
     *      tags={"Hotel"},
     *      summary="Show detail hotel",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="adult_count", type="int", example="2"),
     *              @OA\Property(property="children_count", type="int", example="3"),
     *              @OA\Property(property="check_in", type="string", example="2023-03-11"),
     *              @OA\Property(property="check_out", type="string", example="2023-03-12"),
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
    public function detail(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'adult_count',
            'children_count',
            'check_in',
            'check_out',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $adult_count = $requestData['adult_count'] ?? 1;
        $children_count = $requestData['children_count'] ?? 0;
        $check_in = $requestData['check_in'] ?? null;
        $check_out = $requestData['check_out'] ?? null;

        $guest_count = $adult_count + $children_count;

        $payload['id_hotel'] = $id_hotel;
        $payload['adult_count'] = $adult_count;
        $payload['children_count'] = $children_count;
        $payload['check_in'] = $check_in;
        $payload['check_out'] = $check_out;
        $number_of_person = $adult_count + $children_count;

        $data = Hotel::rightJoin('hotel_category', function ($join) {
            $join->on('hotel_category.id_hotel_category', '=', 'hotel.id_hotel_category');
        })
            ->rightJoin('hotel_layout', function ($join) use ($number_of_person) {
                $join->on('hotel_layout.id_hotel', '=', 'hotel.id_hotel')->orderBy('hotel_layout.price', 'ASC');
                $number_of_person && $join->where('hotel_layout.guest_count', '>=', $number_of_person);
            })
            ->where('hotel.soft_delete', 0)
            ->where('hotel_layout.soft_delete', 0)
            ->where('hotel.id_hotel', $id_hotel)
            ->select([
                'hotel.id_hotel',
                'hotel.hotel_id_bdc',
                'hotel.property_name',
                'hotel.description',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel_category.name as property_type',
                'hotel_layout.price',
            ])
            ->orderBy('hotel_layout.price', 'ASC')
            ->first();

        $priceCalculation = PriceCalculation::where('soft_delete', 0)->first();
        if ($data->hotel_id_bdc) {
            $number_of_person = $adult_count + $children_count;
            try {
                $response = Http::withHeaders([
                    'X-RapidAPI-Host' => env('RAPID_API_HOST'),
                    'X-RapidAPI-Key' => env('RAPID_API_KEY'),
                ])->get('https://booking-com.p.rapidapi.com/v1/hotels/room-list?units=imperial&adults_number_by_rooms=' . $number_of_person . '&currency=USD&checkin_date=' . $check_in . '&hotel_id=' . $data->hotel_id_bdc . '&locale=en-gb&checkout_date=' . $check_out);

                $result = json_decode($response->getBody());

                if (count($result[0]->block)) {
                    if ($result[0]->block[0]->price_breakdown->all_inclusive_price != 0) {
                        $data['bookingdotcom_price'] = round($result[0]->block[0]->price_breakdown->all_inclusive_price, 2);
                    }
                }
                $hotel_rooms =  $result[0]->rooms;
                $hotel_rooms_block =  $result[0]->block;

                //get room type list
                try {
                    $response = Http::withHeaders([
                        'X-RapidAPI-Host' => env('RAPID_API_HOST'),
                        'X-RapidAPI-Key' => env('RAPID_API_KEY'),
                    ])->get('https://booking-com.p.rapidapi.com/v1/static/room-types');

                    $room_type_list = json_decode($response->getBody());
                } catch (\Throwable $th) {
                    // throw $th;
                    $room_type_list = null;
                }

                //replace hotel data with booking com dataX
                foreach ($hotel_rooms as $key => $room) {
                    foreach ($hotel_rooms_block as $block) {
                        if ($block->room_id == $key) {
                            $hotel_layout = HotelLayout::where('room_name', $block->name_without_policy)->where('id_hotel', $id_hotel)->first();

                            if (!$hotel_layout) {
                                $hotel_layout = new HotelLayout();
                            }
                            $hotel_layout->id_hotel = $id_hotel;
                            $hotel_layout->room_name = $block->name_without_policy;
                            $hotel_layout->room_type = $room_type_list->result[$block->roomtype_id - 1]->name;
                            $hotel_layout->number_of_room = $block->room_count;
                            $hotel_layout->guest_count = $block->nr_adults + $block->nr_children;
                            $room_size = 0;
                            foreach ($block->bh_room_highlights as $highlight) {
                                foreach ($highlight->icon_list as $icon) {
                                    if ($icon->icon == "room_size") {
                                        $room_size = $highlight->name;
                                        break 2;
                                    }
                                }
                            }
                            $hotel_layout->room_size = $room_size;
                            $hotel_layout->price = $block->price_breakdown->all_inclusive_price != 0 && $block->price_breakdown->all_inclusive_price;
                            $hotel_layout->soft_delete = 0;
                            $hotel_layout->save();

                            foreach ($room->bed_configurations[0]->bed_types as $bed) {

                                $hotel_bed = HotelBed::where('bed_type', $bed->name)
                                    ->where('id_hotel_layout', $hotel_layout->id_hotel_layout)
                                    ->first();
                                if (!$hotel_bed) {
                                    $hotel_bed = new HotelBed();
                                }
                                $hotel_bed->id_hotel_layout = $hotel_layout->id_hotel_layout;
                                $hotel_bed->bed_type = $bed->name;
                                $hotel_bed->amount = $bed->count;
                                $hotel_bed->soft_delete = 0;
                                $hotel_bed->save();
                            }

                            foreach ($room->facilities as $facility) {
                                $hotel_amenity = HotelAmenities::where('amenities_name', $facility->name)->where('id_hotel_layout', $hotel_layout->id_hotel_layout)->first();
                                if (!$hotel_amenity) {
                                    $hotel_amenity = new HotelAmenities();
                                }
                                $hotel_amenity->id_hotel = $id_hotel;
                                $hotel_amenity->extra_bed = 0;
                                $hotel_amenity->amenities_name = $facility->name;
                                $hotel_amenity->id_hotel_layout = $hotel_layout->id_hotel_layout;
                                $hotel_amenity->soft_delete = 0;
                                $hotel_amenity->save();
                            }

                            foreach ($room->photos as $photo) {
                                $hotel_layout_photo = HotelLayoutPhoto::where('id_hotel_layout', $hotel_layout->id_hotel_layout)
                                    ->where('photo', $photo->url_original)
                                    ->first();
                                if (!$hotel_layout_photo) {
                                    $hotel_layout_photo = new HotelLayoutPhoto();
                                }
                                $hotel_layout_photo->id_hotel_layout = $hotel_layout->id_hotel_layout;
                                $hotel_layout_photo->photo = $photo->url_original;
                                $hotel_layout_photo->save();
                            }
                        }
                    }
                }
            } catch (\Throwable $th) {
                // throw $th;
                $data['bookingdotcom_price'] = null;
            }
        } else {
            $data['bookingdotcom_price'] = null;
        }


        $bookingComPrice = $data['bookingdotcom_price'] ?? null;

        // Represented as a percentage
        $wholesaleCost = $data->price ?? null;
        $commissionRate = $priceCalculation->commission_rate ?? null;
        $processingFeeRate = $priceCalculation->processing_fee_rate ?? null;
        $salesAndMarketingCostRate = $priceCalculation->sales_marketing_cost_rate ?? null;
        $profitMarginRate = $priceCalculation->profit_margin_rate ?? null;
        $sellingRateDiscount = $priceCalculation->selling_rate_discount ?? null;;

        $commission = $wholesaleCost   * ($commissionRate / 100);
        $processingFees =  $wholesaleCost * ($processingFeeRate / 100);
        $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
        $profitMargin = $wholesaleCost * ($profitMarginRate / 100);

        $otaSellingPrice = $bookingComPrice - ($sellingRateDiscount / 100 * $bookingComPrice);

        // Total price charged by OTA
        $totalPrice = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;
        if ($bookingComPrice == 0 || $bookingComPrice == null) {
            $finalPrice = $totalPrice;
        } else if ($bookingComPrice != 0 || $bookingComPrice != null) {
            $finalPrice = $otaSellingPrice;
        }
        $data['goforumrah_price'] = $data->price;
        $data['price'] = round($finalPrice, 2);

        $hotel_amenities = HotelAmenities::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->distinct()
            ->get([
                'amenities_name'
            ]);

        $hotel_layout = HotelLayout::where('id_hotel', $id_hotel)
            ->with(['HotelLayoutPhoto'])
            ->where('soft_delete', 0)
            ->where('guest_count', '>=', $guest_count)
            ->get([
                'id_hotel_layout',
                'room_name',
                'room_type',
                'smoking_policy',
                'guest_count',
                'room_size',
                'price',
                'number_of_room',
            ]);

        $hotel_terms_payment = HotelTermsPayment::first();
        if (!$hotel_terms_payment) {
            $hotel_terms_payment = new HotelTermsPayment();
            $hotel_terms_payment->save();
        }
        $percent_price_hotel = round((100 - $hotel_terms_payment->discount_from_bookingdotcom) / 100, 2);

        foreach ($hotel_layout as $key => $value) {
            $bed_layout = HotelBed::where('id_hotel_layout', $value->id_hotel_layout)
                ->where('soft_delete', 0)
                ->get([
                    'bed_type',
                    'amount',
                ]);

            $booked_room = HotelBooking::where('id_hotel', $id_hotel)
                ->where('id_hotel_layout', $value->id_hotel_layout)
                ->where('checkout', '>=', $check_in)
                ->where('soft_delete', 0)
                ->where('status', '<=', 2)
                ->count();

            $available_room = (int)$value->number_of_room - (int)$booked_room;
            if ($available_room > 0) {
                $hotel_availability = HotelAvailability::where('id_hotel_layout', $value->id_hotel_layout)
                    ->whereDate('date', $check_in)
                    ->where('soft_delete', 0)
                    ->first();

                if ($hotel_availability) {
                    if ($hotel_availability->status_availability == 1) $booking_ready = true;
                    else $booking_ready = false;
                } else {
                    $booking_ready = true;
                }
            } else $booking_ready = false;

            $value['bed_layout'] = $bed_layout;
            $value['available_room'] = $available_room;
            $value['booking_ready'] = $booking_ready;

            $priceCalculation = PriceCalculation::where('soft_delete', 0)->first();
            // if ($data->hotel_id_bdc) {
            //     try {
            //         $response = Http::withHeaders([
            //             'X-RapidAPI-Host' => env('RAPID_API_HOST'),
            //             'X-RapidAPI-Key' => env('RAPID_API_KEY'),
            //         ])->get('https://booking-com.p.rapidapi.com/v1/hotels/room-list?units=imperial&adults_number_by_rooms=' . $adult_count . '&currency=USD&checkin_date=' . $check_in . '&hotel_id=' . $data->hotel_id_bdc . '&locale=en-gb&checkout_date=' . $check_out);

            //         $result = json_decode($response->getBody());

            //         $validate_bdc = false;
            //         foreach ($result[0]->block as $key_bdc => $value_bdc) {
            //             if ($value_bdc->name_without_policy == $value->room_type) {
            //                 $validate_bdc = true;
            //                 $value['price'] = round($value_bdc->price_breakdown->all_inclusive_price * $percent_price_hotel, 2);
            //                 $value['bookingdotcom_price'] = round($value_bdc->price_breakdown->all_inclusive_price, 2);
            //             }

            //             if ($key_bdc === (count($result[0]->block) - 1)) {
            //                 if (!$validate_bdc) $value['bookingdotcom_price'] = null;
            //             }
            //         }
            //     } catch (\Throwable $th) {
            //         //throw $th;
            //         $value['bookingdotcom_price'] = null;
            //     }
            // }

            $wholesaleCost = $value->price ?? null;

            $commissionRate = $priceCalculation->commission_rate ?? null;
            $processingFeeRate = $priceCalculation->processing_fee_rate ?? null;
            $salesAndMarketingCostRate = $priceCalculation->sales_marketing_cost_rate ?? null;
            $profitMarginRate = $priceCalculation->profit_margin_rate ?? null;
            $sellingRateDiscount = $priceCalculation->selling_rate_discount ?? null;;

            $commission = $wholesaleCost   * ($commissionRate / 100);
            $processingFees =  $wholesaleCost * ($processingFeeRate / 100);
            $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
            $profitMargin = $wholesaleCost * ($profitMarginRate / 100);

            // Total price charged by OTA
            $totalPrice = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;
           
            $value['price'] = round($totalPrice, 2);
        }

        $hotel_facilities = HotelFacilities::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'parking',
                'breakfast',
                'breakfast_price',
                'languages',
                'facilities',
            ])
            ->first();

        $hotel_policies = HotelPolicies::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'cancellation_day',
                'protect_against',
                'checkin_from',
                'checkin_to',
                'checkout_from',
                'checkout_to',
                'children',
                'pets',
            ])
            ->first();

        $hotel_photo = HotelPhoto::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'photo',
            ])
            ->get();

        $hotel_review = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->with(['Customer.CustomerPersonal'])
            ->orderBy('hotel_review.created_at', 'DESC')
            ->select([
                'hotel_review.id_hotel_review',
                'hotel_review.id_customer',
                'hotel_review.star',
                'hotel_review.description',
            ])
            ->get();

        $hotel_review_star_average = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.star');

        $hotel_review_staff = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.staff');
        $hotel_review_facilities = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.facilities');
        $hotel_review_clean = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.clean');
        $hotel_review_comfortable = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.comfortable');
        $hotel_review_money = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.money');
        $hotel_review_location = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.location');

        $data['hotel_amenities'] = $hotel_amenities;
        $data['hotel_layout'] = $hotel_layout;
        $data['hotel_facilities'] = $hotel_facilities;
        $data['hotel_policies'] = $hotel_policies;
        $data['hotel_photo'] = $hotel_photo;
        $data['hotel_review'] = $hotel_review;
        $data['hotel_review_star_average'] = $hotel_review_star_average;
        $data['hotel_review_staff'] = $hotel_review_staff;
        $data['hotel_review_facilities'] = $hotel_review_facilities;
        $data['hotel_review_clean'] = $hotel_review_clean;
        $data['hotel_review_comfortable'] = $hotel_review_comfortable;
        $data['hotel_review_money'] = $hotel_review_money;
        $data['hotel_review_location'] = $hotel_review_location;
        $data['payload'] = $payload;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/detail-review",
     *      operationId="detailHotelReview",
     *      tags={"Hotel"},
     *      summary="Show detail hotel review",
     *      description="Returns hotel data review",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="sort", type="string", example="DESC"),
     *              @OA\Property(property="show_per_page", type="int", example=10),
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

    public function hotelDetailReview(Request $request)
    {
        $requestData = $request->only(['id_hotel', 'sort', 'show_per_page']);
        $id_hotel = $requestData['id_hotel'] ?? null;
        $sort = $request['sort'] ?? 'asc';
        $show_per_page = $request['show_per_page'] ?? 10;

        if (!$id_hotel) return ResultHelpers::errors('id_hotel required', 400, false);

        $hotel_review = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->with(['Customer.CustomerPersonal'])
            ->orderBy('hotel_review.created_at', $sort)
            ->select([
                'hotel_review.id_hotel_review',
                'hotel_review.id_customer',
                'hotel_review.star',
                'hotel_review.description',
            ])
            ->paginate($show_per_page);

        $hotel_review_star_average = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.star');

        $hotel_review_staff = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.staff');
        $hotel_review_facilities = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.facilities');
        $hotel_review_clean = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.clean');
        $hotel_review_comfortable = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.comfortable');
        $hotel_review_money = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.money');
        $hotel_review_location = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->orderBy('hotel_review.created_at', 'DESC')
            ->avg('hotel_review.location');

        $data['hotel_review_star_average'] = $hotel_review_star_average;
        $data['hotel_review_staff'] = $hotel_review_staff;
        $data['hotel_review_facilities'] = $hotel_review_facilities;
        $data['hotel_review_clean'] = $hotel_review_clean;
        $data['hotel_review_comfortable'] = $hotel_review_comfortable;
        $data['hotel_review_money'] = $hotel_review_money;
        $data['hotel_review_location'] = $hotel_review_location;
        $data['hotel_review'] = $hotel_review;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/selected-layout",
     *      operationId="selectedLayoutHotel",
     *      tags={"Hotel"},
     *      summary="Show selected layout hotel",
     *      description="Returns selected layout hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel, id_hotel_layout is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="check_in", type="string", example="2023-03-11"),
     *              @OA\Property(property="check_out", type="string", example="2023-03-12"),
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
    public function selectedLayout(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_layout',
            'check_in',
            'check_out',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $check_in = $requestData['check_in'] ?? null;
        $check_out = $requestData['check_out'] ?? null;

        $payload['id_hotel'] = $id_hotel;
        $payload['id_hotel_layout'] = $id_hotel_layout;
        $payload['check_in'] = $check_in;
        $payload['check_out'] = $check_out;

        $hotel_layout = HotelLayout::where('id_hotel', $id_hotel)
            ->where('id_hotel_layout', $id_hotel_layout)
            ->where('soft_delete', 0)
            ->with('HotelLayoutPhoto')
            ->select(
                'id_hotel_layout',
                'room_name',
                'room_type',
                'smoking_policy',
                'guest_count',
                'room_size',
                'price',
                'number_of_room',
            )
            ->first();

        $hotel_photo = HotelPhoto::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'photo',
            ])
            ->get();

        $data['hotel_layout'] = $hotel_layout;
        $data['hotel_photo'] = $hotel_photo;
        $data['payload'] = $payload;

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/detailForAdmin",
     *      operationId="detailForAdminHotel",
     *      tags={"Hotel"},
     *      summary="Show detail hotel for admin page",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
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
    public function detailForAdmin(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;

        $data = Hotel::rightJoin('hotel_category', function ($join) {
            $join->on('hotel_category.id_hotel_category', '=', 'hotel.id_hotel_category');
        })
            ->where('hotel.soft_delete', 0)
            ->where('hotel.id_hotel', $id_hotel)
            ->select([
                'hotel.id_hotel',
                'hotel.property_name',
                'hotel.description',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel.status',
                'hotel_category.name as property_type',
            ])
            ->first();

        $hotel_amenities = HotelAmenities::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->distinct()
            ->get([
                'amenities_name'
            ]);

        $hotel_layout = HotelLayout::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->with(['HotelLayoutPhoto'])
            ->get([
                'id_hotel_layout',
                'room_name',
                'room_type',
                'smoking_policy',
                'guest_count',
                'room_size',
                'price',
                'number_of_room',
            ]);

        foreach ($hotel_layout as $key => $value) {
            $bed_layout = HotelBed::where('id_hotel_layout', $value->id_hotel_layout)
                ->where('soft_delete', 0)
                ->get([
                    'bed_type',
                    'amount',
                ]);

            $value['bed_layout'] = $bed_layout;
        }

        $hotel_facilities = HotelFacilities::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'parking',
                'breakfast',
                'breakfast_price',
                'languages',
                'facilities',
            ])
            ->first();

        $hotel_policies = HotelPolicies::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'cancellation_day',
                'protect_against',
                'checkin_from',
                'checkin_to',
                'checkout_from',
                'checkout_to',
                'children',
                'pets',
            ])
            ->first();

        $hotel_photo = HotelPhoto::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'photo',
            ])
            ->get();

        $data['hotel_amenities'] = $hotel_amenities;
        $data['hotel_layout'] = $hotel_layout;
        $data['hotel_facilities'] = $hotel_facilities;
        $data['hotel_policies'] = $hotel_policies;
        $data['hotel_photo'] = $hotel_photo;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/filters/star-rating",
     *      operationId="filtersStarRatingHotel",
     *      tags={"Hotel"},
     *      summary="Show list filters of star rating hotel",
     *      description="Returns hotel data",
     *       @OA\RequestBody(
     *          description="<b>Note:</b><br> - city is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="city", type="string", example="Makkah"),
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
    public function filtersStarRating(Request $request)
    {
        $requestData = $request->only([
            'city'
        ]);

        $city = $requestData['city'] ?? null;

        if (!$city) return ResultHelpers::errors('city is required', 400, false);

        $ratings = [1.0, 2.0, 3.0, 4.0, 5.0];
        $data = [];

        $nonrating_hotel = Hotel::where(function ($w) {
            $w->orWhere('star_rating', 0);
            $w->orWhere('star_rating', null);
            $w->orWhere('star_rating', '<', 1);
        })
            ->where('soft_delete', 0)
            ->where('city', $city)
            ->count();

        $data_nonrating['rating'] = 'Unrated';
        $data_nonrating['many_hotels'] = $nonrating_hotel;
        array_push($data, $data_nonrating);

        foreach ($ratings as $key => $value) {
            $name_rating = $value;
            $end_rating = $value + 0.99;
            $hotel = Hotel::where('star_rating', '>=', $value)
                ->where('star_rating', '<=', $end_rating)
                ->where('soft_delete', 0)
                ->where('city', $city)
                ->count();

            $new_data['rating'] = $name_rating;
            $new_data['many_hotels'] = $hotel;
            array_push($data, $new_data);
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/filters/region",
     *      operationId="filtersRegionHotel",
     *      tags={"Hotel"},
     *      summary="Show list filters of region hotel",
     *      description="Returns hotel data",
     *       @OA\RequestBody(
     *          description="<b>Note:</b><br> - city is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="city", type="string", example="Makkah"),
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
    public function filtersRegion(Request $request)
    {
        $requestData = $request->only([
            'city'
        ]);

        $city = $requestData['city'] ?? null;
        if (!$city) return ResultHelpers::errors('city is required', 400, false);

        $data = [];
        $region = Hotel::where('soft_delete', 0)
            ->select([
                'country',
            ])
            ->where('city', $city)
            ->distinct()
            ->get();

        foreach ($region as $key => $value) {
            $hotel = Hotel::where('soft_delete', 0)
                ->where('country', $value->country)
                ->where('city', $city)
                ->count();

            $data_region['region'] = $value->country;
            $data_region['many_hotels'] = $hotel;
            array_push($data, $data_region);
        }

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/filters/review",
     *      operationId="filtersReviewHotel",
     *      tags={"Hotel"},
     *      summary="Show list filters of review customer hotel",
     *      description="Returns hotel data",
     *       @OA\RequestBody(
     *          description="<b>Note:</b><br> - city is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="city", type="string", example="Makkah"),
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

    public function filtersReview(Request $request)
    {
        $requestData = $request->only([
            'city'
        ]);

        $city = $requestData['city'] ?? null;
        if (!$city) return ResultHelpers::errors('city is required', 400, false);

        $hotels = Hotel::where('soft_delete', 0)
            ->where('city', $city)
            ->get();


        $rating1 = 0;
        $rating2 = 0;
        $rating3 = 0;
        $rating4 = 0;
        $rating5 = 0;

        foreach ($hotels as $hotel) {
            $averageRating = $hotel->Reviews->avg('star');

            if ($averageRating >=   5) {
                $rating5 = $rating5 + 1;
            } else if ($averageRating >= 4) {
                $rating4 = $rating4 + 1;
            } else if ($averageRating >= 3) {
                $rating3 = $rating3 + 1;
            } else if ($averageRating >= 2) {
                $rating2 = $rating2 + 1;
            } else if ($averageRating >= 1) {
                $rating1 = $rating1 + 1;
            }
        }

        $ratings = [$rating1, $rating2, $rating3, $rating4, $rating5];
        $data = [];

        for ($i = 1; $i <= 5; $i++) {
            $newData['rating'] = $i;
            $newData['many_hotels'] = $ratings[$i - 1];
            array_push($data,  $newData);
        }

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/import",
     *      operationId="importHotel",
     *      tags={"Hotel"},
     *      summary="Import data hotel",
     *      description="Returns hotel import data",
     *      @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 allOf={
     *                     @OA\Schema(
     *                         @OA\Property(
     *                             description="File Hotel Import (.xlsx / .csv)",
     *                             property="file",
     *                             type="string", format="binary"
     *                         )
     *                     )
     *                 }
     *             )
     *         )
     *     ),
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
    public function import(Request $request)
    {
        $requestData = $request->only([
            'file',
        ]);

        $file = $requestData['file'] ?? null;

        try {
            $data = Excel::import(new HotelsImport, $file);
            return ResultHelpers::success('Success import hotel data.', 200, true);
        } catch (\Throwable $th) {
            throw $th;
            return ResultHelpers::errors('File is not valid.', 400, false);
        }
    }
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/search-by-name",
     *      operationId="hotelSearchByName",
     *      tags={"Hotel"},
     *      summary="search Hotel By Name",
     *      description="Returns hotel data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - search required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="string", example="hilton")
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

    public function searchByName(Request $request)
    {
        $requestData = $request->only([
            'search'
        ]);

        $search = $requestData['search'] ?? null;

        if (!$search) return ResultHelpers::errors('search required', 400, false);
        $hotel  = Hotel::where('property_name', 'LIKE', '%' . $search . '%')->get();

        return ResultHelpers::success($hotel, 200, false);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel/price-calculation",
     *      operationId="priceCalculation",
     *      tags={"Hotel"},
     *      summary="Hotel Calculation",
     *      description="Returns hotel price data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>value represented as a percentage",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="whole_sales_cost", type="int", example="100"),
     *              @OA\Property(property="booking_com_price", type="int", example="550"),
     *              @OA\Property(property="commission_rate", type="int", example="15"),
     *              @OA\Property(property="processing_fee_rate", type="int", example="2.5"),
     *              @OA\Property(property="sales_marketing_cost_rate", type="int", example="15"),
     *              @OA\Property(property="profit_margin_rate", type="int", example="40"),
     *              @OA\Property(property="selling_rate_discount", type="int", example="30"),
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
    public function priceCalculation(Request $request)
    {

        $requestData = $request->only(
            [
                'whole_sales_cost',
                'booking_com_price',
                'commission_rate',
                'processing_fee_rate',
                'sales_marketing_cost_rate',
                'profit_margin_rate',
                'selling_rate_discount'
            ]
        );
        $wholesaleCost = $requestData['whole_sales_cost'] ?? null;
        $bookingComPrice = $requestData['booking_com_price'] ?? null;

        // Represented as a percentage
        $commissionRate = $requestData['commission_rate'] ?? null;
        $processingFeeRate = $requestData['processing_fee_rate'] ?? null;
        $salesAndMarketingCostRate = $requestData['sales_marketing_cost_rate'] ?? null;
        $profitMarginRate = $requestData['profit_margin_rate'] ?? null;
        $sellingRateDiscount = $requestData['selling_rate_discount'] ?? null;;

        // Calculations
        $commission = $wholesaleCost * ($commissionRate / 100);
        $processingFees = $wholesaleCost * ($processingFeeRate / 100);
        $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
        $profitMargin = $wholesaleCost * ($profitMarginRate / 100);
        $otaSellingPrice = $bookingComPrice - ($sellingRateDiscount / 100 * $bookingComPrice);

        // Total price charged by OTA
        $totalPrice = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;

        $data['commission'] = $commission;
        $data['processingFees'] = $processingFees;
        $data['salesAndMarketingCost'] = $salesAndMarketingCost;
        $data['profitMargin'] = $profitMargin;
        $data['otaSellingPrice'] = $otaSellingPrice;
        $data['total_price'] = $totalPrice;

        return ResultHelpers::success($data, 200, true);
    }
}
