<?php

namespace App\Http\Controllers;

use App\Models\FlightBooking;
use App\Models\FlightBookingPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @OA\Tag(
 *     name="Flight Payment",
 *     description="API Endpoints for Flight Payment Management"
 * )
 */
class FlightPaymentController extends Controller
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
     *     path="/flight-payments/store",
     *     operationId="storeFlightPayment",
     *     tags={"Flight Payment"},
     *     summary="Store flight booking payment",
     *     description="Record payment for a flight booking. Automatically updates booking status to 'paid' and issues ticket.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_flight_booking", "amount", "payment_method"},
     *             @OA\Property(property="id_flight_booking", type="integer", example=2, description="Booking ID to pay for"),
     *             @OA\Property(property="amount", type="number", example=15000000, description="Payment amount"),
     *             @OA\Property(property="payment_method", type="string", example="midtrans_va", description="Payment method (e.g., midtrans_va, credit_card, bank_transfer)"),
     *             @OA\Property(property="transaction_id", type="string", example="TRX-MIDTRANS-998877", description="External payment transaction ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment recorded successfully and ticket issued",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Payment recorded and Ticket Issued!"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id_flight_payment", type="integer", example=3),
     *                 @OA\Property(property="id_flight_booking", type="integer", example=2),
     *                 @OA\Property(property="amount", type="number", example=15000000),
     *                 @OA\Property(property="payment_method", type="string", example="midtrans_va"),
     *                 @OA\Property(property="transaction_id", type="string", example="TRX-MIDTRANS-998877"),
     *                 @OA\Property(property="status", type="string", example="success"),
     *                 @OA\Property(property="ticket_number", type="string", example="ETKT-NXZDPTSKQN8E", description="Generated ticket number")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=400, description="Bad Request - Invalid booking or payment data"),
     *     @OA\Response(response=404, description="Booking not found"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            // Validasi booking exists
            $booking = FlightBooking::where('id_flight_booking', $request->id_flight_booking)
                ->where('soft_delete', 0)
                ->first();

            if (!$booking) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Flight booking not found'
                ], 404);
            }

            // Validasi status booking (harus confirmed atau pending)
            if (!in_array($booking->status, ['pending', 'confirmed'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot process payment for booking with status: ' . $booking->status
                ], 400);
            }

            // Create payment record
            $payment = FlightBookingPayment::create([
                'id_flight_booking' => $request->id_flight_booking,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'transaction_id' => $request->transaction_id,
                'status' => 'success'
            ]);

            // Update booking status to paid
            $booking->update(['status' => 'paid']);

            // Issue ticket (simulasi call ke vendor API)
            $ticketNumber = $this->issueTicket($request->id_flight_booking);

            DB::commit();

            // Attach ticket number to response
            $payment->ticket_number = $ticketNumber;

            return response()->json([
                'status' => 'success',
                'message' => 'Payment recorded and Ticket Issued!',
                'data' => $payment
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/flight-payments/show",
     *     operationId="showFlightPayments",
     *     tags={"Flight Payment"},
     *     summary="Show flight payment history",
     *     description="Retrieve payment history for flight bookings. Can filter by booking ID or customer ID.",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="id_flight_booking", type="integer", example=2, description="Filter by specific booking ID"),
     *             @OA\Property(property="id_customer", type="integer", example=1, description="Filter by customer ID (via booking relationship)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id_flight_payment", type="integer", example=2),
     *                     @OA\Property(property="id_flight_booking", type="integer", example=2),
     *                     @OA\Property(property="amount", type="number", example=15000000),
     *                     @OA\Property(property="payment_method", type="string", example="midtrans_va"),
     *                     @OA\Property(property="transaction_id", type="string", example="TRANS-ID-889900"),
     *                     @OA\Property(property="status", type="string", example="success"),
     *                     @OA\Property(property="created_at", type="string", example="2026-02-03T08:09:51.000000Z")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="No payment records found"),
     *     @OA\Response(response=500, description="Server Error")
     * )
     */
    public function show(Request $request)
    {
        try {
            $query = FlightBookingPayment::with('FlightBooking');

            // Filter by specific booking
            if ($request->filled('id_flight_booking')) {
                $query->where('id_flight_booking', $request->id_flight_booking);
            }

            // Filter by customer (via booking relationship)
            if ($request->filled('id_customer')) {
                $query->whereHas('FlightBooking', function($q) use ($request) {
                    $q->where('id_customer', $request->id_customer)
                      ->where('soft_delete', 0);
                });
            }

            $payments = $query->orderBy('created_at', 'desc')->get();

            if ($payments->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No payment records found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'data' => $payments
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
