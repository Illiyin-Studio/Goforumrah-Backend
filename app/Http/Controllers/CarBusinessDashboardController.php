<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\CarBusiness;
use App\Models\CarBusinessFleet;
use App\Models\CarBooking;
use App\Models\CarReview;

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
        // $requestData = $request->only([
        //     'id_car_business',
        //     'start_date',
        //     'end_date',
        //     'sort',
        // ]);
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

        // $start_date && $start_date = Carbon::parse($start_date);
        // $end_date && $end_date = Carbon::parse($end_date);
        // if($start_date && !$end_date) $end_date = $start_date->copy();
        // if(!$start_date && $end_date) $start_date = $end_date->copy();

        // $data = CarBooking::where('car_booking.soft_delete', 0)
        //     ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
        //     ->where('car_business_fleet.id_car_business', $id_car_business)
        //     ->where(function ($q) use ($start_date, $end_date){
        //         $start_date && $q->whereDate('car_booking.pickup_date_time', '>=', $start_date);
        //         $end_date && $q->whereDate('car_booking.dropoff_date_time', '<=', $end_date);
        //     })
        //     ->orderBy('car_booking.id_car_booking', $sort)
        //     ->get();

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
}
