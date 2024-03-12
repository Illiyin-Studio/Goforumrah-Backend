<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\Models\Hotel;
use App\Models\HotelLayout;
use App\Models\HotelBusiness;
use App\Models\HotelBooking;
use App\Models\HotelReview;
use App\Models\AuthenticationToken;
use App\Models\PriceCalculation;

class AdminHotelBusinessController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-hotel-business/hotel-partner-statistic",
     *      operationId="hotelPartnerStatisticAdminHotelBusiness",
     *      tags={"Admin Hotel Business"},
     *      summary="Show list of hotel partner statistic",
     *      description="Returns hotel partner statistic data",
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
    public function hotelPartnerStatistic()
    {
        $now = Carbon::now();
        $listed_partner = Hotel::where('soft_delete', 0)
            ->count();
        $listed_partner_before = Hotel::where('soft_delete', 0)
            ->whereDate('created_at', '<=', $now->copy()->subMonths(1)->format('Y-m-d'))
            ->count();
        $listed_partner_before != 0 ? $listed_partner_percentage = round(($listed_partner_before / $listed_partner) * 100) : $listed_partner_percentage = 0;

        $new_partner = Hotel::where('soft_delete', 0)
            ->whereDate('created_at', '>=', $now->copy()->firstOfMonth()->format('Y-m-d'))
            ->count();
        $new_partner != 0 ? $new_partner_percentage = round(($new_partner / $listed_partner) * 100) : $new_partner_percentage = 0;

        $active_partner = Hotel::where('soft_delete', 0)
            ->whereDate('status', 3)
            ->count();
        $active_partner != 0 ? $active_partner_percentage = round(($active_partner / $listed_partner) * 100) : $active_partner_percentage = 0;

        $data['listed_partner'] = $listed_partner;
        $data['active_partner'] = $active_partner;
        $data['new_partner'] = $new_partner;
        $data['listed_partner_percentage'] = $listed_partner_percentage;
        $data['active_partner_percentage'] = $active_partner_percentage;
        $data['new_partner_percentage'] = $new_partner_percentage;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-business/hotel-partner",
     *      operationId="hotelPartnerAdminHotelBusiness",
     *      tags={"Admin Hotel Business"},
     *      summary="Show list of hotel partner",
     *      description="Returns hotel partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = Need review, 1 = Getting Access, 2 = Getting Online (Approved), 3 = Rejected).
                    <br> - limit is for set limit retrive data.
                    <br> - <b>filter</b> ( 1 = today, 2 = this week, 3 = this Month, 4 = this year )
                    <br> - <b>search</b> ( search for Business Name and Location)
                    <br> - status (0 = need verification, 1 = verified ) 
                    <br> - soft_delete (0 = active, 1 = not active/deleted ) 
                    <br> - remove <b>Filter</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="soft_delete", type="int", example=null),
     *              @OA\Property(property="status", type="int", example=null),
     *              @OA\Property(property="show_per_page", type="int", example="10"),
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="sort", type="string", example="asc"),
     *              @OA\Property(property="search", type="string", example="Sheraton"),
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
    public function hotelPartner(Request $request)
    {
        $requestData = $request->only([
            'soft_delete',
            'status',
            'show_per_page',
            'filter',
            'sort',
            'search'
        ]);

        $soft_delete = $requestData['soft_delete'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;
        $filter  = $requestData['filter'] ?? 1;
        $search = $requestData['search'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $status = $requestData['status'];

        $data = Hotel::where(function ($q) use ($status, $soft_delete) {
            $status !== null && $q->where('hotel.status', $status);
            if ($soft_delete !== null) {
                $q->where('hotel.soft_delete', $soft_delete);
            }
        });

        if ($filter) {
            if ($filter === 1) {
                $data->whereDate('hotel.updated_at', now());
            } else if ($filter === 2) {
                $data->whereBetween('hotel.updated_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $data->whereYear('hotel.updated_at', now()->year)
                    ->whereMonth('hotel.updated_at', now()->month);
            } else if ($filter === 4) {
                $data->whereYear('hotel.updated_at', now()->year);
            }
        }

        if ($search) {
            $data->where(function ($query) use ($search) {
                $query->where('hotel.property_name', 'like', "%$search%")
                    ->orWhere('hotel.street_address', 'like', "%$search%");
            });
        }

        $data = $data->where('hotel.soft_delete', 0)
            ->rightJoin('hotel_layout', function ($join) {
                $join->on('hotel_layout.id_hotel', '=', 'hotel.id_hotel')
                    ->orderBy('hotel_layout.price', 'ASC');
            })
            ->leftJoin('hotel_facilities', function ($join) {
                $join->on('hotel_facilities.id_hotel', '=', 'hotel.id_hotel');
            })
            ->leftJoin('hotel_booking', function ($join) {
                $join->on('hotel_booking.id_hotel', '=', 'hotel.id_hotel');
                $join->leftJoin('hotel_review', 'hotel_review.id_hotel_booking', '=', 'hotel_booking.id_hotel_booking');
            })
            ->with(['HotelPhoto', 'HotelBusiness'])
            ->where('hotel.soft_delete', 0)
            ->select([
                'hotel.id_hotel',
                'hotel.id_hotel_business',
                'hotel.property_name',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel.status',
                'hotel_layout.room_type',
                'hotel_layout.price',
                'hotel_layout.updated_at',
                'hotel_facilities.breakfast',
                'hotel_facilities.facilities',
                DB::raw('AVG(hotel_review.star) AS customer_rating')
            ])->groupBy('hotel.id_hotel')
            ->orderBy('hotel.id_hotel', $sort)
            ->paginate($show_per_page);

        foreach ($data as $key => $value) {
            $last_active = AuthenticationToken::where('soft_delete', 0)
                ->where('user_auth', 'hotelbusiness-' . $value->id_hotel_business)
                ->orderBy('id_authentication_token', 'DESC')
                ->first();

            if (!$last_active) $value['last_active'] = Carbon::parse($value->updated_at)->diffForHumans();
            else $value['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();

            $wholesaleCost = $value->price ?? null;
            $bookingComPrice = $value['bookingdotcom_price'] ?? null;

            $priceCalculation = PriceCalculation::where('soft_delete', 0)->first();
            // Represented as a percentage
            $commissionRate = $priceCalculation->commission_rate ?? null;
            $processingFeeRate = $priceCalculation->processing_fee_rate ?? null;
            $salesAndMarketingCostRate = $priceCalculation->sales_marketing_cost_rate ?? null;
            $profitMarginRate = $priceCalculation->profit_margin_rate ?? null;
            $sellingRateDiscount = $priceCalculation->selling_rate_discount ?? null;;

            $commission = $wholesaleCost * ($commissionRate / 100);
            $processingFees = $wholesaleCost * ($processingFeeRate / 100);
            $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
            $profitMargin = $wholesaleCost * ($profitMarginRate / 100);
            $otaSellingPrice = $bookingComPrice - ($sellingRateDiscount / 100 * $bookingComPrice);

            // Total price charged by OTA
            $totalPrice = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;

            $value['bookingdotcom_price'] = round($otaSellingPrice, 2);
            $value['total_price_ota'] = round($totalPrice, 2);
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-business/hotel-basic-info",
     *      operationId="hotelBasicInfoAdminHotelBusiness",
     *      tags={"Admin Hotel Business"},
     *      summary="Show list of hotel basic info",
     *      description="Returns hotel basic info data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example=1),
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
    public function hotelBasicInfo(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        if (!$id_hotel) return ResultHelpers::errors('ID Hotel is required.', 400, false);

        $data = Hotel::where('hotel.soft_delete', 0)
            ->select([
                'hotel.id_hotel',
                'hotel.id_hotel_business',
                'hotel.property_name',
                'hotel.star_rating',
                'hotel.contact_name',
                'hotel.phone',
                'hotel.alternative_phone',
                'hotel.multiple_hotel',
                'hotel.street_address',
                'hotel.street_address2',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
            ])
            ->find($id_hotel);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-business/hotel-details",
     *      operationId="hotelDetailsAdminHotelBusiness",
     *      tags={"Admin Hotel Business"},
     *      summary="Show details of hotel partner",
     *      description="Returns details hotel partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example=1),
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
    public function hotelDetails(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;

        $hotel = Hotel::where('hotel.soft_delete', 0)
            ->with(['HotelPhoto', 'HotelLayout.HotelBed', 'HotelLayout.HotelLayoutPhoto', 'HotelFacilities', 'HotelAmenities', 'HotelBusiness'])
            ->where('hotel.soft_delete', 0)
            ->select([
                'hotel.id_hotel',
                'hotel.id_hotel_business',
                'hotel.property_name',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel.status',
                'hotel.featured_status',
                'hotel.created_at',
                'hotel.updated_at',
            ])
            ->groupBy('hotel.id_hotel')
            ->find($id_hotel);

        if (!$hotel) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $last_active = AuthenticationToken::where('soft_delete', 0)
            ->where('user_auth', 'hotelbusiness-' . $hotel->id_hotel_business)
            ->orderBy('id_authentication_token', 'DESC')
            ->first();

        if (!$last_active) $hotel['last_active'] = Carbon::parse($hotel->updated_at)->diffForHumans();
        else $hotel['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();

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
        $hotel['hotel_review_star_average'] = $hotel_review_star_average;
        $hotel['hotel_review_staff'] = $hotel_review_staff;
        $hotel['hotel_review_facilities'] = $hotel_review_facilities;
        $hotel['hotel_review_clean'] = $hotel_review_clean;
        $hotel['hotel_review_comfortable'] = $hotel_review_comfortable;
        $hotel['hotel_review_money'] = $hotel_review_money;
        $hotel['hotel_review_location'] = $hotel_review_location;


        $hotel_review = HotelReview::where('hotel_review.soft_delete', 0)
            ->rightJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->rightJoin('customer', 'customer.id_customer', '=', 'hotel_review.id_customer')
            ->where('hotel_booking.id_hotel', $hotel->id_hotel)
            ->orderBy('id_hotel_review', 'DESC')
            ->select([
                'hotel_review.id_hotel_review',
                'hotel_review.id_customer',
                'hotel_review.star',
                'hotel_review.staff',
                'hotel_review.facilities',
                'hotel_review.clean',
                'hotel_review.comfortable',
                'hotel_review.money',
                'hotel_review.location',
                'hotel_review.description',
                'customer.email',
                'customer.phone',
            ])
            ->get();
        $hotel['hotel_review'] = $hotel_review;

        $now = Carbon::now();
        $first_month = $now->copy()->firstOfMonth();
        $end_month = $now->copy()->endOfMonth();

        $transaction = HotelBooking::where('id_hotel', $hotel->id_hotel)
            ->where('soft_delete', 0)
            ->where('status', 2)
            ->whereDate('created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->sum('price_amount');

        $new_booking = HotelBooking::where('id_hotel', $hotel->id_hotel)
            ->where('soft_delete', 0)
            ->whereDate('created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $completed_booking = HotelBooking::where('id_hotel', $hotel->id_hotel)
            ->where('soft_delete', 0)
            ->where('status', 2)
            ->whereDate('created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $cancelled_booking = HotelBooking::where('id_hotel', $hotel->id_hotel)
            ->where('soft_delete', 0)
            ->where('status', '>=', 3)
            ->whereDate('created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $monthly_overview['transaction'] = $transaction;
        $monthly_overview['new_booking'] = $new_booking;
        $monthly_overview['completed_booking'] = $completed_booking;
        $monthly_overview['cancelled_booking'] = $cancelled_booking;

        $data['hotel'] = $hotel;
        $data['monthly_overview'] = $monthly_overview;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-business/overview-revenue",
     *      operationId="overviewRevenueAdminHotelBusiness",
     *      tags={"Admin Hotel Business"},
     *      summary="Show overview revenue of hotel partner",
     *      description="Returns overview revenue hotel partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel & filter is required.
                    <br> - filter (1 = this week, 2 = this month, 3 = this year) default = 2.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example=1),
     *              @OA\Property(property="filter", type="int", example=2),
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
    public function overviewRevenue(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'filter',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $filter = $requestData['filter'] ?? 2;

        $hotel = Hotel::find($id_hotel);
        if (!$hotel) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $now = Carbon::now();
        if ($filter == 1) {
            $day_now = $now->copy()->startOfWeek();
            $data = [];

            for ($i = 0; $i < 7; $i++) {

                $total_booking = HotelBooking::where('soft_delete', 0)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->where('status', 2)
                    ->whereDate('created_at', $day_now)
                    ->count();

                $revenue = HotelBooking::where('soft_delete', 0)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->where('status', 2)
                    ->whereDate('created_at', $day_now)
                    ->sum('price_amount');

                $data_month['total_booking'] = $total_booking;
                $data_month['revenue'] = $revenue;
                $data_month['label'] = $day_now->copy()->format('D');
                $data_month['label_number'] = ($i + 1);
                $data_month['date'] = $day_now->copy()->format('Y-m-d');

                array_push($data, $data_month);
                $day_now = $day_now->addDays(1);
            }
        } else if ($filter == 2) {
            $total_header = $now->copy()->endOfMonth()->weekOfMonth;
            $start_week = $now->copy()->firstOfMonth()->startOfWeek();
            $end_week = $now->copy()->firstOfMonth()->endOfWeek();
            $data = [];

            for ($i = 1; $i <= $total_header; $i++) {
                if ($i == 1) $start_week = $now->copy()->firstOfMonth();
                if ($i == $total_header) $end_week = $now->copy()->endOfMonth();

                $total_booking = HotelBooking::where('soft_delete', 0)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->where('status', 2)
                    ->whereDate('created_at', '>=', $start_week)
                    ->whereDate('created_at', '<=', $end_week)
                    ->count();

                $revenue = HotelBooking::where('soft_delete', 0)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->where('status', 2)
                    ->whereDate('created_at', '>=', $start_week)
                    ->whereDate('created_at', '<=', $end_week)
                    ->sum('price_amount');

                $data_month['total_booking'] = $total_booking;
                $data_month['revenue'] = $revenue;
                $data_month['label'] = 'Week-' . ($i);
                $data_month['label_number'] = ($i);

                array_push($data, $data_month);
                $start_week = $start_week->addWeeks(1)->startOfWeek();
                $end_week = $end_week->addWeeks(1)->endOfWeek();
            }
        } else {
            $month_name = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $month_now = $now->copy()->firstOfYear();
            $data = [];

            for ($i = 0; $i < 12; $i++) {
                $first_month = $month_now->copy()->firstOfMonth();
                $end_month = $month_now->copy()->endOfMonth();

                $total_booking = HotelBooking::where('soft_delete', 0)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->where('status', 2)
                    ->whereDate('created_at', '>=', $first_month)
                    ->whereDate('created_at', '<=', $end_month)
                    ->count();

                $revenue = HotelBooking::where('soft_delete', 0)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->where('status', 2)
                    ->whereDate('created_at', '>=', $first_month)
                    ->whereDate('created_at', '<=', $end_month)
                    ->sum('price_amount');

                $data_month['total_booking'] = $total_booking;
                $data_month['revenue'] = $revenue;
                $data_month['label'] = $month_name[$i];
                $data_month['label_number'] = ($i + 1);

                array_push($data, $data_month);
                $month_now = $month_now->addMonths(1);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }
}
