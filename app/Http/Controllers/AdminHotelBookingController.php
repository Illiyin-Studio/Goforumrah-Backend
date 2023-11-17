<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\HotelBooking;
use App\Models\HotelLayout;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminHotelBookingController extends Controller
{

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\post(
     *      path="/admin-hotel-booking/show-all",
     *      operationId="adminHotelBookingShowAll",
     *      tags={"Admin Hotel Booking"},
     *      summary="Show all hotel booking",
     *      description="Returns all hotel booking Data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)",
     *          required=true,
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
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

    public function showAll(Request $request)
    {

        $requestData = $request->only(['show_per_page']);

        $show_per_page = $requestData['show_per_page'] ?? 10;

        $hotelBooking = HotelBooking::where('hotel_booking.soft_delete', 0)
            ->rightJoin('customer', 'hotel_booking.id_customer', '=', 'customer.id_customer')
            ->rightJoin('hotel', 'hotel_booking.id_hotel', '=', 'hotel.id_hotel')
            ->rightJoin('hotel_layout', 'hotel_booking.id_hotel', '=', 'hotel_layout.id_hotel')
            ->select([
                'hotel_booking.id_hotel_booking',
                'hotel.id_hotel',
                'customer.agency_name as customer_name',
                'hotel.property_name as hotel_name',
                'hotel_layout.room_type',
                'hotel.street_address',
                'hotel_booking.checkin',
                'hotel_booking.status',
                DB::raw('(SELECT SUM(number_of_room) FROM hotel_layout WHERE id_hotel = hotel.id_hotel) as total_room')
            ])
            ->paginate($show_per_page);

        return ResultHelpers::success($hotelBooking, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-hotel-booking/summary",
     *      operationId="adminHotelBookingSummary",
     *      tags={"Admin Hotel Booking"},
     *      summary="Show Summary hotel booking",
     *      description="Returns hotel booking Data",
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

        $bookings = HotelBooking::get(['price_amount', 'status']);
        $summary = [
            'total_revenue' => (int)$bookings->sum('price_amount'),
            'total_booking' => (int)$bookings->count(),
            'booking_canceled' => (int)$bookings->where('status', 4)->count(),
            'booking_complete' => (int)$bookings->where('status', 2)->count(),
        ];

        $summary['total_revenue'] = number_format($summary['total_revenue'], 2);

        foreach (['total_revenue', 'total_booking', 'booking_canceled', 'booking_complete'] as $key) {
            $summary["percentage_{$key}"] = ((int)$summary[$key] / $summary['total_booking']) * 100;
        }

        $summary['percentage_total_revenue'] = ((int)$summary['total_revenue'] / $summary['total_booking']) * 100;
        $summary['percentage_total_booking'] = ($summary['total_booking'] / $summary['total_booking']) * 100;
        $summary['percentage_booking_canceled'] = ($summary['booking_canceled'] / $summary['total_booking']) * 100;
        $summary['percentage_booking_complete'] = ($summary['booking_complete'] / $summary['total_booking']) * 100;

        return ResultHelpers::success($summary, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-hotel-booking/show-all",
     *      operationId="adminHotelBookingShowAll",
     *      tags={"Admin Hotel Booking"},
     *      summary="Show all hotel booking",
     *      description="Returns all hotel booking Data",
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

     public function showAll()
     {
         $bookings = HotelBooking::where('soft_delete', 0)
            ->orderBy('id_hotel_booking', 'DESC')
            ->with(['Hotel', 'HotelLayout'])
            ->get();
         return ResultHelpers::success($bookings, 200, true);
     }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-booking/data",
     *      operationId="adminHotelBookingData",
     *      tags={"Admin Hotel Booking"},
     *      summary="admin hotel booking data",
     *      description="Returns admin hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter (1 = today, 2 = weekly, 3 = monthly, 4 = current year)<br>
                 - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)<br>
                 - remove <b>status<b> and <b>filter<b> to show all hotel booking data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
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

    public function data(Request $request)
    {
        $requestData = $request->only([
            'status',
            'filter',
            'show_per_page'
        ]);

        $filter = $requestData['filter'] ?? null;
        $status = $requestData['status'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = HotelBooking::where('soft_delete', 0);
        if ($filter) {
            if ($filter === 1) {
                $data->whereDate('hotel_booking.updated_at', now());
            } else if ($filter === 2) {
                $data->whereBetween('hotel_booking.updated_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $data->whereYear('hotel_booking.updated_at', now()->year)
                    ->whereMonth('hotel_booking.updated_at', now()->month);
            }
        }
        if ($status) {
            $data->where('status', $status);
        }
        $data = $data->with(['Hotel', 'HotelLayout']);
        $data = $data->paginate($show_per_page);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-booking/show",
     *      operationId="adminHotelBookingShow",
     *      tags={"Admin Hotel Booking"},
     *      summary="show hotel booking details",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_hotel_booking</b> is <b>required</b><br>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="10"),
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
        $requestData = $request->only(['id_hotel_booking']);
        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;

        if (!$id_hotel_booking) return ResultHelpers::errors('id_hotel_booking is required', 400, false);

        $bookings = HotelBooking::find($id_hotel_booking);
        if (!$bookings) return ResultHelpers::errors('hotel booking not found', 400, false);

        return ResultHelpers::success($bookings, 200, true);
    }
}
