<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CarBooking;
use App\Models\CarBusiness;
use App\Models\CarBusinessCompanyDetails;
use App\Models\CarBusinessFleet;
use App\Models\Customer;
use App\Models\HotelBooking;
use App\Models\FlightBooking;
use App\Models\Hotel;
use App\Models\HotelBusiness;
use App\Models\TourBooking;
use App\Models\Withdraw;
use Carbon\Carbon;
use Illuminate\Http\Request;

class WithdrawController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/withdraw/store",
     *      operationId="withdrawStore",
     *      tags={"Withdraw"},
     *      summary="Withdraw Store",
     *      description="Returns store status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                -  status = (1 : request, 2 : Transferred)<br>
                - businses_type = (1: car, 2 = hotel) <br>
                - remove id_withdraw to store new data <br>
                - only update by id_withdraw    ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw", type="int", example=1),
     *              @OA\Property(property="total_value", type="int", example=500),
     *              @OA\Property(property="business_type", type="", example=1),
     *              @OA\Property(property="id_business", type="int", example=1),
     *              @OA\Property(property="status", type="int", example=1),
     *              @OA\Property(property="soft_delete", type="int", example=1),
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
            'id_withdraw',
            'total_value',
            'business_type',
            'id_business',
            'status',
            'soft_delete'
        ]);

        $id_withdraw = $requestData['id_withdraw'] ?? null;
        $total_value = $requestData['total_value'] ?? null;
        $business_type = $requestData['business_type'] ?? null;
        $id_business = $requestData['id_business'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        $withdraw = Withdraw::find($id_withdraw);
        if (!$withdraw) $withdraw = new Withdraw();

        if ($business_type == 1) {
            $carBusiness = CarBusiness::find($id_business);
            if ($carBusiness) $withdraw->id_business = $id_business;
            else return ResultHelpers::errors('Car Business not found', 400, false);
        }

        if ($business_type == 2) {
            $hotelBusiness = HotelBusiness::find($id_business);
            if ($hotelBusiness) $withdraw->id_business = $id_business;
            else return ResultHelpers::errors('hotel Business not found', 400, false);
        }
        $business_type && $withdraw->business_type = $business_type;
        $total_value && $withdraw->total_value = $total_value;
        $status && $withdraw->status = $status;
        $soft_delete !== null && $withdraw->soft_delete = $soft_delete;
        $withdraw->save();

        return ResultHelpers::success($withdraw, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/withdraw/show",
     *      operationId="withdrawShow",
     *      tags={"Withdraw"},
     *      summary="Withdraw Show",
     *      description="Returns Show withdraw",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                -   ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw", type="int", example=1),
     *              @OA\Property(property="business_type", type="int", example=1),
     *              @OA\Property(property="id_business", type="int", example=1),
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
            'id_withdraw',
            'business_type',
            'id_business',
        ]);

        $id_withdraw = $requestData['id_withdraw'] ?? null;
        $id_business = $requestData['id_business'] ?? null;
        $business_type = $requestData['business_type'] ?? null;

        $withdraw = Withdraw::where(function ($query) use ($id_withdraw, $id_business, $business_type) {
            $id_withdraw && $query->where('id_withdraw', $id_withdraw);
            $id_business && $query->where('id_business', $id_business);
            $business_type && $query->where('business_type', $business_type);
        })->where('soft_delete', 0)->get();

        foreach ($withdraw as $item) {
            if ($item['business_type'] == 1) {
                $carBusiness = CarBusiness::find($item['id_business']);
                $item['business'] = $carBusiness;
                $item['business']['company_detail'] = CarBusinessCompanyDetails::where('id_car_business', $item['id_business'])->first();
            }
            if ($item['business_type'] == 2) {
                $hotelBusiness = HotelBusiness::find($item['id_business']);
                $item['business'] = $hotelBusiness;
            }
        }

        return ResultHelpers::success($withdraw, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/withdraw/update-status",
     *      operationId="withdrawUpdateStatus",
     *      tags={"Withdraw"},
     *      summary="Withdraw Update status",
     *      description="Returns status update",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                -  status = (1 : request, 2 : Transferred)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw", type="int", example=1),
     *              @OA\Property(property="status", type="int", example=1)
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

    public function updateStatus(Request $request)
    {
        $requestData = $request->only([
            'id_withdraw',
            'status',
        ]);

        $id_withdraw = $requestData['id_withdraw'] ?? null;
        $status = $requestData['status'] ?? null;

        if (!$id_withdraw) return ResultHelpers::errors('id_withdraw required', 400, false);
        $withdraw = Withdraw::find($id_withdraw);
        if (!$withdraw) return ResultHelpers::errors('data withdraw not found', 400, false);
        $status && $withdraw->status = $status;
        $withdraw->save();

        return ResultHelpers::success($withdraw, 200, false);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-withdraw/overview",
     *      operationId="adminWithdrawOverview",
     *      tags={"Withdraw"},
     *      summary="admin withdraw overview",
     *      description="Returns withdraw data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter <b>(1 = today, 2 = current week, 3 = current month, 4 = current year )</b>
                 <br> - type <b>(1 = hotels, 2 = Flight, 3 = Car, 4 = Tour )</b> *required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="type", type="int", example="1"),
     *              @OA\Property(property="id_business", type="int", example="1"),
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
            'filter',
            'type',
            'id_business'
        ]);

        $filter = $requestData['filter'] ?? 3;
        $type = $requestData['type'] ?? null;
        $id_business = $requestData['id_business'] ?? null;

        if (!$id_business) return ResultHelpers::errors('id_business is required', 400, false);
        if ($type === 1) {
            $partner = HotelBusiness::where('soft_delete', 0)->where('status', 1)->where('id_hotel_business', $id_business);
            $hotel = Hotel::where('id_hotel_business', $id_business)->first();
            $booking = HotelBooking::where('soft_delete', 0)->where('status', '<', 4)->where('id_hotel', $hotel->id_hotel);
        } else if ($type === 2) {
            $booking = FlightBooking::where('soft_delete', 0);
        } else if ($type === 3) {
            $partner = CarBusiness::where('soft_delete', 0)->where('status', 1)->where('id_car_business', $id_business);
            $carFleet = CarBusinessFleet::where('id_car_business', $id_business)->get();
            $fleetIds = $carFleet->pluck('id_car_business_fleet')->toArray();
            $booking = CarBooking::where('soft_delete', 0)
                ->whereIn('id_car_business_fleet', $fleetIds)
                ->where('status', '<', 4);
        } else if ($type === 4) {
            $booking = TourBooking::where('soft_delete', 0)->where('status', '<', 4);
        }


        if ($filter === 1) {
            $type === 1 && $booking->whereDate('hotel_booking.checkin', now());
            $type === 2 && $booking->whereDate('flight_booking.created_at', now());
            $type === 3 && $booking->whereDate('car_booking.pickup_date_time', now());
            $type === 4 && $booking->whereDate('tour_booking.start_date', now());

            if ($type === 1 || $type === 3) {
                $partner->whereDate('updated_at', now());
            }

            $LastFromFilter = Carbon::now()->subDay();
            $firstDate = $LastFromFilter->copy()->startOfDay()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfDay()->toDateString();
        } else if ($filter === 2) {
            $type === 1 && $booking->whereBetween('hotel_booking.checkin', [now()->startOfWeek(), now()->endOfWeek()]);
            $type === 2 && $booking->whereBetween('flight_booking.created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            $type === 3 && $booking->whereBetween('car_booking.pickup_date_time', [now()->startOfWeek(), now()->endOfWeek()]);
            $type === 4 && $booking->whereBetween('tour_booking.start_date', [now()->startOfWeek(), now()->endOfWeek()]);

            if ($type === 1 || $type === 3) {
                $partner->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            }

            $LastFromFilter = Carbon::now()->subWeek();
            $firstDate = $LastFromFilter->copy()->startOfWeek()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfWeek()->toDateString();
        } else if ($filter === 3) {
            $type === 1 && $booking->whereYear('hotel_booking.checkin', now()->year)
                ->whereMonth('hotel_booking.checkin', now()->month);
            $type === 2 && $booking->whereYear('flight_booking.created_at', now()->year)
                ->whereMonth('flight_booking.created_at', now()->month);
            $type === 3 && $booking->whereYear('car_booking.pickup_date_time', now()->year)
                ->whereMonth('car_booking.pickup_date_time', now()->month);
            $type === 4 && $booking->whereYear('tour_booking.start_date', now()->year)
                ->whereMonth('tour_booking.start_date', now()->month);

            if ($type === 1 || $type === 3) {
                $partner->whereYear('created_at', now()->year)
                    ->whereMonth('created_at', now()->month);
            }

            $LastFromFilter = Carbon::now()->subMonth();
            $firstDate = $LastFromFilter->copy()->startOfMonth()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfMonth()->toDateString();
        } else if ($filter === 4) {
            $type === 1 && $booking->whereYear('hotel_booking.checkin', now()->year);
            $type === 2 && $booking->whereYear('flight_booking.created_at', now()->year);
            $type === 3 && $booking->whereYear('car_booking.pickup_date_time', now()->year);
            $type === 4 && $booking->whereYear('tour_booking.start_date', now()->year);

            if ($type === 1 || $type === 3) {
                $partner->whereYear('created_at', now()->year);
            }

            $LastFromFilter = Carbon::now()->subYear();
            $firstDate = $LastFromFilter->copy()->startOfYear()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfYear()->toDateString();
        }

        $type === 1 &&  $totalPrice = $booking->sum('price_amount');
        $type === 3 && $totalPrice = $booking->sum('total_price');
        $type === 4 &&  $totalPrice = $booking->sum('total_price');


        $type !== 2 &&  $data['earning_summary'] = $totalPrice > 0 ? round($totalPrice, 2) : 0;
        $data['total_booking'] = $booking->count();

        if ($type === 1 || $type === 3) {
            $data['partner_active'] = $partner->count();
        }

        $hotelBookingLast = HotelBooking::where('soft_delete', 0)
            ->where('status', '<', 4)
            ->whereDate('checkin', ">=", $firstDate)
            ->whereDate('checkin', "<=", $endDate);

        $flightBookingLast = FlightBooking::where('soft_delete', 0)
            ->whereDate('created_at', $firstDate)
            ->whereDate('created_at', $endDate);

        $carBookingLast = CarBooking::where('soft_delete', 0)
            ->where('status', '<', 4)
            ->whereDate('pickup_date_time', $firstDate)
            ->whereDate('pickup_date_time', $endDate);

        $tourBookingLast = TourBooking::where('soft_delete', 0)
            ->where('status', '<', 4)
            ->whereDate('start_date', $firstDate)
            ->whereDate('start_date', $endDate);

        $customerLast = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->whereDate('created_at', $firstDate)
            ->whereDate('created_at', $endDate);

        if ($type === 1) {
            $totalEarnings = $hotelBookingLast->sum('price_amount');
        } else if ($type === 3) {
            $totalEarnings = $carBookingLast->sum('total_price');
        } else if ($type === 4) {
            $totalEarnings = $tourBookingLast->sum('total_price');
        } else {
            $totalEarnings = 0;
        }

        $booking->groupBy('id_customer');
        $total_customer = count($booking->get());

        $data['total_customer'] = $total_customer;

        //  $data['earning_summary_percentage'] = $totalEarnings !== 0 ? round((($data['earning_summary'] - $totalEarnings)  / $totalEarnings * 100), 2) : 0;

        //  $totalBooking =  $carBookingLast->count();
        //  $data['total_booking_percentage'] = $totalBooking !== 0 ? round((($data['total_booking'] - $totalBooking) / $totalBooking * 100), 2) : 0;

        //  $totalCustomer = $customerLast->count();
        //  $data['active_user_percentage'] =  $totalCustomer !== 0 ? round((($data['active_user'] - $totalCustomer) / $totalCustomer) * 100, 2) : 0;

        if ($filter === 2) {
            $start_date_week = Carbon::now()->startOfWeek();
            $end_date_week = Carbon::now()->endOfWeek();
            $days = [];

            while ($start_date_week->lte($end_date_week)) {
                $day['start'] = $start_date_week->toDateString();
                $day['end'] = $start_date_week->copy()->endOfDay()->toDateString();
                $days[] = $day;
                $start_date_week->addDay();
            }

            $dailyOverview = [];

            foreach ($days as $dayKey => $day) {
                if ($type === 1) {
                    $hotel = Hotel::where('id_hotel_business', $id_business)->first();
                    $currentBooking = HotelBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->where('id_hotel', $hotel->id_hotel)
                        ->whereDate('checkin', '>=', $day['start'])
                        ->whereDate('checkin', '<=', $day['end'])
                        ->count();
                } else if ($type === 2) {
                    $currentBooking = FlightBooking::where('soft_delete', 0)
                        ->whereDate('created_at', '>=', $day['start'])
                        ->whereDate('created_at', '<=', $day['end'])
                        ->count();
                } else if ($type === 3) {
                    $carFleet = CarBusinessFleet::where('id_car_business', $id_business)->get();
                    $fleetIds = $carFleet->pluck('id_car_business_fleet')->toArray();
                    $currentBooking = CarBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereIn('id_car_business_fleet', $fleetIds)
                        ->whereDate('pickup_date_time', '>=', $day['start'])
                        ->whereDate('pickup_date_time', '<=', $day['end'])
                        ->count();
                } else if ($type === 4) {
                    $currentBooking = TourBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereDate('start_date', '>=', $day['start'])
                        ->whereDate('start_date', '<=', $day['end'])
                        ->count();
                }

                array_push($dailyOverview, ["day_" . ($dayKey + 1) => $currentBooking]);
            }

            $data['earning_overview'] = $dailyOverview;
        }

        //earning perweeks current month
        $start_date_month = Carbon::now()->startOfMonth();
        $end_date_month = (clone $start_date_month)->endOfMonth();
        $weeks = [];

        if ($filter === 3) {
            while ($start_date_month->lte($end_date_month)) {
                $week['start'] = $start_date_month->toDateTimeString();
                $week['end'] = (clone $start_date_month)->endOfWeek()->toDateTimeString();
                $weeks[] = $week;
                $start_date_month->addWeek()->startOfWeek();
            }

            $earningMonthlyOverview = [];
            foreach ($weeks as $weekKey => $week) {
                if ($type === 1) {
                    $hotel = Hotel::where('id_hotel_business', $id_business)->first();
                    $currentBooking =  HotelBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->where('id_hotel', $hotel->id_hotel)
                        ->whereDate('checkin', '>=', $week['start'])
                        ->whereDate('checkin', '<=', $week['end'])
                        ->count();
                } else if ($type === 2) {
                    $currentBooking = FlightBooking::where('soft_delete', 0)
                        ->whereDate('created_at', '>=', $week['start'])
                        ->whereDate('created_at', '<=', $week['end'])
                        ->count();
                } else if ($type === 3) {
                    $carFleet = CarBusinessFleet::where('id_car_business', $id_business)->get();
                    $fleetIds = $carFleet->pluck('id_car_business_fleet')->toArray();
                    $currentBooking = CarBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereIn('id_car_business_fleet', $fleetIds)
                        ->whereDate('pickup_date_time', '>=', $week['start'])
                        ->whereDate('pickup_date_time', '<=', $week['end'])
                        ->count();
                } else if ($type === 4) {
                    $currentBooking = TourBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereDate('start_date', '>=', $week['start'])
                        ->whereDate('start_date', '<=', $week['end'])
                        ->count();
                }

                array_push($earningMonthlyOverview, ["week_" . $weekKey + 1 => $currentBooking]);
            }
            $data['earning_overview'] = $earningMonthlyOverview;
        }

        if ($filter === 4) {

            $earningYearlyOverview = [
                'January' =>  '',
                'February' => '',
                'March' => '',
                'April' => '',
                'May' => '',
                'June' => '',
                'July' => '',
                'August' => '',
                'September' => '',
                'October' => '',
                'November' => '',
                'December' => ''
            ];

            foreach ($earningYearlyOverview as $month => $value) {
                $monthNumber = array_search($month, array_keys($earningYearlyOverview)) + 1;

                if ($type === 1) {
                    $hotel = Hotel::where('id_hotel_business', $id_business)->first();
                    $monthBooking = HotelBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->where('id_hotel', $hotel->id_hotel)
                        ->whereYear('checkin', now()->year)
                        ->whereMonth('checkin', $monthNumber)
                        ->sum('price_amount');
                } else if ($type === 3) {
                    $carFleet = CarBusinessFleet::where('id_car_business', $id_business)->get();
                    $fleetIds = $carFleet->pluck('id_car_business_fleet')->toArray();
                        $monthBooking = CarBooking::where('soft_delete', 0)
                            ->whereIn('id_car_business_fleet', $fleetIds)
                            ->where('status', '<', 4)
                            ->whereYear('pickup_date_time', now()->year)
                            ->whereMonth('pickup_date_time', $monthNumber)
                            ->sum('total_price');
                } else if ($type === 4) {
                    $monthBooking = TourBooking::where('soft_delete', 0)
                        ->whereYear('start_date', now()->year)
                        ->whereMonth('start_date', $monthNumber)
                        ->sum('total_price');
                }

                $type !== 2 && $earningYearlyOverview[$month] = round($monthBooking, 2);
            }

            $data['earning_overview'] = $earningYearlyOverview;
        }

        // bar chart last 6 month
        $currentMonth = Carbon::now()->startOfMonth();
        $sixMonthsAgo = $currentMonth->copy()->subMonths(6)->startOfMonth();

        $months = [];
        $currentDate = $sixMonthsAgo->copy();

        while ($currentDate->lte($currentMonth)) {
            $months[$currentDate->format('F')] = $currentDate->copy();
            $currentDate->addMonth();
        }

        foreach ($months as $key => $month) {

            if ($type === 1) {
                $hotel = Hotel::where('id_hotel_business', $id_business)->first();
                $bookingData = HotelBooking::where('checkin', '>=', $month)
                    ->where('id_hotel', $hotel->id_hotel)
                    ->whereDate('checkin', '<=', $month)->count();
                $months[$key] =  $bookingData;
            } else if ($type === 2) {
                $bookingData = FlightBooking::where('created_at', '>=', $month)
                    ->whereDate('created_at', '<=', $month)->count();
                $months[$key] =  $bookingData;
            } else if ($type === 3) {
                $carFleet = CarBusinessFleet::where('id_car_business', $id_business)->get();
                $fleetIds = $carFleet->pluck('id_car_business_fleet')->toArray();
                $bookingData = CarBooking::where('pickup_date_time', '>=', $month)
                    ->whereIn('id_car_business_fleet', $fleetIds)
                    ->whereDate('pickup_date_time', '<=', $month)->count();
                $months[$key] =  $bookingData;
            } else if ($type === 4) {
                $bookingData = TourBooking::where('start_date', '>=', $month)
                    ->whereDate('start_date', '<=', $month)->count();
                $months[$key] =  $bookingData;
            }
        }

        $data['earning_bar_chart'] = $months;

        return ResultHelpers::success($data, 200, true);
    }
}
