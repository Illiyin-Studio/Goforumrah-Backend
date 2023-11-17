<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

use App\Models\Customer;
use App\Models\HotelBooking;
use App\Models\HotelReview;
use App\Models\CarBooking;
use App\Models\CarReview;

class CustomerReviewController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/my-review/show",
     *      operationId="showMyReview",
     *      tags={"Customer Review"},
     *      summary="Show my review",
     *      description="Returns my review data",
     *      @OA\RequestBody(
     *          description="<b>Note:<br> - id_customer is get from Customer <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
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
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        $customer = Customer::find($id_customer);
        if ($customer == null) return ResultHelpers::errors('Data hotel review not found.', 400, false);

        $hotel_booking = HotelBooking::where('id_customer', $id_customer)
            ->where('soft_delete', 0)
            ->where('reservation_status', 2)
            ->where('checkout', '<', now()->format('Y-m-d H:i:s'))
            ->with('Hotel', 'HotelLayout', 'HotelReview')
            ->select([
                'id_hotel_booking',
                'id_hotel',
                'id_hotel_layout',
                'reservation_status',
                'checkin',
                'checkout',
                DB::raw('"hotel" as review_tipe'),
            ])
            ->get();

        $car_booking = CarBooking::where('id_customer', $id_customer)
            ->where('soft_delete', 0)
            ->where('status', 2)
            ->with('CarBusinessFleet', 'CarReview')
            ->where('dropoff_date_time', '<', now()->format('Y-m-d H:i:s'))
            ->select([
                'id_car_booking',
                'id_car_business_fleet',
                'pickup',
                'dropoff',
                'pickup_date_time',
                'dropoff_date_time',
                'status',
                DB::raw('"car" as review_tipe'),
            ])
            ->get();

        $data['hotel'] = $hotel_booking;
        $data['car'] = $car_booking;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-review/store",
     *      operationId="storeHotelReview",
     *      tags={"Customer Review"},
     *      summary="Store or update hotel review",
     *      description="Returns hotel review data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_review object for create new data Review <b>or</b>
                    <br> - id_customer is get from Customer Account <b>(required for new data)</b>
                    <br> - id_hotel_booking is get from Hotel Booking <b>(required for new data)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_review", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="star", type="string", example="5.0"),
     *              @OA\Property(property="staff", type="string", example="5.0"),
     *              @OA\Property(property="facilities", type="string", example="5.0"),
     *              @OA\Property(property="clean", type="string", example="5.0"),
     *              @OA\Property(property="comfortable", type="string", example="5.0"),
     *              @OA\Property(property="money", type="string", example="5.0"),
     *              @OA\Property(property="location", type="string", example="5.0"),
     *              @OA\Property(property="description", type="string", example="5.0"),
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
    public function storeHotel(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_review',
            'id_customer',
            'id_hotel_booking',
            'star',
            'staff',
            'facilities',
            'clean',
            'comfortable',
            'money',
            'location',
            'description',
        ]);

        $id_hotel_review = $requestData['id_hotel_review'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $star = $requestData['star'] ?? null;
        $staff = $requestData['staff'] ?? null;
        $facilities = $requestData['facilities'] ?? null;
        $clean = $requestData['clean'] ?? null;
        $comfortable = $requestData['comfortable'] ?? null;
        $money = $requestData['money'] ?? null;
        $location = $requestData['location'] ?? null;
        $description = $requestData['description'] ?? null;

        if ($id_hotel_review != null) {
            $data = HotelReview::find($id_hotel_review);
            if (!$data) return ResultHelpers::errors('Data hotel review not found.', 400, false);
        } else {
            $data = HotelReview::where('id_customer', $id_customer)
                ->where('id_hotel_booking', $id_hotel_booking)
                ->first();

            if ($data == null) $data = new HotelReview();
            if (!$id_customer) return ResultHelpers::errors('ID Customer must filled for new data.', 400, false);
            if (!$id_hotel_booking) return ResultHelpers::errors('ID Hotel Booking must filled for new data.', 400, false);

            $customer = Customer::find($id_customer);
            $hotel_booking = HotelBooking::find($id_hotel_booking);

            if ($customer == null) return ResultHelpers::errors('Data customer not found.', 400, false);
            if ($hotel_booking == null) return ResultHelpers::errors('Data hotel booking not found.', 400, false);
        }

        $id_customer && $data->id_customer = $id_customer;
        $id_hotel_booking && $data->id_hotel_booking = $id_hotel_booking;
        $star && $data->star = $star;
        $staff && $data->staff = $staff;
        $facilities && $data->facilities = $facilities;
        $clean && $data->clean = $clean;
        $comfortable && $data->comfortable = $comfortable;
        $money && $data->money = $money;
        $location && $data->location = $location;
        $description && $data->description = $description;

        $data->save();
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-review/store",
     *      operationId="storeCarReview",
     *      tags={"Customer Review"},
     *      summary="Store or update car review",
     *      description="Returns car review data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_car_review object for create new data Review <b>or</b>
                    <br> - id_customer is get from Customer Account <b>(required for new data)</b>
                    <br> - id_car_booking is get from Car Booking <b>(required for new data)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_review", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="id_car_booking", type="int", example="1"),
     *              @OA\Property(property="star", type="string", example="5.0"),
     *              @OA\Property(property="staff", type="string", example="5.0"),
     *              @OA\Property(property="facilities", type="string", example="5.0"),
     *              @OA\Property(property="clean", type="string", example="5.0"),
     *              @OA\Property(property="comfortable", type="string", example="5.0"),
     *              @OA\Property(property="money", type="string", example="5.0"),
     *              @OA\Property(property="condition", type="string", example="5.0"),
     *              @OA\Property(property="description", type="string", example="In the quietude of the twilight, the azure sky embraced the earth, casting a warm, golden glow upon the serene landscape"),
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
    public function storeCar(Request $request)
    {
        $requestData = $request->only([
            'id_car_review',
            'id_customer',
            'id_car_booking',
            'star',
            'staff',
            'facilities',
            'clean',
            'comfortable',
            'money',
            'condition',
            'description',
        ]);

        $id_car_review = $requestData['id_car_review'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $id_car_booking = $requestData['id_car_booking'] ?? null;
        $star = $requestData['star'] ?? null;
        $staff = $requestData['staff'] ?? null;
        $facilities = $requestData['facilities'] ?? null;
        $clean = $requestData['clean'] ?? null;
        $comfortable = $requestData['comfortable'] ?? null;
        $money = $requestData['money'] ?? null;
        $condition = $requestData['condition'] ?? null;
        $description = $requestData['description'] ?? null;

        if ($id_car_review != null) {
            $data = CarReview::find($id_car_review);
            if (!$data) return ResultHelpers::errors('Data car review not found.', 400, false);
        } else {
            $data = CarReview::where('id_customer', $id_customer)
                ->where('id_car_booking', $id_car_booking)
                ->first();

            if ($data == null) $data = new CarReview();
            if (!$id_customer) return ResultHelpers::errors('ID Customer must filled for new data.', 400, false);
            if (!$id_car_booking) return ResultHelpers::errors('ID Car Booking must filled for new data.', 400, false);

            $customer = Customer::find($id_customer);
            $car_booking = CarBooking::find($id_car_booking);

            if ($customer == null) return ResultHelpers::errors('Data customer not found.', 400, false);
            if ($car_booking == null) return ResultHelpers::errors('Data car booking not found.', 400, false);
        }

        $id_customer && $data->id_customer = $id_customer;
        $id_car_booking && $data->id_car_booking = $id_car_booking;
        $star && $data->star = $star;
        $staff && $data->staff = $staff;
        $facilities && $data->facilities = $facilities;
        $clean && $data->clean = $clean;
        $comfortable && $data->comfortable = $comfortable;
        $money && $data->money = $money;
        $condition && $data->condition = $condition;
        $description && $data->description = $description;

        $data->save();
        return ResultHelpers::success($data, 200, true);
    }
}
