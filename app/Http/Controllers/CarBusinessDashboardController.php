<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;
use App\Models\CarBusiness;

use App\Models\CarBusinessFleet;
use App\Models\CarBooking;
use App\Models\CarBusinessCompanyDetails;
use App\Models\CarReview;
use Illuminate\Support\Facades\Storage;

class CarBusinessDashboardController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-dashboard/overview",
     *      operationId="overviewCarBusinessDashboard",
     *      tags={"Car Business Dashboard"},
     *      summary="Show overview car business dashboard",
     *      description="Returns overview car business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required to retrieve data",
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
    public function overview(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Car Business data not found.', 400, false);

        if ($car_business->new_reservation == 1) $data['new_reservation'] = true;
        else $data['new_reservation'] = false;

        $car_company = CarBusinessCompanyDetails::where('id_car_business', $car_business->id_car_business)->select([
            'id_car_business_company_details',
            'id_car_business',
            'company_name',
        ])->first();

        $now = Carbon::now();
        $first_year = $now->copy()->firstOfYear();
        $car_booking_overview = [];
        for ($i = 0; $i < 12; $i++) {
            $this_month = $first_year->copy()->format('m');
            $car_booking_reservation_monthly = CarBooking::where('car_booking.soft_delete', 0)
                ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                ->where('car_business_fleet.id_car_business', $id_car_business)
                ->whereMonth('car_booking.pickup_date_time', $this_month)
                ->count();

            $car_overview['month'] = $first_year->copy()->format('M');
            $car_overview['reservation'] = $car_booking_reservation_monthly;
            array_push($car_booking_overview, $car_overview);

            $first_year = $first_year->addMonths(1);
        }

        $total_car = CarBusinessFleet::where('soft_delete', 0)
            ->where('id_car_business', $id_car_business)
            ->sum('total_car');

        $total_rented = CarBooking::where('car_booking.soft_delete', 0)
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->whereDate('car_booking.pickup_date_time', '>=', $now->copy()->format('Y-m-d'))
            ->whereDate('car_booking.dropoff_date_time', '>=', $now->copy()->format('Y-m-d'))
            ->count();

        $available_car = $total_car - $total_rented;

        $reservation_today = CarBooking::where('car_booking.soft_delete', 0)
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->whereDate('car_booking.pickup_date_time', $now->copy()->format('Y-m-d'))
            ->count();

        $reservation_tomorrow = CarBooking::where('car_booking.soft_delete', 0)
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->whereDate('car_booking.pickup_date_time', '>=', $now->copy()->format('Y-m-d'))
            ->count();

        $customer_feedback = CarReview::where('soft_delete', 0)
            ->orderBy('id_car_review', 'DESC')
            ->limit(10)
            ->avg('star');

        $data['car_company'] = $car_company;
        $data['car_company']['photo'] = $car_business->profile_photo && strpos($car_business->profile_photo, 'http') === 0
            ? $car_business->profile_photo
            : ($car_business->profile_photo !== null ? Storage::disk('public')->url($car_business->profile_photo) : null);
        $data['overview'] = $car_booking_overview;
        $data['total_car'] = $total_car;
        $data['total_rented'] = $total_rented;
        $data['available_car'] = $available_car;
        $data['reservation_today'] = $reservation_today;
        $data['reservation_tomorrow'] = $reservation_tomorrow;
        $data['customer_feedback'] = $customer_feedback;

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-dashboard/recent-order",
     *      operationId="recentOrderCarBusinessDashboard",
     *      tags={"Car Business Dashboard"},
     *      summary="Show recent order car business dashboard",
     *      description="Returns recent order car business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required to retrieve data.
                    <br> - date_range : <b>'today', 'weekly', 'monthly'</b>.
                    <br> - sort is for <b>sorting</b> ('ASC' & 'DESC') default 'ASC'",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="date_range", type="string", example="today"),
     *              @OA\Property(property="sort", type="string", example="ASC"),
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
    public function recentOrder(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'date_range',
            'sort',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $sort = $requestData['sort'] ?? 'ASC';
        $date_range = $requestData['date_range'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Car Business data not found.', 400, false);

        $data = CarBooking::where('car_booking.soft_delete', 0)
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->where(function ($q) use ($date_range) {
                if ($date_range == 'today') {
                    $q->whereDate('car_booking.pickup_date_time', today());
                } else if ($date_range == 'weekly') {
                    $q->whereBetween('car_booking.pickup_date_time', [now()->startOfWeek(), now()->endOfWeek()]);
                } else if ($date_range == 'monthly') {
                    $q->whereYear('car_booking.pickup_date_time', now()->year);
                    $q->whereMonth('car_booking.pickup_date_time', now()->month);
                }
            })
            ->orderBy('car_booking.id_car_booking', $sort)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-dashboard/calendar",
     *      operationId="calendarCarBusinessDashboard",
     *      tags={"Car Business Dashboard"},
     *      summary="Show calendar car business dashboard",
     *      description="Returns calendar car business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required to retrieve data.
                    <br> - date is for month filter (eg: 2023-08-01) for August 2023.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="date", type="string", example="2023-08-01"),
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
    public function calendar(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'date',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $date = $requestData['date'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Car Business data not found.', 400, false);

        if ($date) $date = Carbon::parse($date);
        if (!$date) return ResultHelpers::errors('Date is not compatible.', 400, false);

        $first_month = $date->copy()->firstOfMonth();
        $day_now = $first_month->copy();
        $number_date = $first_month->copy()->day;
        $number_end_date = $date->copy()->endOfMonth()->day;
        $data = [];

        for ($i = 0; $i < $number_end_date; $i++) {
            $reservation = CarBooking::where('car_booking.soft_delete', 0)
                ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                ->where('car_business_fleet.id_car_business', $id_car_business)
                ->whereDate('car_booking.pickup_date_time', $day_now)
                ->count();

            $data_day['reservation'] = $reservation;
            $data_day['day'] = ($i + 1);
            $data_day['date'] = $day_now->format('Y-m-d');
            $data_day['day_of_week'] = $day_now->dayOfWeekIso;

            array_push($data, $data_day);
            $day_now = $day_now->addDays();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-dashboard/list-booking-calendar",
     *      operationId="listBookingCalendarCarBusinessDashboard",
     *      tags={"Car Business Dashboard"},
     *      summary="Show list booking calendar car business dashboard",
     *      description="Returns list booking calendar car business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required to retrieve data.
                    <br> - date is required (eg: 2023-08-16).",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="date", type="string", example="2023-08-16"),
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
    public function listBookingCalendar(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'date',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $date = $requestData['date'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Car Business data not found.', 400, false);

        if ($date) $date = Carbon::parse($date);
        if (!$date) return ResultHelpers::errors('Date is not compatible.', 400, false);

        $data = CarBooking::where('car_booking.soft_delete', 0)
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->whereDate('car_booking.pickup_date_time', $date)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-dashboard/not-pickup",
     *      operationId="notPickupCarBusinessDashboard",
     *      tags={"Car Business Dashboard"},
     *      summary="Show not pickup car business dashboard",
     *      description="Returns not pickup car business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_booking is required.
                    <br> - reservation_status (3: no show, 4: fleet fail, 5:other) default 3.
                    <br> - note is for 'Please explain'",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="reservation_status", type="int", example="3"),
     *              @OA\Property(property="note", type="string", example="The customer didn’t arrive to pick up their car"),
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
    public function notPickup(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking',
            'reservation_status',
            'note',
        ]);

        $id_car_booking = $requestData['id_car_booking'] ?? null;
        $reservation_status = $requestData['reservation_status'] ?? null;
        $note = $requestData['note'] ?? null;

        if ($reservation_status == null) $reservation_status = 3;
        $data = CarBooking::find($id_car_booking);
        if (!$data) return ResultHelpers::errors('Car Booking data not found.', 400, false);

        $reservation_status && $data->reservation_status = $reservation_status;
        $note && $data->note = $note;
        $data->save();

        return ResultHelpers::success('Car booking reservation was updated to not pickup.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-dashboard/customer-feedback",
     *      operationId="customerFeedbackCarBusinessDashboard",
     *      tags={"Car Business Dashboard"},
     *      summary="Show ncustomer feedback car business dashboard",
     *      description="Returns customer feedback car business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required.",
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

     public function customerFeedback(Request $request)
     {
         $requestData = $request->only('id_car_business');
         $id_car_business = $requestData['id_car_business'] ?? null;
 
         if (!$id_car_business) return ResultHelpers::errors('id_car_business required', 400, false);
 
         $carBusiness = CarBusiness::find($id_car_business);
         if (!$carBusiness) return ResultHelpers::errors('car business not found', 400, false);
 
         $totalReview = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->count();

         $oneStar = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->whereBetween('star', [0, 1.9])
             ->count();
 
         $twoStar = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->whereBetween('star', [2, 2.9])
             ->count();
 
         $threeStar = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->whereBetween('star', [3, 3.9])
             ->count();
 
         $fourStar = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->whereBetween('star', [4, 4.9])
             ->count();
 
         $fiveStar = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->where('star', 5)
             ->count();
 
         $car_review_star_average = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.star');
         $car_review_staff = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.staff');
         $car_review_facilities = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.facilities');
         $car_review_clean = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.clean');
         $car_review_comfortable = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.comfortable');
         $car_review_money = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.money');
         $car_review_condition = CarReview::where('car_review.soft_delete', 0)
             ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
             ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
             ->where('car_business_fleet.id_car_business', $id_car_business)
             ->orderBy('car_review.created_at', 'DESC')
             ->avg('car_review.condition');
 
         $car['car_review_rating']['total_review'] = $totalReview;
         $car['car_review_rating']['star_average'] = $car_review_star_average;
         $car['car_review_rating']['one_star'] = $oneStar;
         $car['car_review_rating']['two_star'] = $twoStar;
         $car['car_review_rating']['three_star'] = $threeStar;
         $car['car_review_rating']['four_star'] = $fourStar;
         $car['car_review_rating']['five_star'] = $fiveStar;
 
         $car['car_review_staff'] = $car_review_staff;
         $car['car_review_facilities'] = $car_review_facilities;
         $car['car_review_clean'] = $car_review_clean;
         $car['car_review_comfortable'] = $car_review_comfortable;
         $car['car_review_money'] = $car_review_money;
         $car['car_review_condition'] = $car_review_condition;
 
         return ResultHelpers::success($car, 200, true);
     }
 
     /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
     /**
      * @OA\Post(
      *      path="/car-business-dashboard/customer-feedback-data",
      *      operationId="customerFeedbackDataCarBusinessDashboard",
      *      tags={"Car Business Dashboard"},
      *      summary="Show ncustomer feedback data car business dashboard",
      *      description="Returns customer feedback data car business dashboard data",
      *      @OA\RequestBody(
      *          description="<b>Note:</b><br> - id_car_business is required.
                 <br> - star = 1-5 <b>(required)</b>
                 <br> - filter : (1 = with comment, 2 = no reply )",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(
     *                  property="star",
     *                  type="array",
     *                  example={"4","5"},
     *                  @OA\Items(type="int"),
     *              ),
     *              @OA\Property(property="sort", type="string", example="desc"),
     *              @OA\Property(property="filter", type="int", example="1"),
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
    public function customerFeedbackData(Request $request)
    {
        $requestData = $request->only(['id_car_business', 'star', 'sort', 'filter']);
        $id_car_business = $requestData['id_car_business'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $star = $requestData['star'] ?? null;
        $filter = $requestData['filter'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('id_car_business required', 400, false);

        $carBusiness = CarBusiness::find($id_car_business);
        if (!$carBusiness) return ResultHelpers::errors('car business not found', 400, false);

        $car_review = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->rightJoin('customer', 'car_review.id_customer', '=', 'customer.id_customer')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', $sort)
            ->where(function ($query) use ($star) {
                $star && $query->whereIn('car_review.star' ,$star);
            })
            ->where(function ($q) use ($filter) {
                if ($filter == 2) $q->where('car_review.description', '!=', null);
                else if ($filter == 3) $q->where('car_review.description', null);
            })
             ->select([
                 'car_review.id_car_review',
                 'customer.id_customer',
                 'customer.agency_name',
                 'car_booking.id_car_booking',
                 'car_review.star',
                 'car_review.money',
                 'car_review.staff',
                 'car_review.facilities',
                 'car_review.clean',
                 'car_review.comfortable',
                 'car_review.condition',
                 'car_review.description',
                 'car_review.created_at',
             ])
             ->get();
 
         return ResultHelpers::success($car_review, 200, true);
     }
}
