<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\Customer;
use App\Models\FlightBooking;

class FlightBookingController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/flight-booking/store",
     *      operationId="storeFlightBooking",
     *      tags={"Flight Booking"},
     *      summary="Store or update flight booking",
     *      description="Returns flight booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_flight_booking object for create new data Flight Booking
                    <br> - id_customer is get from Customer Account <b>(required for new data)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_flight_booking", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="mfref", type="string", example="mfref_mystifly"),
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
            'id_flight_booking',
            'id_customer',
            'mfref',
        ]);

        $id_flight_booking = $requestData['id_flight_booking'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $mfref = $requestData['mfref'] ?? null;

        if ($id_flight_booking != null) {
            $data = FlightBooking::find($id_flight_booking);
            if (!$data) return ResultHelpers::errors('Data flight booking not found.', 400, false);
        } else {
            $data = new FlightBooking();
            if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
            if (!$mfref) return ResultHelpers::errors('MFRef is required.', 400, false);
        }

        if ($id_customer) {
            $customer = Customer::find($id_customer);
            if (!$customer) return ResultHelpers::errors('Data customer not found.', 400, false);
        }

        $id_customer && $data->id_customer = $id_customer;
        $mfref && $data->mfref = $mfref;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/flight-booking/show",
     *      operationId="showFlightBooking",
     *      tags={"Flight Booking"},
     *      summary="Show flight booking",
     *      description="Returns flight booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Fill id_customer to retrieve based on id_customer.
                <br> - Remove id_customer to retrieve all flight bookings.
                <br> - Sort (1 = Newest, 2 = Oldest) default: 1",
     *          required=false,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="sort", type="int", example="1"),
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
            'id_customer',
            'sort',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $sort = $requestData['sort'] ?? 1;
        $sort == 1 ? $sort = "DESC" : $sort = "ASC";

        if ($id_customer) {
            $customer = Customer::find($id_customer);
            if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);
        }

        $data = FlightBooking::where(function ($q) use ($id_customer) {
            $id_customer && $q->where('flight_booking.id_customer', $id_customer);
        })
            ->rightJoin('customer_personal', 'customer_personal.id_customer', '=', 'flight_booking.id_customer')
            ->where('flight_booking.soft_delete', 0)
            ->orderBy('flight_booking.id_flight_booking', $sort)
            ->select([
                'flight_booking.id_flight_booking',
                'flight_booking.id_customer',
                'flight_booking.mfref',
                'customer_personal.fullname',
                'customer_personal.email',
                'customer_personal.phone',
                'flight_booking.created_at',
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
