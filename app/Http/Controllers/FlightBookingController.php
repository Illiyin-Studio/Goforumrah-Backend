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
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     * path="/flight-booking/store",
     * operationId="storeFlightBooking",
     * tags={"Flight Booking"},
     * summary="Store or update flight booking",
     * description="Returns flight booking data",
     * @OA\RequestBody(
     * description="<b>Note:</b><br> - Remove the id_flight_booking object for create new data Flight Booking
                    <br> - id_customer is get from Customer Account <b>(required for new data)</b>",
     * required=true,
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="id_flight_booking", type="int", example="1"),
     * @OA\Property(property="id_customer", type="int", example="1"),
     * @OA\Property(property="mfref", type="string", example="mfref_mystifly"),
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful Operation",
     * ),
     * @OA\Response(
     * response=400,
     * description="Bad Request"
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthorized",
     * ),
     * @OA\Response(
     * response=500,
     * description="Server Error"
     * )
     * )
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $deadline = Carbon::now()->addMinutes(30);
            
            // Logika Store atau Update
            $booking = FlightBooking::updateOrCreate(
                ['id_flight_booking' => $request->id_flight_booking],
                [
                    'id_customer' => $request->id_customer,
                    'booking_reference' => $request->id_flight_booking ? FlightBooking::find($request->id_flight_booking)->booking_reference : 'FLG-' . strtoupper(Str::random(10)),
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
                    'payment_deadline' => $deadline,
                    'contact_fullname' => $request->contact_fullname,
                    'contact_email' => $request->contact_email,
                    'contact_phone' => $request->contact_phone,
                    'mfref' => $request->mfref,
                    'soft_delete' => 0
                ]
            );

            // Jika ada data penumpang dalam request, simpan ke tabel passenger
            if ($request->has('passengers')) {
                // Hapus data lama jika update untuk menghindari duplikasi
                if ($request->id_flight_booking) {
                    FlightBookingPassenger::where('id_flight_booking', $booking->id_flight_booking)->delete();
                }

                foreach ($request->passengers as $passenger) {
                    FlightBookingPassenger::create([
                        'id_flight_booking' => $booking->id_flight_booking,
                        'title' => $passenger['title'],
                        'firstname' => $passenger['firstname'],
                        'lastname' => $passenger['lastname'],
                        'identity_number' => $passenger['identity_number'],
                        'nationality' => $passenger['nationality'],
                        'passenger_type' => $passenger['passenger_type']
                    ]);
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'data' => $booking->load('Passengers')], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     * path="/flight-booking/show",
     * operationId="showFlightBooking",
     * tags={"Flight Booking"},
     * summary="Show flight booking",
     * description="Returns flight booking data",
     * @OA\RequestBody(
     * description="<b>Note:</b><br> - Fill id_customer to retrieve based on id_customer.
                <br> - Remove id_customer to retrieve all flight bookings.
                <br> - Sort (1 = Newest, 2 = Oldest) default: 1",
     * required=false,
     * @OA\JsonContent(
     * type="object",
     * @OA\Property(property="id_customer", type="int", example="1"),
     * @OA\Property(property="sort", type="int", example="1"),
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Successful Operation",
     * ),
     * @OA\Response(
     * response=400,
     * description="Bad Request"
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthorized",
     * ),
     * @OA\Response(
     * response=500,
     * description="Server Error"
     * )
     * )
     */
    public function show(Request $request)
    {
        $query = FlightBooking::with(['Customer', 'Passengers'])->where('soft_delete', 0);

        if ($request->has('id_customer')) {
            $query->where('id_customer', $request->id_customer);
        }

        $sort = ($request->sort == 2) ? 'asc' : 'desc';
        $data = $query->orderBy('created_at', $sort)->get();

        return response()->json($data, 200);
    }

    public function destroy($id)
    {
        $booking = FlightBooking::find($id);
        if ($booking) {
            $booking->update(['soft_delete' => 1]);
            return response()->json(['message' => 'Deleted successfully']);
        }
        return response()->json(['message' => 'Not Found'], 404);
    }
}
