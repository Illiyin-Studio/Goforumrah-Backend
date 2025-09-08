<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CustomerPersonal;
use App\Models\HotelBooking;
use App\Models\HotelBusiness;
use App\Models\HotelLayout;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminHotelBookingController extends Controller
{

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\get(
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

        $hotelBooking = HotelBooking::where('hotel_booking.soft_delete', 0)
            ->leftJoin('customer', 'hotel_booking.id_customer', '=', 'customer.id_customer')
            ->leftJoin('hotel', 'hotel_booking.id_hotel', '=', 'hotel.id_hotel')
            ->leftJoin('hotel_layout', 'hotel_booking.id_hotel', '=', 'hotel_layout.id_hotel')
            ->select([
                'hotel_booking.id_hotel_booking',
                'hotel.id_hotel',
                'customer.agency_name as customer_name',
                'hotel.property_name as hotel_name',
                'hotel_layout.room_type',
                'hotel.street_address',
                'hotel_booking.adult_count',
                'hotel_booking.children_count',
                'hotel_booking.checkin',
                'hotel_booking.status',
                DB::raw('(SELECT SUM(number_of_room) FROM hotel_layout WHERE id_hotel = hotel.id_hotel) as total_room')
            ])
            ->latest('hotel_booking.updated_at')
            ->groupBy('id_hotel_booking')
            ->get();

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
            'booking_complete' => (int)HotelBooking::whereIn('status', [2, 6])->whereDate('checkout', '<=', Carbon::now())->count()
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
     *      path="/admin-hotel-booking/data",
     *      operationId="adminHotelBookingData",
     *      tags={"Admin Hotel Booking"},
     *      summary="admin hotel booking data",
     *      description="Returns admin hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter (1 = today, 2 = weekly, 3 = monthly, 4 = current year)<br>
                 - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)<br>
                 - complete : status =(status 6) or ( reservation_status = 2) <br>
                 - remove <b>status</b> and <b>filter</b> to show all hotel booking data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="string", example="hotel"),
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
     *              @OA\Property(property="sort", type="string", example="desc"),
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
            'search',
            'status',
            'filter',
            'sort',
            'show_per_page'
        ]);

        $search = $requestData['search'] ?? null;
        $filter = $requestData['filter'] ?? null;
        $status = $requestData['status'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = HotelBooking::where('hotel_booking.soft_delete', 0);
        if ($filter) {
            if ($filter === 1) {
                $data->whereDate('hotel_booking.created_at', now());
            } else if ($filter === 2) {
                $data->whereBetween('hotel_booking.created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $data->whereYear('hotel_booking.created_at', now()->year)
                    ->whereMonth('hotel_booking.created_at', now()->month);
            }
        }
        if ($status) {
            if ($status === 6) $data->where('hotel_booking.reservation_status', 2);
            else $data->where('hotel_booking.status', $status);
        }

        if ($search) {
            $data->where(function ($query) use ($search) {
                $query->where('hotel.property_name', 'LIKE', "%$search%")
                    ->orWhere('customer_personal.fullname',  'LIKE', "%$search%")
                    ->orWhere('hotel_layout.room_type', 'LIKE', "%$search%")
                    ->orWhere('hotel.street_address', 'LIKE', "%$search%")
                    ->orWhere('hotel_booking.checkin', 'LIKE', "%$search%");
            });
        }

        $data = $data->leftJoin('customer_personal', 'hotel_booking.id_customer', '=', 'customer_personal.id_customer')
            ->leftJoin('hotel', 'hotel_booking.id_hotel', '=', 'hotel.id_hotel')
            ->leftJoin('hotel_layout', 'hotel_booking.id_hotel', '=', 'hotel_layout.id_hotel')
            ->select([
                'hotel_booking.id_hotel_booking',
                'hotel.id_hotel',
                'customer_personal.fullname as customer_name',
                'hotel.property_name as hotel_name',
                'hotel_layout.room_type',
                'hotel.street_address',
                'hotel_booking.adult_count',
                'hotel_booking.children_count',
                'hotel_booking.checkin',
                'hotel_booking.status',
                'hotel_booking.reservation_status',
                DB::raw('(SELECT SUM(number_of_room) FROM hotel_layout WHERE id_hotel = hotel.id_hotel) as total_room')
            ])
            ->orderBy('hotel_booking.id_hotel_booking', $sort)
            ->groupBy('hotel_booking.id_hotel_booking');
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

        $booking = HotelBooking::leftJoin('hotel', 'hotel_booking.id_hotel', '=', 'hotel.id_hotel')
            ->with(['HotelPhoto' => function ($query) {
                $query->select('id_hotel', 'photo')->where('soft_delete', 0)->first();
            }])
            ->select([
                'hotel_booking.id_hotel_booking',
                'hotel_booking.id_customer',
                'hotel.id_hotel_business',
                'hotel.id_hotel',
                'hotel.property_name as hotel_name',
                'hotel_booking.checkin',
                'hotel_booking.checkout',
                'hotel.street_address',
                'hotel_booking.status',
                'hotel_booking.adult_count',
                'hotel_booking.children_count',
                'hotel_booking.note',
                'hotel_booking.room_number',
                'hotel_booking.price_amount',
                DB::raw('(SELECT SUM(number_of_room) FROM hotel_layout WHERE id_hotel = hotel.id_hotel) as total_room')
            ])->find($id_hotel_booking);

        if (!$booking) return ResultHelpers::errors('hotel booking not found', 400, false);

        $data['booking_details'] = $booking;

        $customer = CustomerPersonal::where('soft_delete', 0)
            ->select([
                'profile_photo',
                'fullname',
                'email',
                'phone'
            ])
            ->where('id_customer', $booking->id_customer)
            ->first();

        $data['booking_customer'] = $customer;

        $hotelBusiness = HotelBusiness::select([
            'username',
            'email',
            'phone',
        ])->find($booking->id_hotel_business);


        $data['hotel_business'] = $hotelBusiness;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-booking/update-status",
     *      operationId="adminHotelBookingUpdateStatus",
     *      tags={"Admin Hotel Booking"},
     *      summary="admin Hotel booking Update Status",
     *      description="Returns admin Hotel booking Update status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_hotel_booking is required <br>
                 - - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled, 5 = suspend, 6 = completed )<br>
                 - <b>note = </b> admin note for booking suspend status <br>
                 - soft_delete ( 1 = delete ) <br>
                 - remove <b>status</b> to delete booking <br>
                 - remove <b>soft_delete</b> to update status booking",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="2"),
     *              @OA\Property(property="note", type="string", example="customers don't pay"),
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

    public function updateStatus(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'status',
            'note',
            'soft_delete'
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $status = $requestData['status'] ?? null;
        $note = $requestData['note'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if (!$id_hotel_booking) return ResultHelpers::errors('id_hotel_booking required', 400, false);

        $hotelBooking = HotelBooking::find($id_hotel_booking);
        if (!$hotelBooking) return ResultHelpers::errors('Hotel Booking Not found', 400, false);

        if ($status) {
            if ($status ===  6) {
                $message = 'The booking has been completed';
                $hotelBooking->checkout = now()->format('Y-m-d H:i:s');
            } else if ($status ===  4) {
                $message = 'The booking has been cancelled';
            } else if ($status === 5) {
                $hotelBooking->admin_note = $note;
                $message = 'Booking has been suspended';
            }
            $hotelBooking->status = $status;
        }

        if ($soft_delete !== null) {
            $hotelBooking->soft_delete = $soft_delete;

            $soft_delete === 1 && $message = 'The Booking Has Been Deleted';
            $soft_delete === 0 && $message = 'The Booking Has Been Actived';
        }

        $hotelBooking->save();
        return ResultHelpers::success($message, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-booking/delete",
     *      operationId="adminHotelBookingDelete",
     *      tags={"Admin Hotel Booking"},
     *      summary="Delete hotel booking (soft delete)",
     *      description="Soft delete hotel booking data by setting soft_delete field to 1",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_hotel_booking</b> is <b>required</b><br>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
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

    public function delete(Request $request)
    {
        $requestData = $request->only(['id_hotel_booking']);
        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;

        if (!$id_hotel_booking) return ResultHelpers::errors('id_hotel_booking is required', 400, false);

        $hotelBooking = HotelBooking::find($id_hotel_booking);
        if (!$hotelBooking) return ResultHelpers::errors('Hotel Booking not found', 400, false);

        $hotelBooking->soft_delete = 1;
        $hotelBooking->save();

        return ResultHelpers::success('Hotel booking has been deleted successfully', 200, true);
    }
}
