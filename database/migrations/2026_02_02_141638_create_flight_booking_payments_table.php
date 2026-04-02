<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
    {
    public function storePayment(Request $request)
{
    $request->validate([
        'id_flight_booking' => 'required|exists:flight_booking,id_flight_booking',
        'amount'            => 'required|numeric',
        'payment_method'    => 'required|string',
        'transaction_id'    => 'nullable|string',
    ]);

    try {
        DB::beginTransaction();

        $payment = new \App\Models\FlightBookingPayment();
        $payment->id_flight_booking = $request->id_flight_booking;
        $payment->amount = $request->amount;
        $payment->payment_method = $request->payment_method;
        $payment->transaction_id = $request->transaction_id;
        $payment->payment_status = 'success';
        $payment->payment_date = now();
        $payment->save();

        $booking = FlightBooking::find($request->id_flight_booking);
        $booking->status = 'confirmed';
        $booking->save();

        DB::commit();

        return response()->json([
            'status' => 'success',
            'message' => 'Payment recorded and booking confirmed.',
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
    };
