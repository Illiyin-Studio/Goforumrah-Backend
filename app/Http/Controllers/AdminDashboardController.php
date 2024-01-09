<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CarBooking;
use App\Models\CarBusiness;
use App\Models\CarBusinessFleet;
use App\Models\CarReview;
use App\Models\Customer;
use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\HotelReview;
use App\Models\FlightBooking;
use App\Models\HotelBusiness;
use App\Models\TourBooking;
use App\Models\TourPackage;
use App\Models\TourReview;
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
        $hotelBooking = HotelBooking::where('soft_delete', 0)->where('status', '<', 4);
        $carBooking = CarBooking::where('soft_delete', 0)->where('status', '<', 4);

        $totalPriceHotel = $hotelBooking->sum('price_amount');
        $totalPriceCar = $carBooking->sum('total_price');

        $currentMonth = Carbon::now()->format('m');

        $data['total_revenue'] = round($totalPriceHotel + $totalPriceCar, 2);

        $totalCustomer = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)->count();

        $data['total_customer'] = $totalCustomer;

        $totalPartner = Customer::where('soft_delete', 0)
            ->where('type_customer', 2)->count();

        $data['total_partner'] = $totalPartner;

        //hotel last month
        $totalRevenueHotelLastMonth = HotelBooking::where('soft_delete', 0)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())->sum('price_amount');

        //car last month
        $totalRevenueCarLastMonth = CarBooking::where('soft_delete', 0)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())->sum('total_price');

        $totalRevenueLastMonth = $totalRevenueHotelLastMonth + $totalRevenueCarLastMonth;

        //customer last month
        $totalCustomerLastMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())->count();

        //partner last month
        $totalPartnerLastMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 2)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())->count();

        //hotel current month
        $totalRevenueHotelMonth = HotelBooking::where('soft_delete', 0)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', $currentMonth)->sum('price_amount');

        //car current month
        $totalRevenueCarMonth = CarBooking::where('soft_delete', 0)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', $currentMonth)->sum('total_price');

        $totalRevenueMonth = $totalRevenueHotelMonth + $totalRevenueCarMonth;

        //customer current month
        $totalCustomerMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', $currentMonth)->count();

        //partner current month
        $totalPartnerMonth = Customer::where('soft_delete', 0)
            ->where('type_customer', 2)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', $currentMonth)->count();

        $totalRevenueMonthPercentage = ($totalRevenueMonth - $totalRevenueLastMonth);
        $totalCustomerMonthPercentage = ($totalCustomerMonth - $totalCustomerLastMonth);
        $totalPartnerMonthPercentage = ($totalPartnerMonth - $totalPartnerLastMonth);

        $data['total_revenue_percentage']  = ($totalRevenueMonthPercentage > 0 && $totalRevenueLastMonth > 0) ? round($totalRevenueMonthPercentage / $totalRevenueLastMonth * 100, 2) : 0;
        $data['total_customer_percentage'] = ($totalCustomerMonthPercentage > 0 && $totalCustomerLastMonth > 0) ? round($totalCustomerMonthPercentage / $totalCustomerLastMonth  * 100, 2) : 0;
        $data['total_partner_percentage'] = ($totalPartnerMonthPercentage > 0 && $totalPartnerLastMonth > 0) ? round($totalPartnerMonthPercentage / $totalPartnerLastMonth  * 100, 2) : 0;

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
                 - filter <b>(1 = today, 2 = current week, 3 = current month, 4 = current year )</b>
                <br> - type <b>(1 = hotels, 2 = Flight, 3 = Car, 4 = Tour )</b> *required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="type", type="int", example="1"),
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
            'filter',
            'type'
        ]);

        $filter = $requestData['filter'] ?? 3;
        $type = $requestData['type'] ?? null;

        if ($type === 1) {
            $booking = HotelBooking::where('soft_delete', 0)->where('status', '<', 4);
            $partner = HotelBusiness::where('soft_delete', 0)->where('status', 1);
        } else if ($type === 2) {
            $booking = FlightBooking::where('soft_delete', 0);
        } else if ($type === 3) {
            $booking = CarBooking::where('soft_delete', 0)->where('status', '<', 4);
            $partner = CarBusiness::where('soft_delete', 0)->where('status', 1);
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

        $data['earning_summary_percentage'] = $totalEarnings !== 0 ? round((($data['earning_summary'] - $totalEarnings)  / $totalEarnings * 100), 2) : 0;

        $totalBooking =  $carBookingLast->count();
        $data['total_booking_percentage'] = $totalBooking !== 0 ? round((($data['total_booking'] - $totalBooking) / $totalBooking * 100), 2) : 0;

        $totalCustomer = $customerLast->count();
        $data['active_user_percentage'] =  $totalCustomer !== 0 ? round((($data['active_user'] - $totalCustomer) / $totalCustomer) * 100, 2) : 0;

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
                    $currentBooking = HotelBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereDate('checkin', '>=', $day['start'])
                        ->whereDate('checkin', '<=', $day['end'])
                        ->count();
                } else if ($type === 2) {
                    $currentBooking = FlightBooking::where('soft_delete', 0)
                        ->whereDate('created_at', '>=', $day['start'])
                        ->whereDate('created_at', '<=', $day['end'])
                        ->count();
                } else if ($type === 3) {
                    $currentBooking = CarBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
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
                    $currentBooking =  HotelBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereDate('checkin', '>=', $week['start'])
                        ->whereDate('checkin', '<=', $week['end'])
                        ->count();
                } else if ($type === 2) {
                    $currentBooking = FlightBooking::where('soft_delete', 0)
                        ->whereDate('created_at', '>=', $week['start'])
                        ->whereDate('created_at', '<=', $week['end'])
                        ->count();
                } else if ($type === 3) {
                    $currentBooking = CarBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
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
                    $monthBooking = HotelBooking::where('soft_delete', 0)
                        ->where('status', '<', 4)
                        ->whereYear('checkin', now()->year)
                        ->whereMonth('checkin', $monthNumber)
                        ->sum('price_amount');
                } else if ($type === 3) {
                    $monthBooking = CarBooking::where('soft_delete', 0)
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
                $bookingData = HotelBooking::where('checkin', '>=', $month)
                    ->whereDate('checkin', '<=', $month)->count();
                $months[$key] =  $bookingData;
            } else if ($type === 2) {
                $bookingData = FlightBooking::where('created_at', '>=', $month)
                    ->whereDate('created_at', '<=', $month)->count();
                $months[$key] =  $bookingData;
            } else if ($type === 3) {
                $bookingData = CarBooking::where('pickup_date_time', '>=', $month)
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


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-dashboard/monthly-report",
     *      operationId="adminDashboardMonthlyReport",
     *      tags={"Admin Dashboard"},
     *      summary="admin dashboard Monthly report",
     *      description="Returns Monthly report",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                <br> - type <b>(1 = hotels, 2 = Flight, 3 = Car, 4 = Tour )</b> *required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="type", type="int", example="1"),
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

    public function monthlyReport(Request $request)
    {
        $requestData = $request->only([
            'type'
        ]);

        $type = $requestData['type'] ?? null;

        if (!$type) return ResultHelpers::errors('type data required', 400, false);

        $dataType = [
            'modelName' => null,
            'date' => null,
            'priceField' => null,
        ];

        if ($type === 2) return ResultHelpers::errors('This type is not yet available', 400, false);

        if ($type === 1) {
            $dataType = [
                'modelName' => Hotel::class,
                'date' => 'created_at',
                'modelBookingName' => HotelBooking::class,
                'dateBooking' => 'checkin',
                'priceField' => 'price_amount',
            ];
            $total_partner = HotelBusiness::where('soft_delete', 0)->count();
        } else if ($type === 3) {
            $dataType = [
                'modelName' => CarBusinessFleet::class,
                'date' => 'created_at',
                'modelBookingName' => CarBooking::class,
                'dateBooking' => 'pickup_date_time',
                'priceField' => 'total_price',
            ];
            $total_partner = CarBusiness::where('soft_delete', 0)->count();
        } else if ($type === 4) {
            $dataType = [
                'modelName' => TourPackage::class,
                'date' => 'created_at',
                'modelBookingName' => TourBooking::class,
                'dateBooking' => 'start_date',
                'priceField' => 'total_price',
            ];
            $total_partner = null;
        }

        $data['total_properties'] = $dataType['modelName']::where('soft_delete', 0)->count();

        $data['booking'] = $dataType['modelBookingName']::where('soft_delete', 0)->count();

        $data['transaction_revenue'] = round($dataType['modelBookingName']::where('soft_delete', 0)
            ->where('status', '<', 4)->sum($dataType['priceField']), 2);

        $data['total_partner'] = $total_partner;


        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/customer-satisfaction",
     *      operationId="adminDashboardSatisfaction",
     *      tags={"Admin Dashboard"},
     *      summary="Show Customer Satisfaction data",
     *      description="Returns Customer Satisfaction",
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

    public function customerSatisfaction()
    {

        $totalHotelReview = HotelReview::pluck('star');
        $totalCarReview = CarReview::pluck('star');
        $totalTourReview = TourReview::pluck('star');
        $performanceScore = (round($totalHotelReview->merge($totalCarReview)->merge($totalTourReview)->avg(), 2) / 5) * 10;

        $data['performance_score'] = $performanceScore;

        $lastTotalHotelReview = HotelReview::whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())
            ->pluck('star');
        $LastTotalCarReview = CarReview::whereYear('created_at', now()->year)
            ->whereMonth('created_at', Carbon::now()->subMonth())
            ->pluck('star');

        $LastPerformanceScore = (round($lastTotalHotelReview->merge($LastTotalCarReview)->avg(), 2) / 5) * 10;

        $performanceScorePercentage = ($performanceScore - $LastPerformanceScore);
        $data['performance_score_percentage'] = ($performanceScorePercentage > 0 && $LastPerformanceScore > 0) ? round(($performanceScorePercentage / $LastPerformanceScore) * 100, 2) : 0;

        $customer = Customer::where('soft_delete', 0)
            ->where('type_customer', 1)
            ->count();

        $carReviewExcellent = CarReview::where('star', 5)->count();
        $hotelReviewExcellent = HotelReview::where('star', 5)->count();

        $data['excellent_customer'] = $carReviewExcellent + $hotelReviewExcellent;
        $data['excellent_customer_percentage'] = round(($data['excellent_customer'] / $customer) * 100, 2);

        $carReviewVeryGood = CarReview::whereBetween('star', [4, 5])->count();
        $hotelReviewVeryGood = HotelReview::whereBetween('star', [4, 5])->count();

        $data['very_good_customer'] = $carReviewVeryGood + $hotelReviewVeryGood;
        $data['very_good_customer_percentage'] = round(($data['very_good_customer'] / $customer) * 100, 2);

        $carReviewGood = CarReview::whereBetween('star', [3, 4])->count();
        $hotelReviewGood = HotelReview::whereBetween('star', [3, 4])->count();

        $data['good_customer'] = $carReviewGood + $hotelReviewGood;
        $data['good_customer_percentage'] = round(($data['good_customer'] / $customer) * 100, 2);

        $carReviewPoor = CarReview::whereBetween('star', [2, 3])->count();
        $hotelReviewPoor = HotelReview::whereBetween('star', [2, 3])->count();

        $data['poor_customer'] = $carReviewPoor + $hotelReviewPoor;
        $data['poor_customer_percentage'] = round(($data['poor_customer'] / $customer) * 100, 2);

        $carReviewPoor = CarReview::whereBetween('star', [2, 3])->count();
        $hotelReviewPoor = HotelReview::whereBetween('star', [2, 3])->count();

        $data['poor_customer'] = $carReviewPoor + $hotelReviewPoor;
        $data['poor_customer_percentage'] = round(($data['poor_customer'] / $customer) * 100, 2);

        $carReviewVeryPoor = CarReview::whereBetween('star', [0, 2])->count();
        $hotelReviewVeryPoor = HotelReview::whereBetween('star', [0, 2])->count();

        $data['very_poor_customer'] = $carReviewVeryPoor + $hotelReviewVeryPoor;
        $data['very_poor_customer_percentage'] = ($data['very_poor_customer'] > 0 && $customer > 0) ? round(($data['very_poor_customer'] / $customer) * 100, 2) : 0;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/latest-booking",
     *      operationId="adminDashboardLatestBooking",
     *      tags={"Admin Dashboard"},
     *      summary="Show latest booking data",
     *      description="Return latest booking data",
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

    public function latestBooking()
    {
        $hotelBooking = HotelBooking::where('hotel_booking.soft_delete', 0)
            ->rightJoin('hotel', 'hotel_booking.id_hotel', '=', 'hotel.id_hotel')
            ->where('hotel_booking.status', '<', 4)
            ->orderBy('hotel_booking.checkin', 'desc')
            ->take(2)
            ->select([
                'hotel_booking.id_hotel_booking as order_id',
                'hotel_booking.checkin as date',
                'hotel_booking.fullname',
                'hotel.street_address as address',
                'hotel_booking.adult_count',
                'hotel_booking.children_count',
                'hotel_booking.status',
                'hotel_booking.price_amount as total_price'
            ])->selectRaw("'hotel' as booking_type")->get();

        $carBooking = CarBooking::where('soft_delete', 0)
            ->where('status', '<', 4)
            ->orderBy('pickup_date_time', 'desc')
            ->take(2)
            ->select([
                'id_car_booking as order_id',
                'pickup_date_time as date',
                'fullname',
                'pickup as address',
                'status',
                'total_price as total_price'
            ])->selectRaw("'car' as booking_type")->get();

        $hotelBooking = $hotelBooking->map(function ($item) {
            return [
                'order_id' => $item['order_id'],
                'date' => $item['date'],
                'fullname' => $item['fullname'],
                'address' => $item['address'] ?? null,
                'status' => $item['status'],
                'adult_count' => $item['adult_count'],
                'children_count' => $item['children_count'],
                'total_price' => $item['total_price'],
                'booking_type' => $item['booking_type'],
            ];
        });

        $carBooking = $carBooking->map(function ($item) {
            return [
                'order_id' => $item['order_id'],
                'date' => $item['date'],
                'fullname' => $item['fullname'],
                'address' => $item['address'],
                'status' => $item['status'],
                'total_price' => $item['total_price'],
                'booking_type' => $item['booking_type'],
            ];
        });

        $data = $hotelBooking->merge($carBooking);

        return ResultHelpers::success($data, 200, true);
    }
}
