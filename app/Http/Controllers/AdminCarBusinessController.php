<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\Models\CarBusiness;
use App\Models\CarBooking;
use App\Models\CarReview;
use App\Models\AuthenticationToken;

class AdminCarBusinessController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-car-business/car-partner-statistic",
     *      operationId="carPartnerStatisticAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show list of car partner statistic",
     *      description="Returns car partner statistic data",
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
    public function carPartnerStatistic()
    {
        $now = Carbon::now();
        $listed_partner = CarBusiness::where('soft_delete', 0)
            ->count();
        $listed_partner_before = CarBusiness::where('soft_delete', 0)
            ->whereDate('created_at', '<=', $now->copy()->subMonths(1)->format('Y-m-d'))
            ->count();
        $listed_partner_before != 0 ? $listed_partner_percentage = round(($listed_partner_before / $listed_partner) * 100) : $listed_partner_percentage = 0;

        $new_partner = CarBusiness::where('soft_delete', 0)
            ->whereDate('created_at', '>=', $now->copy()->firstOfMonth()->format('Y-m-d'))
            ->count();
        $new_partner != 0 ? $new_partner_percentage = round(($new_partner / $listed_partner) * 100) : $new_partner_percentage = 0;

        $active_partner = CarBusiness::where('soft_delete', 0)
            ->whereDate('status', 1)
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
     *      path="/admin-car-business/car-partner",
     *      operationId="carPartnerAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show list of car partner",
     *      description="Returns car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = Need review, 1 = Getting Access, 2 = Getting Online (Approved), 3 = Rejected).
                    <br> - limit is for set limit retrive data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="int", example=null),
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
    public function carPartner(Request $request)
    {
        $requestData = $request->only([
            'status',
            'show_per_page',
        ]);

        $status = $requestData['status'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = CarBusiness::where(function($q) use($status){
                $status && $q->where('car_business.status', $status);
            })
            ->where('car_business.soft_delete', 0)
            ->with(['CompanyDetail','CarFleet','CarLocation'])
            ->select([
                'car_business.id_car_business',
                'car_business.firstname',
                'car_business.lastname',
                'car_business.email',
                'car_business.phone',
                'car_business.status',
            ])
            ->paginate($show_per_page);

        foreach ($data as $key => $value) {
            $last_active = AuthenticationToken::where('soft_delete', 0)
                ->where('user_auth', 'carbusiness-'.$value->id_car_business)
                ->orderBy('id_authentication_token', 'DESC')
                ->first();

            if(!$last_active) $value['last_active'] = Carbon::parse($value->updated_at)->diffForHumans();
            else $value['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/car-details",
     *      operationId="carDetailsAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show details of car partner",
     *      description="Returns details car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example=1),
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
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car = CarBusiness::where('car_business.soft_delete', 0)
            ->with(['CompanyDetail','CarFleet','CarLocation'])
            ->where('car_business.soft_delete', 0)
            ->select([
                'car_business.id_car_business',
                'car_business.firstname',
                'car_business.lastname',
                'car_business.email',
                'car_business.phone',
                'car_business.status',
                'car_business.created_at',
                'car_business.updated_at',
            ])
            ->find($id_car_business);

        if (!$car) return ResultHelpers::errors('Data car not found.', 400, false);

        $last_active = AuthenticationToken::where('soft_delete', 0)
            ->where('user_auth', 'carbusiness-'.$car->id_car_business)
            ->orderBy('id_authentication_token', 'DESC')
            ->first();

        if(!$last_active) $car['last_active'] = Carbon::parse($car->updated_at)->diffForHumans();
        else $car['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();

        $car_review = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->rightJoin('customer', 'customer.id_customer', '=', 'car_review.id_customer')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->orderBy('id_car_review', 'DESC')
            ->select([
                'car_review.id_car_review',
                'car_review.id_customer',
                'car_review.star',
                'car_review.staff',
                'car_review.facilities',
                'car_review.clean',
                'car_review.comfortable',
                'car_review.money',
                'car_review.condition',
                'car_review.description',
                'customer.email',
                'customer.phone',
            ])
            ->get();
        $car['car_review'] = $car_review;

        $now = Carbon::now();
        $first_month = $now->copy()->firstOfMonth();
        $end_month = $now->copy()->endOfMonth();
            
        $transaction = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', 2)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->sum('car_booking.total_price');

        $new_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $completed_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', 2)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $cancelled_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', '>=', 3)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $monthly_overview['transaction'] = $transaction;
        $monthly_overview['new_booking'] = $new_booking;
        $monthly_overview['completed_booking'] = $completed_booking;
        $monthly_overview['cancelled_booking'] = $cancelled_booking;

        $data['car'] = $car;
        $data['monthly_overview'] = $monthly_overview;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/overview-revenue",
     *      operationId="overviewRevenueAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show overview revenue of car partner",
     *      description="Returns overview revenue car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business & filter is required.
                    <br> - filter (1 = this week, 2 = this month, 3 = this year) default = 2.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example=1),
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
            'id_car_business',
            'filter',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $filter = $requestData['filter'] ?? 2;

        $car = CarBusiness::find($id_car_business);
        if (!$car) return ResultHelpers::errors('Data car not found.', 400, false);

        $now = Carbon::now();
        if($filter == 1){
            $day_now = $now->copy()->startOfWeek();
            $data = [];

            for($i = 0; $i < 7; $i++){
                $revenue = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', $day_now)
                    ->sum('car_booking.total_price'); 

                $data_month['revenue'] = $revenue; 
                $data_month['label'] = $day_now->copy()->format('D');
                $data_month['label_number'] = ($i+1); 
                $data_month['date'] = $day_now->copy()->format('Y-m-d');

                array_push($data, $data_month);
                $day_now = $day_now->addDays(1);
            }

        }else if($filter == 2){
            $total_header = $now->copy()->endOfMonth()->weekOfMonth;
            $start_week = $now->copy()->firstOfMonth()->startOfWeek();
            $end_week = $now->copy()->firstOfMonth()->endOfWeek();
            $data = [];

            for($i = 1; $i <= $total_header; $i++){
                if($i == 1) $start_week = $now->copy()->firstOfMonth();
                if($i == $total_header) $end_week = $now->copy()->endOfMonth();

                $revenue = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', '>=', $start_week)
                    ->whereDate('car_booking.created_at', '<=', $end_week) 
                    ->sum('car_booking.total_price'); 

                $data_month['revenue'] = $revenue; 
                $data_month['label'] = 'Week-'.($i); 
                $data_month['label_number'] = ($i); 

                array_push($data, $data_month);
                $start_week = $start_week->addWeeks(1)->startOfWeek();
                $end_week = $end_week->addWeeks(1)->endOfWeek();
            }

        }else{
            $month_name = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $month_now = $now->copy()->firstOfYear();
            $data = [];

            for($i = 0; $i < 12; $i++){
                $first_month = $month_now->copy()->firstOfMonth();
                $end_month = $month_now->copy()->endOfMonth();

                $revenue = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', '>=', $first_month)
                    ->whereDate('car_booking.created_at', '<=', $end_month) 
                    ->sum('car_booking.total_price'); 

                $data_month['revenue'] = $revenue; 
                $data_month['label'] = $month_name[$i]; 
                $data_month['label_number'] = ($i + 1); 

                array_push($data, $data_month);
                $month_now = $month_now->addMonths(1);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/overview-booking",
     *      operationId="overviewBookingAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show overview booking of car partner",
     *      description="Returns overview booking car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business & filter is required.
                    <br> - filter (1 = this week, 2 = this month, 3 = this year) default = 2.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example=1),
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
    public function overviewBooking(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'filter',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $filter = $requestData['filter'] ?? 2;

        $car = CarBusiness::find($id_car_business);
        if (!$car) return ResultHelpers::errors('Data car not found.', 400, false);

        $now = Carbon::now();
        if($filter == 1){
            $start_date = $now->copy()->startOfWeek()->toDateString();
            $end_date = $now->copy()->endOfWeek()->toDateString();
            
        }else if($filter == 2){
            $start_date = $now->copy()->firstOfMonth()->toDateString();
            $end_date = $now->copy()->endOfMonth()->toDateString();

        }else{
            $start_date = $now->copy()->firstOfYear()->toDateString();
            $end_date = $now->copy()->endOfYear()->toDateString();

        }

        $data = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', 2)
            ->whereDate('car_booking.created_at', '>=', $start_date)
            ->whereDate('car_booking.created_at', '<=', $end_date)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
