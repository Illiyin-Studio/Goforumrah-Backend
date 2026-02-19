<?php

namespace App\Http\Controllers;

use App\Models\FlightBooking;
use App\Models\FlightBookingPassenger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * @OA\Tag(
 *     name="Flight Booking",
 *     description="API Endpoints for Flight Booking Management"
 * )
 */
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
     *     path="/flight-booking/store",
     *     operationId="storeFlightBooking",
     *     tags={"Flight Booking"},
     *     summary="Store or update flight booking",
     *     description="Create new flight booking or update existing one. Remove id_flight_booking for new booking.",
     *     @OA\RequestBody(
     *         description="Flight booking data. Remove id_flight_booking for new booking. id_customer is required for new data.",
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id_flight_booking", type="integer", example=1, description="Optional - Only for update"),
     *             @OA\Property(property="id_customer", type="integer", example=1, description="Required for new booking"),
     *             @OA\Property(property="mfref", type="string", example="mfref_mystifly"),
     *             @OA\Property(property="airline_name", type="string", example="Garuda Indonesia"),
     *             @OA\Property(property="flight_number", type="string", example="GA-980"),
     *             @OA\Property(property="origin", type="string", example="CGK"),
     *             @OA\Property(property="destination", type="string", example="JED"),
     *             @OA\Property(property="departure_time", type="string", format="date-time", example="2026-05-10 10:00:00"),
     *             @OA\Property(property="arrival_time", type="string", format="date-time", example="2026-05-10 16:00:00"),
     *             @OA\Property(property="total_price", type="number", format="decimal", example=15000000),
     *             @OA\Property(property="currency", type="string", example="IDR"),
     *             @OA\Property(property="contact_fullname", type="string", example="Ahmad Fauzi"),
     *             @OA\Property(property="contact_email", type="string", example="ahmad.fauzi@example.com"),
     *             @OA\Property(property="contact_phone", type="string", example="081234567890"),
     *             @OA\Property(
     *                 property="passengers",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="title", type="string", example="Mr"),
     *                     @OA\Property(property="firstname", type="string", example="Ahmad"),
     *                     @OA\Property(property="lastname", type="string", example="Fauzi"),
     *                     @OA\Property(property="identity_number", type="string", example="317101234567890"),
     *                     @OA\Property(property="nationality", type="string", example="ID"),
     *                     @OA\Property(property="date_of_birth", type="string", format="date", example="1990-05-15"),
     *                     @OA\Property(property="passport_expiry", type="string", format="date", example="2030-10-20"),
     *                     @OA\Property(property="passenger_type", type="string", example="adult")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Data saved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=400, description="Bad Request"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=500, description="Server Error")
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
     *     path="/flight-booking/show",
     *     operationId="getFlightBookingShowGet",
     *     tags={"Flight Booking"},
     *     summary="Get flight bookings (GET method)",
     *     description="Retrieve flight bookings with optional filters using GET method",
     *     @OA\Parameter(
     *         name="id_customer",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer"),
     *         description="Filter by customer ID"
     *     ),
     *     @OA\Parameter(
     *         name="id_flight_booking",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer"),
     *         description="Get specific booking by ID"
     *     ),
     *     @OA\Parameter(
     *         name="sort",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer", enum={1, 2}),
     *         description="Sort order: 1=newest first (desc), 2=oldest first (asc)"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(type="object")
     *         )
     *     ),
     *     @OA\Response(response=500, description="Server Error")
     * )
     * 
     * @OA\Post(
     *     path="/flight-booking/show",
     *     operationId="getFlightBookingShowPost",
     *     tags={"Flight Booking"},
     *     summary="Get flight bookings (POST method)",
     *     description="Retrieve flight bookings with optional filters using POST method (for admin with complex filters)",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id_customer", type="integer", example=1),
     *             @OA\Property(property="id_flight_booking", type="integer", example=1),
     *             @OA\Property(property="sort", type="integer", example=1, description="1=newest first, 2=oldest first")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(type="object")
     *         )
     *     ),
     *     @OA\Response(response=500, description="Server Error")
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

    /**
     * @OA\Post(
     *     path="/flight-booking/detail",
     *     operationId="getFlightBookingDetail",
     *     tags={"Flight Booking"},
     *     summary="Get detailed flight booking by ID",
     *     description="Get complete flight booking details including passengers and payments",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_flight_booking"},
     *             @OA\Property(property="id_flight_booking", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function detail(Request $request)
    {
        try {
            $booking = FlightBooking::with(['Customer', 'Passengers', 'Payments'])
                ->where('id_flight_booking', $request->id_flight_booking)
                ->where('soft_delete', 0)
                ->first();

            if (!$booking) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Booking not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => $booking
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/flight-booking/confirm",
     *     operationId="confirmFlightBooking",
     *     tags={"Flight Booking"},
     *     summary="Confirm flight booking",
     *     description="Update booking status from pending to confirmed. User confirms they want to proceed with payment.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_flight_booking"},
     *             @OA\Property(property="id_flight_booking", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Booking confirmed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Booking confirmed successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=400, description="Invalid status transition"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function confirm(Request $request)
    {
        try {
            $booking = FlightBooking::where('id_flight_booking', $request->id_flight_booking)
                ->where('soft_delete', 0)
                ->first();

            if (!$booking) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Booking not found'
                ], 404);
            }

            // Hanya pending yang bisa diconfirm
            if ($booking->status !== 'pending') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Only pending bookings can be confirmed. Current status: ' . $booking->status
                ], 400);
            }

            $booking->update(['status' => 'confirmed']);

            return response()->json([
                'status' => 'success',
                'message' => 'Booking confirmed successfully',
                'data' => $booking->fresh()->load('Passengers')
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/flight-booking/cancel",
     *     operationId="cancelFlightBooking",
     *     tags={"Flight Booking"},
     *     summary="Cancel flight booking",
     *     description="Cancel booking (soft delete). Updates status to 'canceled' and sets soft_delete flag.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_flight_booking"},
     *             @OA\Property(property="id_flight_booking", type="integer", example=1),
     *             @OA\Property(property="cancellation_reason", type="string", example="Customer requested cancellation")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Booking canceled successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Booking canceled successfully")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=400, description="Cannot cancel issued ticket"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function cancel(Request $request)
    {
        try {
            $booking = FlightBooking::where('id_flight_booking', $request->id_flight_booking)
                ->where('soft_delete', 0)
                ->first();

            if (!$booking) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Booking not found'
                ], 404);
            }

            // Tidak bisa cancel kalau sudah issued
            if ($booking->status === 'issued') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot cancel issued ticket. Please contact support for refund.'
                ], 400);
            }

            $booking->update([
                'status' => 'canceled',
                'soft_delete' => 1
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Booking canceled successfully'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/flight-booking/history/{id_customer}",
     *     operationId="getFlightBookingHistory",
     *     tags={"Flight Booking"},
     *     summary="Get booking history for specific customer",
     *     description="Retrieve all flight bookings for a customer, ordered by creation date",
     *     @OA\Parameter(
     *         name="id_customer",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer"),
     *         description="Customer ID"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(type="object")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="No booking history found"),
     *     @OA\Response(response=500, description="Server Error")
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
                return response()->json([
                    'status' => 'error',
                    'message' => 'No booking history found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => $history
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/flight-booking/check-expired",
     *     operationId="checkExpiredFlightBookings",
     *     tags={"Flight Booking"},
     *     summary="Check and update expired flight bookings (Cron Job)",
     *     description="Automatically update pending bookings to expired if payment deadline has passed. Should be run periodically via cron.",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="5 bookings expired."),
     *             @OA\Property(property="expired_count", type="integer", example=5)
     *         )
     *     ),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function checkExpiredBookings()
    {
        try {
            $now = Carbon::now();
            $expired = FlightBooking::where('status', 'pending')
                ->where('payment_deadline', '<', $now)
                ->where('soft_delete', 0)
                ->update(['status' => 'expired']);

            return response()->json([
                'status' => 'success',
                'message' => $expired . ' bookings expired.',
                'expired_count' => $expired
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
