<?php

namespace App\Http\Controllers;

use App\Models\FlightBooking;
use App\Models\FlightBookingPassenger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class FlightBookingController extends Controller
{
    /**
     * Fungsi Private untuk Simulasi Issue Ticket ke Vendor (Mistifly/Booking.com)
     */
    private function issueTicket($id_flight_booking)
    {
        // Simulasi generate nomor tiket resmi dari vendor
        $ticketNumber = "ETKT-" . strtoupper(Str::random(12));

        // Update status booking menjadi 'issued' dan simpan nomor tiket
        FlightBooking::where('id_flight_booking', $id_flight_booking)
            ->update([
                'status' => 'issued',
                'external_booking_id' => $ticketNumber 
            ]);

        return $ticketNumber;
    }

    /**
     * @OA\Post(
     * path="/flight-booking/store",
     * operationId="storeFlightBooking",
     * tags={"Flight Booking"},
     * summary="Store or update flight booking",
     * description="Returns flight booking data",
     * @OA\RequestBody(
     * description="<b>Note:</b><br> - Remove the id_flight_booking object for create new data Flight Booking
     * <br> - id_customer is get from Customer Account <b>(required for new data)</b>",
     * required=true,
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="id_flight_booking", type="integer", example=1),
     * @OA\Property(property="id_customer", type="integer", example=1),
     * @OA\Property(property="mfref", type="string", example="mfref_mystifly"),
     * @OA\Property(property="airline_name", type="string", example="Garuda Indonesia"),
     * @OA\Property(property="flight_number", type="string", example="GA-980"),
     * @OA\Property(property="origin", type="string", example="CGK"),
     * @OA\Property(property="destination", type="string", example="JED"),
     * @OA\Property(property="departure_time", type="string", format="date-time", example="2026-05-10 10:00:00"),
     * @OA\Property(property="arrival_time", type="string", format="date-time", example="2026-05-10 16:00:00"),
     * @OA\Property(property="total_price", type="number", format="decimal", example=15000000),
     * @OA\Property(property="currency", type="string", example="IDR"),
     * @OA\Property(property="contact_fullname", type="string", example="Ahmad Fauzi"),
     * @OA\Property(property="contact_email", type="string", example="ahmad.fauzi@example.com"),
     * @OA\Property(property="contact_phone", type="string", example="081234567890"),
     * @OA\Property(property="passengers", type="array",
     * @OA\Items(
     * @OA\Property(property="title", type="string", example="Mr"),
     * @OA\Property(property="firstname", type="string", example="Ahmad"),
     * @OA\Property(property="lastname", type="string", example="Fauzi"),
     * @OA\Property(property="identity_number", type="string", example="317101234567890"),
     * @OA\Property(property="nationality", type="string", example="ID"),
     * @OA\Property(property="date_of_birth", type="string", format="date", example="1990-05-15"),
     * @OA\Property(property="passport_expiry", type="string", format="date", example="2030-10-20"),
     * @OA\Property(property="passenger_type", type="string", example="adult")
     * )
     * )
     * )
     * ),
     * @OA\Response(response=200, description="Successful Operation"),
     * @OA\Response(response=400, description="Bad Request"),
     * @OA\Response(response=401, description="Unauthorized"),
     * @OA\Response(response=500, description="Server Error")
     * )
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $deadline = Carbon::now()->addMinutes(30);
            $isNew = !$request->filled('id_flight_booking');

            $booking = FlightBooking::updateOrCreate(
                ['id_flight_booking' => $request->id_flight_booking],
                [
                    'id_customer' => $request->id_customer,
                    'booking_reference' => $isNew ? 'FLG-' . strtoupper(Str::random(10)) : $request->booking_reference,
                    'external_booking_id' => $request->external_booking_id,
                    'airline_name' => $request->airline_name,
                    'flight_number' => $request->flight_number,
                    'origin' => $request->origin,
                    'destination' => $request->destination,
                    'departure_time' => $request->departure_time,
                    'arrival_time' => $request->arrival_time,
                    'total_price' => $request->total_price,
                    'currency' => $request->currency ?? 'IDR',
                    'status' => $request->status ?? 'pending',
                    'payment_deadline' => $isNew ? $deadline : $request->payment_deadline,
                    'contact_fullname' => $request->contact_fullname,
                    'contact_email' => $request->contact_email,
                    'contact_phone' => $request->contact_phone,
                    'mfref' => $request->mfref,
                    'soft_delete' => 0
                ]
            );

            if ($request->has('passengers')) {
                FlightBookingPassenger::where('id_flight_booking', $booking->id_flight_booking)->delete();
                foreach ($request->passengers as $p) {
                    FlightBookingPassenger::create([
                        'id_flight_booking' => $booking->id_flight_booking,
                        'title' => $p['title'],
                        'firstname' => $p['firstname'],
                        'lastname' => $p['lastname'],
                        'identity_number' => $p['identity_number'] ?? null,
                        'nationality' => $p['nationality'] ?? null,
                        'date_of_birth' => $p['date_of_birth'] ?? null,
                        'passport_expiry' => $p['passport_expiry'] ?? null,
                        'passenger_type' => $p['passenger_type'] ?? 'adult',
                    ]);
                }
            }

            DB::commit();
            return response()->json([
                'status' => 'success',
                'message' => 'Data saved successfully',
                'data' => $booking->load('Passengers')
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     * path="/flight-booking/history/{id_customer}",
     * operationId="getBookingHistory",
     * tags={"Flight Booking"},
     * summary="Get booking history for a specific customer",
     * @OA\Parameter(name="id_customer", in="path", required=true, @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Successful Operation"),
     * @OA\Response(response=404, description="Data Not Found")
     * )
     */
    public function history($id_customer)
    {
        try {
            $history = FlightBooking::with(['Passengers'])
                ->where('id_customer', $id_customer)
                ->where('soft_delete', 0)
                ->orderBy('created_at', 'desc')
                ->get();

            if ($history->isEmpty()) {
                return response()->json(['status' => 'error', 'message' => 'No booking history found'], 404);
            }

            return response()->json(['status' => 'success', 'data' => $history], 200);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     * path="/flight-booking/check-expired",
     * operationId="checkExpiredFlightBooking",
     * tags={"Flight Booking"},
     * summary="Check and update expired flight bookings",
     * @OA\Response(response=200, description="Successful Operation"),
     * @OA\Response(response=500, description="Server Error")
     * )
     */
    public function checkExpiredBookings()
    {
        $now = Carbon::now();
        $expired = FlightBooking::where('status', 'pending')
            ->where('payment_deadline', '<', $now)
            ->where('soft_delete', 0)
            ->update(['status' => 'expired']);

        return response()->json(['status' => 'success', 'message' => $expired . ' bookings expired.']);
    }

    /**
     * @OA\Post(
     * path="/flight-booking/payment-store",
     * summary="Store Flight Booking Payment",
     * tags={"Flight Booking"},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"id_flight_booking", "amount", "payment_method"},
     * @OA\Property(property="id_flight_booking", type="integer", example=2),
     * @OA\Property(property="amount", type="number", example=1500000),
     * @OA\Property(property="payment_method", type="string", example="midtrans_va"),
     * @OA\Property(property="transaction_id", type="string", example="TRX-MIDTRANS-998877")
     * )
     * ),
     * @OA\Response(response=200, description="Payment recorded successfully"),
     * @OA\Response(response=400, description="Bad Request"),
     * @OA\Response(response=500, description="Internal Server Error")
     * )
     */
    public function storePayment(Request $request)
    {
        DB::beginTransaction();
        try {
            $payment = \App\Models\FlightBookingPayment::create([
                'id_flight_booking' => $request->id_flight_booking,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'status' => 'success'
            ]);

            FlightBooking::where('id_flight_booking', $request->id_flight_booking)->update(['status' => 'paid']);
            $ticketNumber = $this->issueTicket($request->id_flight_booking);

            DB::commit();
            $payment->ticket_number = $ticketNumber; 

            return response()->json(['status' => 'success', 'message' => 'Payment recorded and Ticket Issued!', 'data' => $payment], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     * path="/flight-booking/show",
     * operationId="getFlightBookingShow",
     * tags={"Flight Booking"},
     * summary="Get detailed flight booking(s)",
     * @OA\Parameter(name="id_customer", in="query", required=false, @OA\Schema(type="integer")),
     * @OA\Parameter(name="id_flight_booking", in="query", required=false, @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Successful Operation")
     * )
     * * @OA\Post(
    * path="/flight-booking/show",
    * summary="Get flight bookings (with filters)",
    * tags={"Flight Booking"},
    * @OA\RequestBody(
    *   @OA\JsonContent(
    *     @OA\Property(property="id_customer", type="integer"),
    *     @OA\Property(property="id_flight_booking", type="integer"),
    *     @OA\Property(property="sort", type="integer", example=1)
    *   )
    * ),
    * @OA\Response(response=200, ...)
    * )
    */
    
    public function show(Request $request)
    {
        $query = FlightBooking::with(['Customer', 'Passengers'])->where('soft_delete', 0);

        if ($request->filled('id_flight_booking')) {
            $data = $query->where('id_flight_booking', $request->id_flight_booking)->first();
            return response()->json($data, 200);
        }

        if ($request->filled('id_customer')) {
            $query->where('id_customer', $request->id_customer);
        }

        $sort = ($request->sort == 2) ? 'asc' : 'desc';
        $data = $query->orderBy('created_at', $sort)->get();

        return response()->json($data, 200);
    }

    public function updateStatus(Request $request, $id)
    {
        $booking = FlightBooking::find($id);
        if ($booking) {
            $booking->update(['status' => $request->status]);
            return response()->json(['status' => 'success', 'message' => 'Status updated']);
        }
        return response()->json(['status' => 'error', 'message' => 'Booking not found'], 404);
    }

    public function destroy($id)
    {
        $booking = FlightBooking::find($id);
        if ($booking) {
            $booking->update(['soft_delete' => 1]);
            return response()->json(['status' => 'success', 'message' => 'Booking deleted']);
        }
        return response()->json(['status' => 'error', 'message' => 'Booking not found'], 404);
    }
}