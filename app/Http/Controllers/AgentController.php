<?php

namespace App\Http\Controllers;

use App\Helpers\EmailTemplateHelpers;
use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

use Illuminate\Support\Facades\Storage;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Twilio\Rest\Client;

use App\Models\Customer;
use App\Models\AuthenticationToken;
use App\Models\CarBooking;
use App\Models\CarBusiness;
use App\Models\CarBusinessFleet;
use App\Models\CustomerPersonal;
use App\Models\FlightBooking;
use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\HotelFacilities;
use App\Models\HotelLayout;
use App\Models\HotelLayoutPhoto;
use App\Models\TourBooking;
use Illuminate\Support\Facades\DB;

class AgentController extends Controller
{

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent-home/summary",
     *      operationId="HomeAgentSummary",
     *      tags={"Agent Home"},
     *      summary="agent home summary data",
     *      description="Returns agent summary data",
     *    *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_agent required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1")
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
    public function HomeSummary(Request $request)
    {
        $requestData = $request->only(['id_agent']);
        $id_agent = $requestData['id_agent'] ?? null;

        if (!$id_agent) return ResultHelpers::errors('id_agent required', 400, false);
        else $agent = Customer::where('type_customer', 2)->where('soft_delete', 0)->find($id_agent);
        if (!$agent) return ResultHelpers::errors('agent not found', 400, false);
        $tourBooking = TourBooking::where('soft_delete', 0)->where('id_customer', $id_agent);
        $carBooking = CarBooking::where('soft_delete', 0)->where('id_customer', $id_agent);
        $hotelBooking = HotelBooking::where('soft_delete', 0)->where('id_customer', $id_agent);

        $data['total_transaction'] = $tourBooking->sum('total_price') + $carBooking->sum('total_price') + $hotelBooking->sum('price_amount');
        $data['total_booking'] = count($tourBooking->get()) + count($carBooking->get()) + count($hotelBooking->get());
        $data['complete_booking'] = count($tourBooking->where('status', 5)->get()) + count($carBooking->where('dropoff_date_time', '<', now()->format('Y-m-d H:i:s'))->get()) + count($hotelBooking->where('reservation_status', 2)->get());

        return resultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent-home/sales-overview",
     *      operationId="homeAgentSalesOverview",
     *      tags={"Agent Home"},
     *      summary="home agent sales overview by yearly data",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_agent required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1"),
     *              @OA\Property(property="year", type="int", example="2024"),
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

    public function HomeSalesOverview(Request $request)
    {
        $requestData = $request->only(['id_agent', 'year']);
        $id_agent = $requestData['id_agent'] ?? null;
        $year = $requestData['year'] ?? null;

        if (!$id_agent) return ResultHelpers::errors('id_agent required', 400, false);
        else $agent = Customer::where('type_customer', 2)->where('soft_delete', 0)->find($id_agent);
        if (!$agent) return ResultHelpers::errors('agent not found', 400, false);

        $sales_overview = [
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


        foreach ($sales_overview as $month => $value) {
            $monthNumber = array_search($month, array_keys($sales_overview)) + 1;

            $total_booking_hotel = HotelBooking::where('soft_delete', 0)
                ->where('status', '!=', 4)
                ->where('id_customer', $id_agent)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->count();

            $total_booking_car = CarBooking::where('soft_delete', 0)
                ->where('status', '!=', 4)
                ->where('id_customer', $id_agent)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->count();

            $total_booking_tour = TourBooking::where('soft_delete', 0)
                ->where('status', '!=', 4)
                ->where('id_customer', $id_agent)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->count();

            $total_booking_flight = FlightBooking::where('soft_delete', 0)
                ->where('id_customer', $id_agent)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->count();

            $sales_overview[$month] = $total_booking_hotel + $total_booking_car + $total_booking_tour + $total_booking_flight;
        }

        return ResultHelpers::success($sales_overview, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent-home/booking-type",
     *      operationId="homeAgentBookingType",
     *      tags={"Agent Home"},
     *      summary="home agent booking data by type",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_agent required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1"),
     *              @OA\Property(property="year", type="int", example="2024"),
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

    public function HomeBookingType(Request $request)
    {
        $requestData = $request->only(['id_agent', 'year']);
        $id_agent = $requestData['id_agent'] ?? null;
        $year = $requestData['year'] ?? null;

        if (!$id_agent) return ResultHelpers::errors('id_agent required', 400, false);
        else $agent = Customer::where('type_customer', 2)->where('soft_delete', 0)->find($id_agent);
        if (!$agent) return ResultHelpers::errors('agent not found', 400, false);

        $tourBooking = TourBooking::where('soft_delete', 0)->where('id_customer', $id_agent)->whereYear('created_at', $year);
        $carBooking = CarBooking::where('soft_delete', 0)->where('id_customer', $id_agent)->whereYear('created_at', $year);
        $hotelBooking = HotelBooking::where('soft_delete', 0)->where('id_customer', $id_agent)->whereYear('created_at', $year);
        $flightBooking = FlightBooking::where('soft_delete', 0)->where('id_customer', $id_agent)->whereYear('created_at', $year);

        $data['tour_booking'] = $tourBooking->count();
        $data['car_booking'] = $carBooking->count();
        $data['hotel_booking'] = $hotelBooking->count();
        $data['flight_booking'] = $flightBooking->count();
        $data['total_booking'] =  $data['tour_booking'] + $data['car_booking'] + $data['hotel_booking'] + $data['flight_booking'];


        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent-home/booking-list",
     *      operationId="homeAgentBookingList",
     *      tags={"Agent Home"},
     *      summary="home agent booking data list table",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_agent required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1")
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

    public function HomeBookingList(Request $request)
    {
        $requestData = $request->only(['id_agent', 'year']);
        $id_agent = $requestData['id_agent'] ?? null;
        $year = $requestData['year'] ?? null;

        if (!$id_agent) return ResultHelpers::errors('id_agent required', 400, false);
        else $agent = Customer::where('type_customer', 2)->where('soft_delete', 0)->find($id_agent);
        if (!$agent) return ResultHelpers::errors('agent not found', 400, false);
        $agentDetail = CustomerPersonal::where('id_customer', $id_agent)->first();

        $tourBooking = TourBooking::where('soft_delete', 0)->where('id_customer', $id_agent)
            ->select([
                'id_tour_booking as id',
                'start_date as date',
                DB::raw('"Tour Package" as booking_type'),
                'total_price',
                'status',
                DB::raw('"NULL" as reservation_status'),
                'created_at'
            ])
            ->get();


        $carBooking = CarBooking::where('soft_delete', 0)->where('id_customer', $id_agent)
            ->select([
                'id_car_booking as id',
                'pickup_date_time as date',
                DB::raw('"car" as booking_type'),
                'total_price',
                'status',
                'reservation_status',
                'created_at'
            ])
            ->get();

        $hotelBooking = HotelBooking::where('soft_delete', 0)->where('id_customer', $id_agent)
            ->select([
                'id_hotel_booking as id',
                'checkin as date',
                DB::raw('"Hotel" as booking_type'),
                'price_amount as total_price',
                'status',
                'reservation_status',
                'created_at'
            ])
            ->get();


        $data = [];
        foreach ($tourBooking as $tour) {
            $tour->agent_name = $agentDetail ? $agentDetail->fullname : $agent->name;
            $tour->agent_address = $agentDetail ? $agentDetail->address : 'null';
            array_push($data, $tour);
        }
        foreach ($carBooking as $car) {
            $car->agent_name = $agentDetail ? $agentDetail->fullname : $agent->name;
            $car->agent_address = $agentDetail ? $agentDetail->address : 'null';
            array_push($data, $car);
        }
        foreach ($hotelBooking as $hotel) {
            $hotel->agent_name = $agentDetail ? $agentDetail->fullname : $agent->name;
            $hotel->agent_address = $agentDetail ? $agentDetail->address : 'null';
            array_push($data, $hotel);
        }

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent-report/data",
     *      operationId="agentReportData",
     *      tags={"Agent"},
     *      summary="agent report data by booking type",
     *      description="Returns booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_agent required <br>
                - booking_type : (1 = hotel, 2 = flight, 3 = car, 4 = tour) <br>
                - booking_status : (1 = all, 2 = ongoing, 3 = completed, 4 = canceled) <br>
                - filter : (1 = today, 2 = this week, 3 = this month, 4 = this year)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1"),
     *              @OA\Property(property="booking_type", type="int", example="1"),
     *              @OA\Property(property="booking_status", type="int", example="1"),
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="search", type="string", example="rifaldi tour")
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

    public function ReportData(Request $request)
    {
        $requestData = $request->only([
            'id_agent',
            'booking_type',
            'booking_status',
            'filter',
            'search'
        ]);

        $id_agent = $requestData['id_agent'] ?? null;
        $booking_type = $requestData['booking_type'] ?? null;
        $booking_status = $requestData['booking_status'] ?? null;
        $filter = $requestData['filter'] ?? null;
        $search = $requestData['search'] ?? null;

        if (!$id_agent) return ResultHelpers::errors('id_agent required', 400, false);
        else $agent = Customer::where('type_customer', 2)->where('soft_delete', 0)->find($id_agent);
        if (!$agent) return ResultHelpers::errors('agent not found', 400, false);
        $agentDetail = CustomerPersonal::where('id_customer', $id_agent)->first();

        if ($booking_type == 1) {
            $booking = HotelBooking::where('hotel_booking.soft_delete', 0)
                ->rightJoin('hotel', 'hotel_booking.id_hotel', '=', 'hotel.id_hotel')
                ->where('hotel_booking.id_customer', $id_agent)
                ->where(function ($query) use ($booking_status) {
                    $booking_status == 2 && $query->whereIn('hotel_booking.status', [0, 1])->whereIn('hotel_booking.reservation_status', [0, 1]);
                    $booking_status == 3 && $query->whereIn('hotel_booking.status', [2, 6])->orWhere('hotel_booking.reservation_status', 2);
                    $booking_status == 4 && $query->orWhereIn('hotel_booking.status', [3, 4])->orWhere('hotel_booking.reservation_status', 3);
                })
                ->where(function ($query) use ($search) {
                    $search && $query->where('hotel_booking.fullname', 'like', "%$search%")
                        ->orWhere('hotel_booking.guest_fullname', 'like', "%$search%")
                        ->orWhere('hotel_booking.checkin', 'like', "%$search%")
                        ->orWhere('hotel_booking.checkout', 'like', "%$search%")
                        ->orWhere('hotel_booking.price_amount', 'like', "%$search%");
                })
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.title',
                    'hotel_booking.fullname',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'hotel.property_name',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.price_amount'

                ]);

            $bookingModel = 'hotel_booking';
        }

        if ($booking_type == 2) {
            $booking = FlightBooking::where('soft_delete', 0)
                ->where('id_customer', $id_agent);
        }

        if ($booking_type == 3) {
            $booking = CarBooking::where('car_booking.soft_delete', 0)
                ->rightJoin('car_business_fleet', 'car_booking.id_car_business_fleet', '=', 'car_business_fleet.id_car_business_fleet')
                ->where('car_booking.id_customer', $id_agent)
                ->where(function ($query) use ($booking_status) {
                    $booking_status == 2 && $query->whereIn('car_booking.status', [0, 1])->whereDate('car_booking.pickup_date_time', '>=', now());
                    $booking_status == 3 && $query->where('car_booking.status', 2)->whereDate('car_booking.dropoff_date_time', '<=', now());
                    $booking_status == 4 && $query->where('car_booking.status', 4);
                })->where(function ($query) use ($search) {
                    $search && $query->where('car_booking.fullname', 'like', "%$search%")
                        ->orWhere('car_booking.email', 'like', "%$search%")
                        ->orWhere('car_booking.phone', 'like', "%$search%")
                        ->orWhere('car_booking.pickup', 'like', "%$search%")
                        ->orWhere('car_booking.pickup_date_time', 'like', "%$search%")
                        ->orWhere('car_booking.dropoff', 'like', "%$search%")
                        ->orWhere('car_booking.dropoff_date_time', 'like', "%$search%")
                        ->orWhere('car_booking.total_price', 'like', "%$search%")
                        ->orWhere('car_booking.passenger_title', 'like', "%$search%")
                        ->orWhere('car_booking.passenger_firstname', 'like', "%$search%")
                        ->orWhere('car_booking.passenger_lastname', 'like', "%$search%")
                        ->orWhere('car_booking.personal_request', 'like', "%$search%");
                });

            $bookingModel = 'car_booking';
        }

        if ($booking_type == 4) {
            $booking = TourBooking::where('tour_booking.soft_delete', 0)
                ->rightJoin('tour_package', 'tour_booking.id_tour_package', '=', 'tour_package.id_tour_package')
                ->where('tour_booking.id_customer', $id_agent)
                ->where(function ($query) use ($booking_status) {
                    $booking_status == 2 && $query->whereIn('tour_booking.status', [0, 1, 2]);
                    $booking_status == 3 && $query->where('tour_booking.status', 5);
                    $booking_status == 4 && $query->whereIn('tour_booking.status', [3, 4]);
                })->where(function ($query) use ($search) {
                    $search && $query->where('tour_booking.fullname', 'like', "%$search%")
                        ->orWhere('tour_booking.email_address', 'like', "%$search%")
                        ->orWhere('tour_booking.firstname', 'like', "%$search%")
                        ->orWhere('tour_booking.lastname', 'like', "%$search%")
                        ->orWhere('tour_booking.phone_number', 'like', "%$search%")
                        ->orWhere('tour_booking.special_requirement', 'like', "%$search%")
                        ->orWhere('tour_booking.start_date', 'like', "%$search%")
                        ->orWhere('tour_booking.end_date', 'like', "%$search%")
                        ->orWhere('tour_booking.total_price', 'like', "%$search%");
                });

            $bookingModel = 'tour_booking';
        }

        if ($filter) {
            if ($filter === 1) {
                $booking->whereDate("$bookingModel.created_at", now());
            } else if ($filter === 2) {
                $booking->whereBetween("$bookingModel.created_at", [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $booking->whereYear("$bookingModel.created_at", now()->year)
                    ->whereMonth("$bookingModel.created_at", now()->month);
            }
        }

        $booking = $booking->get();

        if ($booking_type == 2) {
            foreach ($booking as $book) {
                $book->customer = $agent;
            }
        }
        return ResultHelpers::success($booking, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent-report/detail",
     *      operationId="agentReportDetail",
     *      tags={"Agent"},
     *      summary="agent report detail data",
     *      description="Returns booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_booking required <br>
                - booking_type : (1 = hotel, 2 = flight, 3 = car, 4 = tour) = ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="int", example="1"),
     *              @OA\Property(property="booking_type", type="int", example="1"),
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

    public function ReportBookingDetail(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
            'booking_type'
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $booking_type = $requestData['booking_type'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('id_booking required', 400, false);
        if (!$booking_type) return ResultHelpers::errors('booking_type required', 400, false);
        if ($booking_type == 1) {
            $booking = HotelBooking::find($id_booking);
            if (!$booking) return ResultHelpers::errors('hotel booking not found', 400, false);

            $hotel = Hotel::find($booking->id_hotel);
            $hotel_layout = HotelLayout::find($booking->id_hotel_layout);
            $hotel_layout_photo = HotelLayoutPhoto::where('soft_delete', 0)->where('id_hotel_layout', $booking->id_hotel_layout)->get();
            $hotel_facilities = HotelFacilities::where('soft_delete', 0)->where('id_hotel', $booking->id_hotel)->first();
            $customer = Customer::find($booking->id_customer);
            $customer_detail = CustomerPersonal::where('id_customer', $booking->id_customer)->first();

            $booking->hotel = $hotel;
            $booking->hotel_layout = $hotel_layout;
            $booking->hotel_layout_photo = $hotel_layout_photo;
            $booking->hotel_facilities = $hotel_facilities;
            $booking->customer = $customer;
            $booking->customer->detail = $customer_detail;
        }

        if ($booking_type == 2) {
            $booking = FlightBooking::find($id_booking);
            if (!$booking) return ResultHelpers::errors('flight booking not found', 400, false);
        }

        if ($booking_type == 3) {
            $booking = CarBooking::where('car_booking.soft_delete', 0)
                ->leftJoin('car_business_fleet_photo', function ($join) {
                    $join->on('car_booking.id_car_business_fleet', '=', 'car_business_fleet_photo.id_car_business_fleet')
                        ->where('car_business_fleet_photo.soft_delete', 0);
                })
                ->rightJoin('car_business_fleet', 'car_booking.id_car_business_fleet', '=', 'car_business_fleet.id_car_business_fleet')
                ->rightJoin('car_business_location', 'car_business_fleet.id_car_business', '=', 'car_business_location.id_car_business')
                ->select([
                    'car_booking.id_car_booking',
                    'car_booking.id_customer',
                    'car_business_fleet.id_car_business',
                    'car_business_fleet_photo.photo',
                    'car_business_fleet.car_brand',
                    'car_business_fleet.model',
                    'car_business_fleet.edition',
                    'car_booking.total_day_for_rent',
                    'car_business_fleet.quantity',
                    'car_booking.pickup',
                    'car_booking.pickup_date_time',
                    'car_booking.dropoff',
                    'car_booking.dropoff_date_time',
                    'car_booking.note',
                    'car_booking.admin_note',
                    'car_business_location.location_name',
                    'car_business_location.address_line',
                    'car_booking.total_price',
                    'car_booking.status'
                ])
                ->find($id_booking);

            if (!$booking) return ResultHelpers::errors('car booking not found', 400, false);

            if ($booking->photo) {
                $booking->photo = $booking->photo && strpos($booking->photo, 'http') === 0
                    ? $booking->photo
                    : ($booking->photo !== null ? Storage::disk('public')->url($booking->photo) : null);
            }

            $customer = CustomerPersonal::where('soft_delete', 0)
                ->select([
                    'profile_photo',
                    'fullname',
                    'email',
                    'phone'
                ])
                ->where('id_customer', $booking->id_customer)
                ->first();

            $carBusiness = CarBusiness::where('car_business.soft_delete', 0)
                ->rightJoin('car_business_company_details', 'car_business.id_car_business', '=', 'car_business_company_details.id_car_business')
                ->select([
                    'car_business.profile_photo as profile_icon',
                    'car_business_company_details.company_name',
                    'car_business.firstname',
                    'car_business.lastname',
                    'car_business.email',
                    'car_business.phone'
                ])
                ->find($booking->id_car_business);

            if ($carBusiness->profile_icon) {
                $url_photo = Storage::disk('public')->url($carBusiness->profile_icon);
                $carBusiness->profile_icon = $url_photo;
            }

            $booking->customer = $customer;
            $booking->car_business = $carBusiness;
        }

        if ($booking_type == 4) {
            $booking = TourBooking::where('soft_delete', 0)->with(['tourPackage', 'Information', 'Photos', 'Facilities', 'tourPlan', 'tourPlanLocation', 'customer', 'tourReview'])->find($id_booking);
            if (!$booking) return ResultHelpers::errors('tour booking not found', 400, false);
        }


        return ResultHelpers::success($booking, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/store",
     *      operationId="storeAgent",
     *      tags={"Agent"},
     *      summary="Store new or update agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_agent object for create new data Agent <b>or</b>
                    <br> - Fill in the id_agent object for update data Agent
                    <br> - Empty object if you don't want to change data
                    <br> - type_login (1 = email, 2 = google, 3 = facebook, 4 = phone)
                    <br> - social_ids (get ids by login via google or facebook) if logged in by email or phone, remove this object or set it with null value
                    <br> - status (0 = need verification, 1 = verified) if create new account, remove this object or set it with null value
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1"),
     *              @OA\Property(property="type_login", type="int", example="1"),
     *              @OA\Property(property="social_ids", type="string", example=null),
     *              @OA\Property(property="agency_name", type="string", example="Solikin Agent"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
     *              @OA\Property(property="status", type="string", example=null),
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
            'id_agent',
            'type_login',
            'social_ids',
            'agency_name',
            'email',
            'phone',
            'password',
            'status',
            'soft_delete',
        ]);

        $id_agent = $requestData['id_agent'] ?? null;
        $type_login = $requestData['type_login'] ?? null;
        $social_ids = $requestData['social_ids'] ?? null;
        $agency_name = $requestData['agency_name'] ?? null;
        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_agent != null) {
            $data = Customer::find($id_agent);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            if (!$type_login) return ResultHelpers::errors('Type login must filled for new data.', 400, false);

            $data = new Customer();
            if ($type_login == 1) {
                if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);

                $usedData = Customer::where('email', $email)
                    ->first();
                if ($usedData) return ResultHelpers::errors('Email is already in use.', 400, false);
            } else if ($type_login == 2 || $type_login == 3) {
                if (!$social_ids) return ResultHelpers::errors('Social IDS must filled for new data.', 400, false);

                $usedData = Customer::where(function ($query) use ($social_ids) {
                    $query->where('gsocial_ids', $social_ids);
                    $query->orwhere('fsocial_ids', $social_ids);
                })
                    ->where('type_customer', 2)
                    ->first();

                if ($usedData) $data = $usedData;
                $data->status = $status;
            } else {
                if (!$phone) return ResultHelpers::errors('Social IDS must filled for new data.', 400, false);

                $usedData = Customer::where('phone', $phone)
                    ->where('type_customer', 2)
                    ->first();

                if ($usedData) $data = $usedData;
            }
        }

        $type_login && $data->type_login = $type_login;
        if ($social_ids) {
            if ($type_login == 2) $social_ids && $data->gsocial_ids = $social_ids;
            else if ($type_login == 3) $social_ids && $data->fsocial_ids = $social_ids;
        }
        $agency_name && $data->agency_name = $agency_name;
        $email && $data->email = $email;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $phone && $data->phone = $phone;
        $status && $data->status = $status;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->type_customer = 2;
        $data->save();

        if ($data->status == 0 && $type_login == 1) {
            $email_code = Str::random(25);
            $data->email_code = $email_code;
            $data->save();

            require base_path("vendor/autoload.php");
            $mail = new PHPMailer(true);     // Passing `true` enables exceptions

            try {
                $mail->SMTPDebug = 0;
                $mail->isSMTP();
                $mail->Host = env('MAIL_HOST');
                $mail->SMTPAuth = true;
                $mail->Username = env('MAIL_USERNAME');
                $mail->Password = env('MAIL_PASSWORD');
                $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                $mail->Port = env('MAIL_PORT');

                $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $mail->addAddress($email);
                $mail->addCC($email);
                $mail->addBCC($email);

                $mail->isHTML(true);

                $mail->Subject = 'GoforUmrah Mailer';
                $customerUrl = env("CUSTOMER_URL");
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=agent&email='$email'&code='$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'verify account');
                $mail->Body = "$emailTemplate";
                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  return ResultHelpers::success('Email has been sent.', 200, true);
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        } else if ($data->status == 0 && $type_login == 4) {
            $phone_code = strtoupper(Str::random(6));
            $data->phone_code = $phone_code;
            $data->save();

            $receiverNumber = "+6289687058734";
            $message = "This is testing Code: " . $phone_code . ", from CodeSolikin.com";

            try {
                $account_sid = env("TWILIO_SID");
                $auth_token = env("TWILIO_TOKEN");
                $twilio_number = env("TWILIO_FROM");

                $client = new Client($account_sid, $auth_token);
                $client->messages->create($receiverNumber, [
                    'from' => $twilio_number,
                    'body' => $message
                ]);

                return ResultHelpers::success('SMS Sent Successfully.', 200, true);
            } catch (Exception $e) {
                return ResultHelpers::success('Error sent SMS.', 200, true);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/email-verification/resend",
     *      operationId="emailVerificationResendAgent",
     *      tags={"Agent"},
     *      summary="Resend email verification agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to resend email code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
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
    public function emailVerificationResend(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->where('type_customer', 2)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->status == 0) {
            if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
                $email_code = Str::random(25);
                $data->email_code = $email_code;

                require base_path("vendor/autoload.php");
                $mail = new PHPMailer(true);     // Passing `true` enables exceptions

                try {
                    $mail->SMTPDebug = 0;
                    $mail->isSMTP();
                    $mail->Host = env('MAIL_HOST');
                    $mail->SMTPAuth = true;
                    $mail->Username = env('MAIL_USERNAME');
                    $mail->Password = env('MAIL_PASSWORD');
                    $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                    $mail->Port = env('MAIL_PORT');

                    $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                    $mail->addAddress($data->email);
                    $mail->addCC($data->email);
                    $mail->addBCC($data->email);

                    $mail->isHTML(true);
                
                    $mail->Subject = 'GoforUmrah Mailer';

                    $customerUrl =  env("CUSTOMER_URL");
                    $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=agent&email=$data->email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'verify account');
                    $mail->Body = "$emailTemplate";

                    // $mail->AltBody = plain text version of email body;

                    if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                    else {
                        $data->save();
                        return ResultHelpers::success('Email has been sent.', 200, true);
                    }
                } catch (Exception $e) {
                    return ResultHelpers::errors('Message could not be sent.', 400, false);
                }
            } else {
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
            }
        } else {
            return ResultHelpers::errors('Can\'t resend email code, because account was verified.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/email-verification/verify",
     *      operationId="emailVerificationVerifyAgent",
     *      tags={"Agent"},
     *      summary="Verify email verification agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> and <b>Code</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="code", type="string", example="aMsaLz31dsa)31ewq@1sdf^$kjsdnf)(#)"),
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
    public function emailVerificationVerify(Request $request)
    {
        $requestData = $request->only([
            'email',
            'code',
        ]);

        $email = $requestData['email'] ?? null;
        $code = $requestData['code'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->where('type_customer', 2)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if($data->email_code == $code && $data->status == 1){
            return ResultHelpers::success('Account already activated', 200, true);
        }
        
        if ($data->email_code == $code) {
            $data->email_code = $code;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Account successfully activate.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/forgot-password/request",
     *      operationId="forgotPasswordRequestAgent",
     *      tags={"Agent"},
     *      summary="Request email sent for forgot password agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to resend forgot password code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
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
    public function forgotPasswordRequest(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->where('type_customer', 2)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
            $forgot_code = Str::random(25);
            $data->forgot_password = $forgot_code;

            require base_path("vendor/autoload.php");
            $mail = new PHPMailer(true);     // Passing `true` enables exceptions

            try {
                $mail->SMTPDebug = 0;
                $mail->isSMTP();
                $mail->Host = env('MAIL_HOST');
                $mail->SMTPAuth = true;
                $mail->Username = env('MAIL_USERNAME');
                $mail->Password = env('MAIL_PASSWORD');
                $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                $mail->Port = env('MAIL_PORT');

                $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $mail->addAddress($data->email);
                $mail->addCC($data->email);
                $mail->addBCC($data->email);

                $mail->isHTML(true);

                $mail->Subject = 'GoforUmrah Mailer';

                $customerUrl =  env("CUSTOMER_URL");
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/reset-password?type=agent&email=$data->email&code=$forgot_code", 'Reset Password', 'To reset your password, please follow the instructions below. Enter the following code on the reset password page or click the button below if provided.', 'reset your password');
                $mail->Body = "$emailTemplate";
                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else {
                    $data->save();
                    return ResultHelpers::success('Email has been sent.', 200, true);
                }
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        } else {
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend forgot password email again.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/forgot-password/submit",
     *      operationId="forgotPasswordSubmitAgent",
     *      tags={"Agent"},
     *      summary="Submit forgot password with code agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b>, <b>Code</b>, and <b>Password</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="code", type="string", example="aMsaLz31dsa)31ewq@1sdf^$kjsdnf)(#)"),
     *              @OA\Property(property="new_password", type="string", example="solikin"),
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
    public function forgotPasswordSubmit(Request $request)
    {
        $requestData = $request->only([
            'email',
            'code',
            'new_password',
        ]);

        $email = $requestData['email'] ?? null;
        $code = $requestData['code'] ?? null;
        $new_password = $requestData['new_password'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);
        if (!$new_password) return ResultHelpers::errors('New Password must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->where('type_customer', 2)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->forgot_password == $code) {
            $check_same_password = Hash::check($new_password, $data->password);
            if ($check_same_password) return ResultHelpers::errors('Your new password must be different to previously used password.', 400, false);

            $password = Hash::make($new_password);
            $data->forgot_password = null;
            $data->password = $password;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Password has been changed.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/phone-verification/resend",
     *      operationId="phoneVerificationResendAgent",
     *      tags={"Agent"},
     *      summary="Resend phone verification agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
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
    public function phoneVerificationResend(Request $request)
    {
        $requestData = $request->only([
            'phone',
        ]);

        $phone = $requestData['phone'] ?? null;
        if (!$phone) return ResultHelpers::errors('Phone must filled.', 400, false);

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 2)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->status == 0) {
            if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
                $phone_code = strtoupper(Str::random(6));
                $data->phone_code = $phone_code;

                $receiverNumber = "+6289687058734";
                $message = "This is testing Code: " . $phone_code . ", from CodeSolikin.com";

                try {
                    $account_sid = env("TWILIO_SID");
                    $auth_token = env("TWILIO_TOKEN");
                    $twilio_number = env("TWILIO_FROM");

                    $client = new Client($account_sid, $auth_token);
                    $client->messages->create($receiverNumber, [
                        'from' => $twilio_number,
                        'body' => $message
                    ]);

                    $data->save();
                    return ResultHelpers::success('SMS Sent Successfully.', 200, true);
                } catch (Exception $e) {
                    return ResultHelpers::success('Error sent SMS.', 200, true);
                }
            } else {
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
            }
        } else {
            return ResultHelpers::errors('Can\'t resend phone code, because account was verified.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/phone-verification/verify",
     *      operationId="phoneVerificationVerifyAgent",
     *      tags={"Agent"},
     *      summary="Verify phone number agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Phone</b> and <b>Code</b> is required.<br>- Uppercase and lowercase do not matter because they are not case sensitive",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
     *              @OA\Property(property="code", type="string", example="PS0YPO"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
     *              @OA\Property(property="device_info", type="string", example="iPhone XR"),
     *              @OA\Property(property="location_info", type="string", example="East Java, Indonesia"),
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
    public function phoneVerificationVerify(Request $request)
    {
        $requestData = $request->only([
            'phone',
            'code',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $phone = $requestData['phone'] ?? null;
        $code = $requestData['code'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        if (!$phone) return ResultHelpers::errors('Phone must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 2)
            ->select([
                'id_customer',
                'phone_code',
                'status',
            ])
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->phone_code == $code) {
            $data->phone_code = null;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);


        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "agent-" . $data->id_customer;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $useragent_info && $auth_token->useragent_info = $useragent_info;
        $device_info && $auth_token->device_info = $device_info;
        $location_info && $auth_token->location_info = $location_info;
        $auth_token->online = 1;
        $auth_token->save();

        $data['phone'] = $phone;
        $data['token'] = $str_token;
        unset($data['phone_code']);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/check-account",
     *      operationId="checkAccountAgent",
     *      tags={"Agent"},
     *      summary="Check account of agent",
     *      description="Returns check account agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email or phone is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="phone", type="string", example="+628123123"),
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
    public function checkAccount(Request $request)
    {
        $requestData = $request->only([
            'email',
            'phone',
        ]);

        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;

        $data = Customer::where(function ($query) use ($email, $phone) {
            $email && $query->where('email', $email);
            $phone && $query->where('phone', $phone);
        })
            ->select([
                'id_customer',
                'email',
                'phone',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data agent not registered.', 400, false);
        else return ResultHelpers::success('Data agent already registered.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/login",
     *      operationId="loginAgent",
     *      tags={"Agent"},
     *      summary="Login of agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email is <b>required</b>
                    <br> - password is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
     *              @OA\Property(property="device_info", type="string", example="iPhone XR"),
     *              @OA\Property(property="location_info", type="string", example="East Java, Indonesia"),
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
    public function login(Request $request)
    {
        $requestData = $request->only([
            'email',
            'password',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $email = $requestData['email'] ?? null;
        $password = $requestData['password'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        $data = Customer::where('email', $email)
            ->where('type_customer', 2)
            ->select([
                'id_customer as id',
                'email',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data agent not registered.', 400, false);
        if ($data->status == 0) return ResultHelpers::errors('Account has not been verified.', 400, false);
        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "agent-" . $data->id;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $useragent_info && $auth_token->useragent_info = $useragent_info;
        $device_info && $auth_token->device_info = $device_info;
        $location_info && $auth_token->location_info = $location_info;
        $auth_token->online = 1;
        $auth_token->save();

        $data['token'] = $str_token;
        unset($data['password']);
        unset($data['status']);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/social-login",
     *      operationId="socialLoginAgent",
     *      tags={"Agent"},
     *      summary="Login with social account of agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email or phone is <b>required</b>
                    <br> - social_ids is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="phone", type="string", example="+62123123"),
     *              @OA\Property(property="gsocial_ids", type="string", example="jkasI223AKJSD"),
     *              @OA\Property(property="fsocial_ids", type="string", example="jkasI223AKJSD"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
     *              @OA\Property(property="device_info", type="string", example="iPhone XR"),
     *              @OA\Property(property="location_info", type="string", example="East Java, Indonesia"),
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
    public function socialLogin(Request $request)
    {
        $requestData = $request->only([
            'email',
            'phone',
            'gsocial_ids',
            'fsocial_ids',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $gsocial_ids = $requestData['gsocial_ids'] ?? null;
        $fsocial_ids = $requestData['fsocial_ids'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        $data = Customer::where(function ($query2) use ($email, $phone, $gsocial_ids, $fsocial_ids) {
            $email && $query2->where('email', $email);
            $phone && $query2->where('phone', $phone);
            $gsocial_ids && $query2->where('gsocial_ids', $gsocial_ids);
            $fsocial_ids && $query2->where('fsocial_ids', $fsocial_ids);
        })
            ->where('type_customer', 2)
            ->select([
                'id_customer',
                'email',
                'phone',
                'password',
                'fsocial_ids',
                'gsocial_ids',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data account not found.', 400, false);
        if ($data->status == 0) return ResultHelpers::errors('Account has not been verified.', 400, false);

        if (!$data->gsocial_ids && $gsocial_ids) $data->gsocial_ids = $gsocial_ids;
        if (!$data->fsocial_ids && $fsocial_ids) $data->fsocial_ids = $fsocial_ids;
        $data->save();

        if ($gsocial_ids && $data->gsocial_ids != $gsocial_ids) return ResultHelpers::errors('Wrong google social ids.', 400, false);
        if ($fsocial_ids && $data->fsocial_ids != $fsocial_ids) return ResultHelpers::errors('Wrong facebook social ids.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "agent-" . $data->id_customer;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $useragent_info && $auth_token->useragent_info = $useragent_info;
        $device_info && $auth_token->device_info = $device_info;
        $location_info && $auth_token->location_info = $location_info;
        $auth_token->online = 1;
        $auth_token->save();

        $data['token'] = $str_token;
        unset($data['password']);
        unset($data['status']);
        unset($data['gsocial_ids']);
        unset($data['fsocial_ids']);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/phone-login-request",
     *      operationId="phoneLoginRequestAgent",
     *      tags={"Agent"},
     *      summary="Login request with phone account of agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - phone is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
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
    public function phoneLoginRequest(Request $request)
    {
        $requestData = $request->only([
            'phone',
        ]);

        $phone = $requestData['phone'] ?? null;

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 2)
            ->first();
        if (!$data) return ResultHelpers::errors('Data agent not registered.', 400, false);

        if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
            $phone_code = strtoupper(Str::random(6));
            $data->phone_code = $phone_code;

            $receiverNumber = $data->phone;
            $message = "This is testing Code: " . $phone_code . ", from CodeSolikin.com";

            try {
                $account_sid = env("TWILIO_SID");
                $auth_token = env("TWILIO_TOKEN");
                $twilio_number = env("TWILIO_FROM");

                $client = new Client($account_sid, $auth_token);
                $client->messages->create($receiverNumber, [
                    'from' => $twilio_number,
                    'body' => $message
                ]);

                $data->save();
                return ResultHelpers::success('SMS Sent Successfully.', 200, true);
            } catch (Exception $e) {
                return ResultHelpers::success('Error sent SMS.', 200, true);
            }
        } else {
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
        }
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/agent/phone-login-verify",
     *      operationId="phoneLoginVerifyAgent",
     *      tags={"Agent"},
     *      summary="Login verify with phone account of agent",
     *      description="Returns agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - phone is <b>required</b>
                    <br> - code is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
     *              @OA\Property(property="code", type="string", example="RT92F1"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
     *              @OA\Property(property="device_info", type="string", example="iPhone XR"),
     *              @OA\Property(property="location_info", type="string", example="East Java, Indonesia"),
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
    public function phoneLoginVerify(Request $request)
    {
        $requestData = $request->only([
            'phone',
            'code',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $phone = $requestData['phone'] ?? null;
        $code = $requestData['code'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        if ($code) $code = strtoupper($code);
        $data = Customer::where('phone', $phone)
            ->select([
                'id_customer',
                'phone',
                'phone_code',
            ])
            ->first();
        if (!$data) return ResultHelpers::errors('Data agent not found.', 400, false);

        if ($code == $data->phone_code) {
            $str_token = Str::random(100);
            $expired = Carbon::now()->endOfDay();

            $auth_token = new AuthenticationToken();
            $auth_token->user_auth = "agent-" . $data->id_customer;
            $auth_token->token = $str_token;
            $auth_token->expired = $expired;
            $useragent_info && $auth_token->useragent_info = $useragent_info;
            $device_info && $auth_token->device_info = $device_info;
            $location_info && $auth_token->location_info = $location_info;
            $auth_token->online = 1;
            $auth_token->save();

            $data->phone_code = null;
            $data->status == 0 && $data->status = 1;
            $data->save();
            $data['token'] = $str_token;
            unset($data['phone_code']);

            return ResultHelpers::success($data, 200, true);
        } else {
            return ResultHelpers::errors('Wrong code.', 400, false);
        }
    }
}
