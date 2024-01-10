<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CarBooking;
use App\Models\CarBusiness;
use Illuminate\Support\Facades\Storage;
use App\Models\CustomerPersonal;
use App\Models\Email;
use App\Models\EmailPhotos;
use App\Models\EmailReply;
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
                 - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled) <br>
                 - <b>completed</b> : status = 2 and dropoff_date_time greather than current date <br>
                 - <b>ongoing</b> : status = 0, status = 1, status = 2 and pickup_date_time greater than current time <br>
                 - <b>caneled</b> : status = 4
                 ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="int", example="makkah"),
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
            'status',
            'filter',
            'show_per_page',
            'sort',
            'search'
        ]);

        $filter = $requestData['filter'] ?? null;
        $status = $requestData['status'] ?? null;
        $search = $requestData['search'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = CarBooking::where('car_booking.soft_delete', 0)
            ->leftJoin('car_business_fleet', 'car_booking.id_car_business_fleet', '=', 'car_business_fleet.id_car_business_fleet');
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

        if ($search) {
            $data->where(function ($query) use ($search) {
                $query->where('car_booking.fullname', 'like', "%$search%")
                    ->orWhere('car_booking.pickup', 'like', "%$search%")
                    ->orWhere('car_booking.pickup_date_time', 'like', "%$search%")
                    ->orWhere('car_booking.dropoff', 'like', "%$search%")
                    ->orWhere('car_booking.dropoff_date_time', 'like', "%$search%");
            });
        }
        $data = $data->select([
            'car_booking.id_car_booking',
            'car_booking.fullname',
            'car_business_fleet.car_brand',
            'car_business_fleet.model',
            'car_business_fleet.edition',
            'car_booking.pickup',
            'car_booking.pickup_date_time',
            'car_booking.dropoff',
            'car_booking.dropoff_date_time',
            'car_booking.status'
        ])
            ->orderBy('car_booking.id_car_booking', $sort)
            ->paginate($show_per_page);

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-booking/booking-details",
     *      operationId="adminCarBookingDetails",
     *      tags={"Admin Car Booking"},
     *      summary="admin car booking details",
     *      description="Returns admin car booking details",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_car_booking is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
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

    public function bookingDetails(Request $request)
    {
        $requestData = $request->only([
            'id_car_booking'
        ]);

        $id_car_booking = $requestData['id_car_booking'] ?? null;

        if (!$id_car_booking) return ResultHelpers::errors('id_car_booking is required', 400, false);

        $carBooking = CarBooking::where('car_booking.soft_delete', 0)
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
            ->find($id_car_booking);

        if (!$carBooking) return ResultHelpers::errors('car booking not found', 400, false);

        if ($carBooking->photo) {
            $carBooking->photo = $carBooking->photo && strpos($carBooking->photo, 'http') === 0
                ? $carBooking->photo
                : ($carBooking->photo !== null ? Storage::disk('public')->url($carBooking->photo) : null);
        }

        $customer = CustomerPersonal::where('soft_delete', 0)
            ->select([
                'profile_photo',
                'fullname',
                'email',
                'phone'
            ])
            ->where('id_customer', $carBooking->id_customer)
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
            ->find($carBooking->id_car_business);

        if ($carBusiness->profile_icon) {
            $url_photo = Storage::disk('public')->url($carBusiness->profile_icon);
            $carBusiness->profile_icon = $url_photo;
        }

        $data['booking_details'] = $carBooking;
        $data['customer'] = $customer;
        $data['car_business'] = $carBusiness;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-booking/update-status",
     *      operationId="adminCarBookingUpdateStatus",
     *      tags={"Admin Car Booking"},
     *      summary="admin car booking Update Status",
     *      description="Returns admin car booking Update status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_car_booking is required <br>
                 - - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled, 5 = suspend, 6 = completed )<br>
                 - <b>note = </b> admin note for booking suspend status <br>
                 - soft_delete ( 1 = delete ) <br>
                 - remove <b>status</b> to delete booking <br>
                 - remove <b>soft_delete</b> to update status booking",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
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
            'id_car_booking',
            'status',
            'note',
            'soft_delete'
        ]);

        $id_car_booking = $requestData['id_car_booking'] ?? null;
        $status = $requestData['status'] ?? null;
        $note = $requestData['note'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if (!$id_car_booking) return ResultHelpers::errors('id_car_booking required', 400, false);

        $carBooking = CarBooking::find($id_car_booking);
        if (!$carBooking) return ResultHelpers::errors('Car Booking Not found', 400, false);

        if ($status) {
            if ($status ===  6) {
                $message = 'The booking has been completed';
                $carBooking->dropoff_date_time = now()->format('Y-m-d H:i:s');
            } else if ($status ===  4) {
                $message = 'The booking has been cancelled';
            } else if ($status === 5) {
                $carBooking->admin_note = $note;
                $message = 'Booking has been suspended';
            }
            $carBooking->status = $status;
        }

        if ($soft_delete !== null) {
            $carBooking->soft_delete = $soft_delete;

            $soft_delete === 1 && $message = 'The Booking Has Been Deleted';
            $soft_delete === 0 && $message = 'The Booking Has Been Actived';
        }

        $carBooking->save();
        return ResultHelpers::success($message, 200, true);
    }
}
