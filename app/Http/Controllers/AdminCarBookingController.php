<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CarBooking;
use Illuminate\Http\Request;

class AdminCarBookingController extends Controller
{

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\get(
     *      path="/admin-car-booking/summary",
     *      operationId="adaminCarBookingSummary",
     *      tags={"Admin Car Booking"},
     *      summary="Admin Car Booking Summary data",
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

        $bookings = CarBooking::get(['total_price', 'status']);
        $summary = [
            'total_revenue' => (int)$bookings->sum('total_price'),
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
     * @OA\Post(
     *      path="/admin-car-booking/data",
     *      operationId="adminCarBookingData",
     *      tags={"Admin Car Booking"},
     *      summary="admin car booking data",
     *      description="Returns admin car booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter (1 = today, 2 = weekly, 3 = monthly, 4 = current year) <br>
                 - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)",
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

        $data = CarBooking::where('soft_delete', 0);
        if ($filter) {
            if ($filter === 1) {
                $data->whereDate('car_booking.updated_at', now());
            } else if ($filter === 2) {
                $data->whereBetween('car_booking.updated_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $data->whereYear('car_booking.updated_at', now()->year)
                    ->whereMonth('car_booking.updated_at', now()->month);
            }
        }
        if ($status) {
            $data->where('status', $status);
        }
        $data = $data->select([
            'id_car_booking',
            'fullname',
            'pickup',
            'pickup_date_time',
            'dropoff',
            'dropoff_date_time',
            'status'
        ])->paginate($show_per_page);

        return ResultHelpers::success($data, 200, true);
    }
}
