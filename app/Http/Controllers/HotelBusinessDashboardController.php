<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\HotelLayout;

class HotelBusinessDashboardController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-dashboard/overview",
     *      operationId="overviewHotelBusinessDashboard",
     *      tags={"Hotel Business Dashboard"},
     *      summary="Show overview hotel business dashboard",
     *      description="Returns overview hotel business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required to retrieve data by Hotel ID
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled),
                <br> - Reservation status (1 = Departure, 2 = Arrival, 3 = Stay-over)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="reservation_status", type="int", example="1"),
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
            'id_hotel',
            'reservation_status',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $reservation_status = $requestData['reservation_status'] ?? null;

        $hotel = Hotel::find($id_hotel);
        if (!$hotel) return ResultHelpers::errors('Hotel not found.', 400, false);
        if (!$reservation_status) return ResultHelpers::errors('Reservation status is required.', 400, false);

        $now = Carbon::now();
        if ($reservation_status == 1) {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.reservation_status', 0)
                ->whereDate('hotel_booking.checkin', '>', $now->copy()->format('Y-m-d'))
                ->where('hotel_booking.soft_delete', 0)
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', 'DESC')
                ->get();
        } else if ($reservation_status == 2) {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.reservation_status', 0)
                ->whereDate('hotel_booking.checkin', $now->copy()->format('Y-m-d'))
                ->where('hotel_booking.soft_delete', 0)
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', 'DESC')
                ->get();
        } else {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.reservation_status', 1)
                ->where('hotel_booking.soft_delete', 0)
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.room_number',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', 'DESC')
                ->get();
        }

        foreach ($data as $key => $value) {
            $night = Carbon::parse($value->checkin)->diff(Carbon::parse($value->checkout))->days;
            $night == 0 && $night = 1;
            $value['night_count'] = $night;
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-dashboard/latest-booking",
     *      operationId="latestBookingHotelBusinessDashboard",
     *      tags={"Hotel Business Dashboard"},
     *      summary="Show latest booking hotel business dashboard",
     *      description="Returns latest booking hotel business dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required to retrieve data by Hotel ID
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled),
                <br> - Reservation status (1 = Departure, 2 = Arrival, 3 = Stay-over)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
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
    public function latestBooking(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;

        $hotel = Hotel::find($id_hotel);
        if (!$hotel) return ResultHelpers::errors('Hotel not found.', 400, false);

        $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
            ->where('hotel_booking.soft_delete', 0)
            ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
            ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
            ->select([
                'hotel_booking.id_hotel_booking',
                'hotel_booking.guest_title',
                'hotel_booking.guest_fullname',
                'hotel_booking.checkin',
                'hotel_booking.checkout',
                'hotel_booking.status',
                'hotel_booking.adult_count',
                'hotel_booking.children_count',
                'hotel_booking.reservation_status',
                'hotel_booking.price_amount',
                'hotel_booking.created_at as reservation_book_date',
                'hotel_layout.room_type',
                'hotel_policies.checkin_from as arrival_checkin',
                'hotel_policies.checkout_from as arrival_checkout',
            ])
            ->orderBy('hotel_booking.id_hotel_booking', 'DESC')
            ->limit(5)
            ->get();


        foreach ($data as $key => $value) {
            $night = Carbon::parse($value->checkin)->diff(Carbon::parse($value->checkout))->days;
            $night == 0 && $night = 1;
            $value['night_count'] = $night;
        }

        return ResultHelpers::success($data, 200, true);
    }
}
