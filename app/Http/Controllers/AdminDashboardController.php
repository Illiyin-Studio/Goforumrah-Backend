<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CarBooking;
use App\Models\Customer;
use App\Models\HotelBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/summary",
     *      operationId="adminDashboardSummary",
     *      tags={"Admin Dashboard"},
     *      summary="Show data summary of admin dashboard",
     *      description="Retursn summary data total revenue, total customer, visitors, total partner",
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

    public function summary()
    {
        $hotelBooking = HotelBooking::where('sBt_delete$', 0)->where('status', '<', 4);
        $carBooking = CarBooking::where('soft_delete', 0)->where('status', '<', 4);

        $priceHotel = $hotelBooking->select('price_amount')->get();
        $priceCar = $carBooking->select('total_price')->get();
        $totalPriceHotel = 0;
        $totalPriceCar = 0;

        foreach ($priceHotel as $price) {
            $totalPriceHotel += $price->price_amount;
        }

        foreach ($priceCar as $price) {
            $totalPriceCar += $price->total_price;
        }

        $currentMonth = Carbon::now()->format('m');

        $data['total_revenue'] = round($totalPriceHotel + $totalPriceCar, 2);

        $totalCustomer = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)->count();

        $data['total_customer'] = $totalCustomer;

        $totalPartner = Customer::where('soft_delete', 0)
            ->where('type_customer', 2)->count();

        $data['total_partner'] = $totalPartner;

        $totalCustomerLastMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())->count();

        $totalPartnerLastMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 2)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())->count();

        $totalCustomerMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', $currentMonth)->count();

        $totalPartnerMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 2)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', $currentMonth)->count();

        $data['total_customer_percentage'] = ($totalCustomerMonth / $totalCustomerLastMonth) * 100;
        $data['total_partner_percentage'] = ($totalPartnerMonth / $totalPartnerLastMonth) * 100;

        return ResultHelpers::success($data, 200, false);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-dashboard/booking-overview",
     *      operationId="adminDashboardBookingOverview",
     *      tags={"Admin Dashboard"},
     *      summary="admin dashboard booking overview",
     *      description="Returns booking overview for dashboard",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter <b>(1 = today, 2 = current week, 3 = current month, 4 = current year )</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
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

    public function bookingOverview(Request $request)
    {
        $requestData = $request->only([
            'filter'
        ]);

        $filter = $requestData['filter'] ?? 3;

        $hotelBooking = HotelBooking::where('soft_delete', 0)->where('status', '<', 4);
        $carBooking = CarBooking::where('soft_delete', 0)->where('status', '<', 4);
        $customer = Customer::where('soft_delete', 0)->where('type_customer', 1);

        if ($filter === 1) {
            $hotelBooking->whereDate('hotel_booking.checkin', now());
            $carBooking->whereDate('car_booking.pickup_date_time', now());
            $customer->whereDate('customer.updated_at', now());
            $LastFromFilter = Carbon::now()->subDay();
            $firstDate = $LastFromFilter->copy()->startOfDay()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfDay()->toDateString();
        } else if ($filter === 2) {
            $hotelBooking->whereBetween('hotel_booking.checkin', [now()->startOfWeek(), now()->endOfWeek()]);
            $carBooking->whereBetween('car_booking.pickup_date_time', [now()->startOfWeek(), now()->endOfWeek()]);
            $customer->whereBetween('customer.created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            $LastFromFilter = Carbon::now()->subWeek();
            $firstDate = $LastFromFilter->copy()->startOfWeek()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfWeek()->toDateString();
        } else if ($filter === 3) {
            $hotelBooking->whereYear('hotel_booking.checkin', now()->year)
                ->whereMonth('hotel_booking.checkin', now()->month);
            $carBooking->whereYear('car_booking.pickup_date_time', now()->year)
                ->whereMonth('car_booking.pickup_date_time', now()->month);
            $customer->whereYear('customer.created_at', now()->year)
                ->whereMonth('customer.created_at', now()->month);
            $LastFromFilter = Carbon::now()->subMonth();
            $firstDate = $LastFromFilter->copy()->startOfMonth()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfMonth()->toDateString();
        } else if ($filter === 4) {
            $hotelBooking->whereYear('hotel_booking.checkin', now()->year);
            $carBooking->whereYear('car_booking.pickup_date_time', now()->year);
            $customer->whereYear('customer.created_at', now()->year);
            $LastFromFilter = Carbon::now()->subYear();
            $firstDate = $LastFromFilter->copy()->startOfYear()->toDateString();
            $endDate = $LastFromFilter->copy()->endOfYear()->toDateString();
        }

        $totalPriceHotel = $hotelBooking->sum('price_amount');
        $totalPriceCar = $carBooking->sum('total_price');

        $data['earning_summary'] = round($totalPriceHotel + $totalPriceCar, 2);
        $data['total_booking'] = $hotelBooking->count() + $carBooking->count();
        $data['active_user'] = $customer->count();

        $hotelBookingLast = HotelBooking::where('soft_delete', 0)
            ->where('status', '<', 4)
            ->whereDate('checkin', ">=", $firstDate)
            ->whereDate('checkin', "<=", $endDate);

        $carBookingLast = CarBooking::where('soft_delete', 0)
            ->where('status', '<', 4)
            ->whereDate('pickup_date_time', $firstDate)
            ->whereDate('pickup_date_time', $endDate);

        $customerLast = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->whereDate('created_at', $firstDate)
            ->whereDate('created_at', $endDate);

        $totalEarnings = $hotelBookingLast->sum('price_amount') + $carBookingLast->sum('total_price');
        $data['earning_summary_percentage'] = $totalEarnings !== 0 ? round(($data['earning_summary'] / $totalEarnings * 100),) : 0;

        $totalBooking = $hotelBookingLast->count() + $carBookingLast->count();
        $data['total_booking_percentage'] = $totalBooking !== 0 ? round(($data['total_booking'] / $totalBooking * 100), 2) : 0;

        $totalCustomer = $customerLast->count();
        $data['active_user_percentage'] =  $totalCustomer !== 0 ? round(($data['active_user'] / $totalCustomer) * 100, 2) : 0;

        //earning perweeks current month
        $start_date_month = Carbon::now()->startOfMonth();
        $end_date_month = (clone $start_date_month)->endOfMonth();
        $weeks = [];

        while ($start_date_month->lte($end_date_month)) {
            $week['start'] = $start_date_month->toDateTimeString();
            $week['end'] = (clone $start_date_month)->endOfWeek()->toDateTimeString();
            $weeks[] = $week;
            $start_date_month->addWeek()->startOfWeek();
        }

        $bookingBar = [];
        foreach ($weeks as $weekKey => $week) {
            $hotelBookingCurentMonth =  HotelBooking::where('soft_delete', 0)
                ->where('status', '<', 4)
                ->whereDate('checkin', '>=', $week['start'])
                ->whereDate('checkin', '<=', $week['end'])
                ->count();

            array_push($bookingBar, ["week_" . $weekKey + 1 => $hotelBookingCurentMonth]);
        }

        $data['booking_bar_chart'] = $bookingBar;


        $earning_overview = [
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

        foreach ($earning_overview as $month => $value) {
            $monthNumber = array_search($month, array_keys($earning_overview)) + 1;

            $total_booking_hotel = HotelBooking::where('soft_delete', 0)
                ->where('status', '<', 4)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', $monthNumber)
                ->sum('price_amount');

            $earning_overview[$month] = round($total_booking_hotel, 2);
        }

        $data['earning_overview'] = $earning_overview;

        return ResultHelpers::success($data, 200, true);
    }
}
