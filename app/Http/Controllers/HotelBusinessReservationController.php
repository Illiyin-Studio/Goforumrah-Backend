<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\HotelLayout;
use App\Models\HotelBed;
use App\Models\HotelBookingPayment;
use App\Models\HotelBookingSpecialRequest;
use Illuminate\Support\Facades\Storage;

class HotelBusinessReservationController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/show",
     *      operationId="showHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Show hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is required to retrieve data by Hotel ID
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - Fill the reservation_type (1 = Departure, 2 = Arrival, 3 = Stay-over)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="reservation_type", type="int", example="1"),
     *              @OA\Property(property="date_from", type="string", example="2023-03-01"),
     *              @OA\Property(property="date_to", type="string", example="2023-03-31"),
     *              @OA\Property(property="search", type="string", example="solikin"),
     *              @OA\Property(property="limit", type="int", example="5"),
     *              @OA\Property(property="sort", type="string", example="desc"),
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
            'id_hotel',
            'reservation_type',
            'date_from',
            'date_to',
            'search',
            'limit',
            'sort'
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $reservation_status = $requestData['reservation_type'] ?? null;
        $date_from = $requestData['date_from'] ?? null;
        $date_to = $requestData['date_to'] ?? null;
        $search = $requestData['search'] ?? null;
        $limit = $requestData['limit'] ?? null;
        $sort = $requestData['sort'] ?? null;

        $hotel = Hotel::find($id_hotel);
        if (!$hotel) return ResultHelpers::errors('Hotel not found.', 400, false);

        $now = Carbon::now();
        if ($reservation_status == 1) {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.reservation_status', 0)
                ->whereNotIn('hotel_booking.status', [6, 5])
                ->whereDate('hotel_booking.checkin', '>', $now->copy()->format('Y-m-d'))
                ->where('hotel_booking.soft_delete', 0)
                ->where(function ($q) use ($date_from, $date_to) {
                    $date_from && $q->whereDate('checkin', '>=', $date_from);
                    $date_to && $q->whereDate('checkin', '<=', $date_to);
                })
                ->where(function ($r) use ($search) {
                    $search && $r->orwhere('hotel_booking.title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.fullname', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_fullname', 'LIKE', '%' . $search . '%');
                })
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->leftjoin('customer_personal', 'hotel_booking.id_customer', '=', 'customer_personal.id_customer')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.title',
                    'hotel_booking.fullname',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'customer_personal.profile_photo',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_booking.reservation_status',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', $sort)
                ->limit($limit)
                ->get();
        } else if ($reservation_status == 2) {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.reservation_status', 0)
                ->whereNotIn('hotel_booking.status', [6, 5])
                ->whereDate('hotel_booking.checkin', $now->copy()->format('Y-m-d'))
                ->where('hotel_booking.soft_delete', 0)
                ->where(function ($q) use ($date_from, $date_to) {
                    $date_from && $q->whereDate('checkin', '>=', $date_from);
                    $date_to && $q->whereDate('checkin', '<=', $date_to);
                })
                ->where(function ($r) use ($search) {
                    $search && $r->orwhere('hotel_booking.title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.fullname', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_fullname', 'LIKE', '%' . $search . '%');
                })
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->leftjoin('customer_personal', 'hotel_booking.id_customer', '=', 'customer_personal.id_customer')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.title',
                    'hotel_booking.fullname',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'customer_personal.profile_photo',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_booking.reservation_status',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', $sort)
                ->limit($limit)
                ->get();
        } else if ($reservation_status == 3) {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.reservation_status', 1)
                ->whereNotIn('hotel_booking.status', [6, 5])
                ->where('hotel_booking.soft_delete', 0)
                ->where(function ($q) use ($date_from, $date_to) {
                    $date_from && $q->whereDate('checkin', '>=', $date_from);
                    $date_to && $q->whereDate('checkin', '<=', $date_to);
                })
                ->where(function ($r) use ($search) {
                    $search && $r->orwhere('hotel_booking.title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.fullname', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_fullname', 'LIKE', '%' . $search . '%');
                })
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->leftjoin('customer_personal', 'hotel_booking.id_customer', '=', 'customer_personal.id_customer')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.title',
                    'hotel_booking.fullname',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'customer_personal.profile_photo',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_booking.reservation_status',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', $sort)
                ->limit($limit)
                ->get();
        } else {
            $data = HotelBooking::where('hotel_booking.id_hotel', $id_hotel)
                ->where('hotel_booking.soft_delete', 0)
                ->whereIn('hotel_booking.reservation_status', [1, 0])
                ->whereNotIn('hotel_booking.status', [6, 5])
                ->where(function ($q) use ($date_from, $date_to) {
                    $date_from && $q->whereDate('checkin', '>=', $date_from);
                    $date_to && $q->whereDate('checkin', '<=', $date_to);
                })
                ->where(function ($r) use ($search) {
                    $search && $r->orwhere('hotel_booking.title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.fullname', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_title', 'LIKE', '%' . $search . '%');
                    $search && $r->orwhere('hotel_booking.guest_fullname', 'LIKE', '%' . $search . '%');
                })
                ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
                ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
                ->leftjoin('customer_personal', 'hotel_booking.id_customer', '=', 'customer_personal.id_customer')
                ->select([
                    'hotel_booking.id_hotel_booking',
                    'hotel_booking.title',
                    'hotel_booking.fullname',
                    'hotel_booking.guest_title',
                    'hotel_booking.guest_fullname',
                    'customer_personal.profile_photo',
                    'hotel_booking.checkin',
                    'hotel_booking.checkout',
                    'hotel_booking.status',
                    'hotel_booking.adult_count',
                    'hotel_booking.children_count',
                    'hotel_booking.reservation_status',
                    'hotel_booking.price_amount',
                    'hotel_booking.created_at as reservation_book_date',
                    'hotel_layout.room_type',
                    'hotel_booking.reservation_status',
                    'hotel_policies.checkin_from as arrival_checkin',
                    'hotel_policies.checkout_from as arrival_checkout',
                ])
                ->orderBy('hotel_booking.id_hotel_booking', $sort)
                ->limit($limit)
                ->get();
        }

        foreach ($data as $key => $value) {
            if ($value->profile_photo) {
                $url_file = Storage::disk('public')->url($value->profile_photo);
                $value['profile_photo'] = $url_file;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/detail",
     *      operationId="detailHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Show detail of hotel business reservation",
     *      description="Returns detail of hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - Fill the reservation_type (1 = Departure, 2 = Arrival, 3 = Stay-over)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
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
    public function detail(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;

        $now = Carbon::now();
        $data = HotelBooking::where('hotel_booking.id_hotel_booking', $id_hotel_booking)
            ->where('hotel_booking.soft_delete', 0)
            ->leftjoin('hotel_layout', 'hotel_layout.id_hotel_layout', '=', 'hotel_booking.id_hotel_layout')
            ->leftjoin('hotel_policies', 'hotel_policies.id_hotel', '=', 'hotel_booking.id_hotel')
            ->leftjoin('hotel_facilities', 'hotel_facilities.id_hotel', '=', 'hotel_booking.id_hotel')
            ->leftjoin('customer_personal', 'hotel_booking.id_customer', '=', 'customer_personal.id_customer')
            ->select([
                'hotel_booking.id_hotel_booking',
                'hotel_booking.id_hotel_layout',
                'hotel_booking.title',
                'hotel_booking.fullname',
                'hotel_booking.guest_title',
                'hotel_booking.guest_fullname',
                'customer_personal.profile_photo',
                'hotel_booking.country',
                'hotel_booking.checkin',
                'hotel_booking.checkout',
                'hotel_booking.phone',
                'hotel_booking.email',
                'hotel_booking.status',
                'hotel_booking.adult_count',
                'hotel_booking.children_count',
                'hotel_booking.reservation_status',
                'hotel_booking.created_at as reservation_book_date',
                'hotel_layout.room_type',
                'hotel_layout.guest_count',
                'hotel_facilities.languages',
                'hotel_policies.checkin_from',
                'hotel_policies.checkin_to',
                'hotel_policies.checkout_from',
                'hotel_policies.checkout_to',
                'hotel_booking.price_amount',
            ])
            ->orderBy('hotel_booking.id_hotel_booking', 'DESC')
            ->first();

            if($data->profile_photo){
                $data->profile_photo = Storage::disk('public')->url($data->profile_photo);
            }

        if ($data) {
            $commision = (0.85 * $data->price_amount);
            $commision = number_format((float)$commision, 2, '.', '');
            $data['commisionable_amount'] = $data->price_amount;
            $data['commision'] = (float)$commision;

            $duration = Carbon::parse($data->checkin)->diff(Carbon::parse($data->checkout))->days;
            $duration == 0 && $duration = 1;
            $data['duration'] = $duration;

            $special_request = HotelBookingSpecialRequest::where('id_hotel_booking', $id_hotel_booking)
                ->where('soft_delete', 0)
                ->select([
                    'name as guest_request'
                ])
                ->get();
            $data['special_request'] = $special_request;

            $hotel_bed = HotelBed::where('id_hotel_layout', $data->id_hotel_layout)
                ->where('soft_delete', 0)
                ->select([
                    'bed_type',
                    'amount as bed_amount',
                ])
                ->get();
            $data['hotel_bed'] = $hotel_bed;

            $hotel_booking_payment = HotelBookingPayment::where('id_hotel_booking', $id_hotel_booking)
                ->where('soft_delete', 0)
                ->select([
                    'card_name',
                    'card_number',
                    'card_type',
                ])
                ->first();
            $data['hotel_booking_payment'] = $hotel_booking_payment;
        }
        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/update-note",
     *      operationId="updateNoteHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update note of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - note is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="note", type="string", example="Additional information"),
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
    public function updateNote(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'note',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $note = $requestData['note'] ?? null;
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $note && $data->note = $note;
        $data->save();

        return ResultHelpers::success('Hotel booking note was updated.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/mark-as-checkin",
     *      operationId="markAsCheckinHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update status reservation as checkin of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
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
    public function markAsCheckin(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $data->note = "Customer checked in.";
        $data->status < 2 && $data->status = 2;
        $data->reservation_status = 1;
        $data->save();

        return ResultHelpers::success('Hotel booking was marked as check in.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/mark-as-checkout",
     *      operationId="markAsCheckoutHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update status reservation as checkout of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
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
    public function markAsCheckout(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $data->note = "Customer checked out.";
        $data->status < 2 && $data->status = 2;
        $data->reservation_status = 2;
        $data->save();

        return ResultHelpers::success('Hotel booking was marked as check out.', 200, true);
    }

      /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/mark-as-checkout-v2",
     *      operationId="markAsCheckoutHotelBusinessReservationV2",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update status reservation as checkout of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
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
    public function markAsCheckoutV2(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $data->note = "Customer checked out.";
        $data->status = 6;
        $data->reservation_status = 2;
        $data->save();

        return ResultHelpers::success('Hotel booking was marked as check out.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/mark-as-noshow",
     *      operationId="markAsNoshowHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update status reservation as noshow of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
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
    public function markAsNoshow(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $data->status = 4;
        $data->note = "Customer no show.";
        $data->reservation_status = 3;
        $data->save();

        return ResultHelpers::success('Hotel booking was marked as no show.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/mark-invalid-creditcard",
     *      operationId="markInvalidCreditcardHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update status reservation as invalid credit card of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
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
    public function markInvalidCreditcard(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $data->status = 3;
        $data->note = "Credit card not valid.";
        $data->reservation_status = 3;
        $data->save();

        return ResultHelpers::success('Hotel booking was marked as invalid credit card.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business-reservation/report-guest-misconduct",
     *      operationId="reportGuestMisconductHotelBusinessReservation",
     *      tags={"Hotel Business Reservation"},
     *      summary="Update status reservation as guest misconduct of hotel business reservation",
     *      description="Returns hotel business reservation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_booking is required to retrieve data
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - note (optional)
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="note", type="string", example="Guest mistakenly attempted theft."),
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
    public function reportGuestMisconduct(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'note',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $note = $requestData['note'] ?? 'Guest misconduct.';
        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Hotel booking not found.', 400, false);

        $data->status = 4;
        $data->note = $note;
        $data->reservation_status = 3;
        $data->save();

        return ResultHelpers::success('Hotel booking was marked as guest misconduct.', 200, true);
    }
}
