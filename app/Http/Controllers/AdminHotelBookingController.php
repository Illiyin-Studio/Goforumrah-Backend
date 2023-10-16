<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\HotelBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminHotelBookingController extends Controller
{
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

        $bookings = HotelBooking::get();
        return ResultHelpers::success($bookings, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-hotel-booking/ongoing",
     *      operationId="adminHotelBookingOngoing",
     *      tags={"Admin Hotel Booking"},
     *      summary="Show ongoing hotel booking",
     *      description="Returns ongoing hotel booking Data",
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

    public function onGoing()
    {
        $bookings = HotelBooking::where('status', 1)->get();
        return ResultHelpers::success($bookings, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-hotel-booking/complete",
     *      operationId="adminHotelBookingComplete",
     *      tags={"Admin Hotel Booking"},
     *      summary="Show hotel booking complete data",
     *      description="Returnshotel booking  complete Data",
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

    public function complete()
    {
        $bookings = HotelBooking::where('status', 2)->get();
        return ResultHelpers::success($bookings, 200, true);
    }
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-hotel-booking/canceled",
     *      operationId="adminHotelBookingCanceled",
     *      tags={"Admin Hotel Booking"},
     *      summary="Show hotel booking canceled data",
     *      description="Returnshotel booking canceled Data",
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

    public function canceled()
    {
        $bookings = HotelBooking::where('status', 4)->get();
        return ResultHelpers::success($bookings, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-booking/filter",
     *      operationId="adminHotelBookingFilter",
     *      tags={"Admin Hotel Booking"},
     *      summary="show hotel booking by weekly, monthly and yearly",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>filter_by</b> is <b>required</b><br>
                - example key : <b>'week'</b>, <b>'month'</b> and <b>'year'</b> <br>
     * ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter_by", type="string", example="week/month/year"),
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

    public function filter(Request $request)
    {

        $requestData = $request->only(['filter_by']);
        $filter_by = $requestData['filter_by'] ?? null;

        if (!$filter_by) {
            return ResultHelpers::errors('filter_by is required', 400, false);
        }

        $currentDate = Carbon::now();
        $currentWeekStartDate = now()->startOfWeek();
        $currentWeekEndDate = now()->endOfWeek();
        $month = $currentDate->month;
        $year = $currentDate->year;

        if ($filter_by === 'week') {
            $bookings = HotelBooking::whereBetween('created_at', [$currentWeekStartDate, $currentWeekEndDate])->get();
        } elseif ($filter_by === 'month') {
            $bookings = HotelBooking::whereMonth('created_at', $month)->get();
        } elseif ($filter_by === 'year') {
            $bookings = HotelBooking::whereYear('created_at', $year)->get();
        } else {
            return ResultHelpers::errors('filter_by must be week/month/year', 400, false);
        }
        if (count($bookings) === 0) {
            return ResultHelpers::errors("bookings by $filter_by is empty", 400, false);
        }
        return ResultHelpers::success($bookings, 200, true);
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
