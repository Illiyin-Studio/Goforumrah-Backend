<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\HotelLayout;
use App\Models\HotelAvailability;
use App\Models\HotelBooking;

class HotelAvailabilityController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-availability/show",
     *      operationId="showHotelAvailability",
     *      tags={"Hotel Availability"},
     *      summary="Show new or update hotel availability",
     *      description="Returns hotel availability data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_layout is required
                    <br> - date default this month",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="date", type="string", example="2023-05-01"),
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
            'id_hotel_layout',
            'date',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $date = $requestData['date'] ?? null;

        if($date) $date = Carbon::parse($date);
        else $date = Carbon::now();

        $start_date = $date->copy()->firstOfMonth();
        $end_date = $date->copy()->endOfMonth();

        $hotel_layout = HotelLayout::find($id_hotel_layout);
        if (!$hotel_layout) return ResultHelpers::errors('Hotel Layout not found.', 400, false);

        $diff_date = $start_date->diff($end_date)->days;
        $date_now = $start_date->copy();
        $data = $hotel_layout;
        for($i = 0; $i <= $diff_date; $i++){
            $hotel_availability = HotelAvailability::where('id_hotel_layout', $id_hotel_layout)
                ->whereDate('date', $date_now)
                ->where('soft_delete', 0)
                ->first();

            if($hotel_availability){
                $availability[$i]['status_available'] = (int)$hotel_availability->status_available ?? 1;
                $availability[$i]['to_left_sell'] = $hotel_availability->total_room - $hotel_availability->booked;
                $availability[$i]['price'] = $hotel_availability->price ?? $hotel_layout->price;
            }else{
                $availability[$i]['status_available'] = 1;
                $availability[$i]['to_left_sell'] = $hotel_layout->number_of_room;
                $availability[$i]['price'] = $hotel_layout->price;
            }

            $availability[$i]['date'] = $date_now->copy()->toDateString();
            $availability[$i]['date_number'] = $date_now->copy()->day;
            $date_now->addDays(1);
        }

        $data['availability'] = $availability;

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-availability/store",
     *      operationId="storeHotelAvailability",
     *      tags={"Hotel Availability"},
     *      summary="Store new or update hotel availability",
     *      description="Returns hotel availability data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_layout is required
                    <br> - start_date & end date is required
                    <br> - Remove price object to set default price for that room
                    <br> - status_available (0 = closed, 1 = open)
                    <br> - non_refundable default = 0 (0 = No, 1 = Yes)
                    <br> - minimum_stay default = 1 (1 = 1night)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="total_room", type="int", example="1"),
     *              @OA\Property(property="status_available", type="int", example="1"),
     *              @OA\Property(property="start_date", type="string", example="2023-05-10"),
     *              @OA\Property(property="end_date", type="string", example="2023-05-10"),
     *              @OA\Property(property="price", type="int", example="null"),
     *              @OA\Property(property="non_refundable", type="int", example="0"),
     *              @OA\Property(property="minimum_stay", type="int", example="1"),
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
    public function store(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout',
            'total_room',
            'status_available',
            'start_date',
            'end_date',
            'price',
            'non_refundable',
            'minimum_stay',
            'soft_delete',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $total_room = $requestData['total_room'] ?? null;
        $status_available = $requestData['status_available'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $end_date = $requestData['end_date'] ?? null;
        $price = $requestData['price'] ?? null;
        $non_refundable = $requestData['non_refundable'] ?? null;
        $minimum_stay = $requestData['minimum_stay'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        $hotel_layout = HotelLayout::find($id_hotel_layout);
        if (!$hotel_layout) return ResultHelpers::errors('Hotel Layout not found.', 400, false);

        $data = HotelAvailability::where('id_hotel_layout', $id_hotel_layout)
            ->whereDate('date', '>=', $start_date)
            ->whereDate('date', '<=', $end_date)
            ->get();

        if(count($data) != 0){
            foreach ($data as $key => $value) {
                if($total_room){
                    if($total_room > $hotel_layout->number_of_room) return ResultHelpers::errors('Room to sell exceeds the total available room..', 400, false);
                    else $value->total_room = $total_room;
                }else{
                    $value->total_room = $hotel_layout->number_of_room;
                }

                $booked_room = HotelBooking::where('id_hotel', $hotel_layout->id_hotel)
                    ->where('id_hotel_layout', $id_hotel_layout)
                    ->whereDate('checkin', '<=', $value->date)
                    ->whereDate('checkout', '>=', $value->date)
                    ->where('soft_delete', 0)
                    ->where('status', '<=', 2)
                    ->count();

                $value->booked = $booked_room;
                $value->status_available = $status_available;

                if($price){
                    $value->price = $status_available;
                }else{
                    $value->price = $hotel_layout->price;
                }

                $soft_delete != null && $value->soft_delete = $soft_delete;
                $value->save();
            }
        }else{
            $carbon_start = Carbon::parse($start_date);
            $carbon_end = Carbon::parse($end_date);

            $diff_date = $carbon_start->diff($carbon_end)->days;
            $date_now = $carbon_start->copy();
            for($i = 0; $i <= $diff_date; $i++){
                $data = new HotelAvailability();
                $data->id_hotel_layout = $id_hotel_layout;
                if($total_room){
                    if($total_room > $hotel_layout->number_of_room) return ResultHelpers::errors('Room to sell exceeds the total available room..', 400, false);
                    else $data->total_room = $total_room;
                }else{
                    $data->total_room = $hotel_layout->number_of_room;
                }

                $booked_room = HotelBooking::where('id_hotel', $hotel_layout->id_hotel)
                    ->where('id_hotel_layout', $id_hotel_layout)
                    ->whereDate('checkin', '<=', $date_now->copy()->toDateString())
                    ->whereDate('checkout', '>=', $date_now->copy()->toDateString())
                    ->where('soft_delete', 0)
                    ->where('status', '<=', 2)
                    ->count();

                $data->booked = $booked_room;
                $data->status_available = $status_available;

                if($price){
                    $data->price = $status_available;
                }else{
                    $data->price = $hotel_layout->price;
                }

                $soft_delete != null && $data->soft_delete = $soft_delete;
                $data->date = $date_now->copy()->toDateString();
                $data->save();
                $date_now->addDays(1);
            }
        }

        return ResultHelpers::success('Data hotel availability was updated.', 200, true);
    }
}
