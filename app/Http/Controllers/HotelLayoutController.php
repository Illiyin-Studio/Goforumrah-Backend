<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;
use App\Models\HotelLayout;
use App\Models\HotelBed;
use App\Models\HotelAmenities;

class HotelLayoutController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/store",
     *      operationId="storeHotelLayout",
     *      tags={"Hotel Layout"},
     *      summary="Store new or update hotel layout",
     *      description="Returns hotel layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_layout object for create new data Hotel Layout <b>or</b>
                    <br> - Fill in the id_hotel_layout object for update data Hotel Layout
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="room_name", type="string", example="Standart room"),
     *              @OA\Property(property="room_type", type="string", example="Budget single room"),
     *              @OA\Property(property="number_of_room", type="int", example="2"),
     *              @OA\Property(property="smoking_policy", type="string", example="There is a place for smoking area"),
     *              @OA\Property(property="guest_count", type="int", example="3"),
     *              @OA\Property(property="room_size", type="string", example="40 meters"),
     *              @OA\Property(property="price", type="double", example="129.5"),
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
            'id_hotel',
            'room_name',
            'room_type',
            'number_of_room',
            'smoking_policy',
            'guest_count',
            'room_size',
            'price',
            'soft_delete',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $room_name = $requestData['room_name'] ?? null;
        $room_type = $requestData['room_type'] ?? null;
        $number_of_room = $requestData['number_of_room'] ?? null;
        $smoking_policy = $requestData['smoking_policy'] ?? null;
        $guest_count = $requestData['guest_count'] ?? null;
        $room_size = $requestData['room_size'] ?? null;
        $price = $requestData['price'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_layout != null){
            $data = HotelLayout::find($id_hotel_layout);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$id_hotel) return ResultHelpers::errors('ID Hotel must filled for new data.', 400, false);

            $data = new HotelLayout();
            $data->soft_delete = 0;
        }

        $id_hotel && $data->id_hotel = $id_hotel;
        $room_name && $data->room_name = $room_name;
        $room_type && $data->room_type = $room_type;
        $number_of_room && $data->number_of_room = $number_of_room;
        $smoking_policy && $data->smoking_policy = $smoking_policy;
        $guest_count && $data->guest_count = $guest_count;
        $room_size && $data->room_size = $room_size;
        $price && $data->price = $price;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/store-v2",
     *      operationId="storeV2HotelLayout",
     *      tags={"Hotel Layout"},
     *      summary="Store v2 new or update hotel layout",
     *      description="Returns hotel layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_layout object for create new data Hotel Layout <b>or</b>
                    <br> - Fill in the id_hotel_layout object for update data Hotel Layout
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="room_name", type="string", example="Standart room"),
     *              @OA\Property(property="room_type", type="string", example="Budget single room"),
     *              @OA\Property(property="number_of_room", type="int", example="2"),
     *              @OA\Property(property="smoking_policy", type="string", example="There is a place for smoking area"),
     *              @OA\Property(property="guest_count", type="int", example="3"),
     *              @OA\Property(property="room_size", type="string", example="40 meters"),
     *              @OA\Property(property="price", type="double", example="129.5"),
     *              @OA\Property(
     *                  property="bed_layout",
     *                  type="array",
     *                  example={
     *                      {"bed_type": "Single bed", "amount": "2"},
     *                      {"bed_type": "King bed", "amount": "1"},
     *                  },
     *                  @OA\Items(
     *                      @OA\Property(property="bed_type", type="string", example="Single bed"),
     *                      @OA\Property(property="amount", type="int", example="2"),
     *                  ),
     *              ),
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
    public function storeV2(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout',
            'id_hotel',
            'room_name',
            'room_type',
            'number_of_room',
            'smoking_policy',
            'guest_count',
            'room_size',
            'price',
            'bed_layout',
            'soft_delete',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $room_name = $requestData['room_name'] ?? null;
        $room_type = $requestData['room_type'] ?? null;
        $number_of_room = $requestData['number_of_room'] ?? null;
        $smoking_policy = $requestData['smoking_policy'] ?? null;
        $guest_count = $requestData['guest_count'] ?? null;
        $room_size = $requestData['room_size'] ?? null;
        $price = $requestData['price'] ?? null;
        $bed_layout = $requestData['bed_layout'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_layout != null){
            $data = HotelLayout::find($id_hotel_layout);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$id_hotel) return ResultHelpers::errors('ID Hotel must filled for new data.', 400, false);

            $data = new HotelLayout();
            $data->soft_delete = 0;
        }

        $id_hotel && $data->id_hotel = $id_hotel;
        $room_name && $data->room_name = $room_name;
        $room_type && $data->room_type = $room_type;
        $number_of_room && $data->number_of_room = $number_of_room;
        $smoking_policy && $data->smoking_policy = $smoking_policy;
        $guest_count && $data->guest_count = $guest_count;
        $room_size && $data->room_size = $room_size;
        $price && $data->price = $price;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();
        $id_hotel_layout = $data->id_hotel_layout;

        if($bed_layout){
            foreach ($bed_layout as $key => $value) {
                $bed = HotelBed::where('id_hotel_layout', $id_hotel_layout)
                    ->where('bed_type', $value['bed_type'])
                    ->first();
    
                if(!$bed){
                    $bed = new HotelBed();
                    $bed->id_hotel_layout = $id_hotel_layout;
                    $bed->bed_type = $value['bed_type'];
                }else $bed->soft_delete = 0;
    
                $value['amount'] && $bed->amount = $value['amount'];
                $bed->save();
            }
        }

        $data = HotelLayout::with(['HotelBed'])
            ->find($id_hotel_layout);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/store-v3",
     *      operationId="storeV3HotelLayout",
     *      tags={"Hotel Layout"},
     *      summary="Store v3 new or update hotel layout",
     *      description="Returns hotel layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_layout object for create new data Hotel Layout <b>or</b>
                    <br> - Fill in the id_hotel_layout object for update data Hotel Layout
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="room_name", type="string", example="Standart room"),
     *              @OA\Property(property="room_type", type="string", example="Budget single room"),
     *              @OA\Property(property="number_of_room", type="int", example="2"),
     *              @OA\Property(property="smoking_policy", type="string", example="There is a place for smoking area"),
     *              @OA\Property(property="guest_count", type="int", example="3"),
     *              @OA\Property(property="room_size", type="string", example="40 meters"),
     *              @OA\Property(property="price", type="double", example="129.5"),
     *              @OA\Property(
     *                  property="bed_layout",
     *                  type="array",
     *                  example={
     *                      {"bed_type": "Single bed", "amount": "2"},
     *                      {"bed_type": "King bed", "amount": "1"},
     *                  },
     *                  @OA\Items(
     *                      @OA\Property(property="bed_type", type="string", example="Single bed"),
     *                      @OA\Property(property="amount", type="int", example="2"),
     *                  ),
     *              ),
     *              @OA\Property(
     *                  property="amenities",
     *                  type="array",
     *                  example={"Air Conditioning","Spa Tub","Flat-screen TV"},
     *                  @OA\Items(
     *                      @OA\Property(type="string"),
     *                  ),
     *              ),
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
    public function storeV3(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout',
            'id_hotel',
            'room_name',
            'room_type',
            'number_of_room',
            'smoking_policy',
            'guest_count',
            'room_size',
            'price',
            'bed_layout',
            'amenities',
            'soft_delete',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $room_name = $requestData['room_name'] ?? null;
        $room_type = $requestData['room_type'] ?? null;
        $number_of_room = $requestData['number_of_room'] ?? null;
        $smoking_policy = $requestData['smoking_policy'] ?? null;
        $guest_count = $requestData['guest_count'] ?? null;
        $room_size = $requestData['room_size'] ?? null;
        $price = $requestData['price'] ?? null;
        $bed_layout = $requestData['bed_layout'] ?? null;
        $amenities = $requestData['amenities'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_layout != null){
            $data = HotelLayout::find($id_hotel_layout);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$id_hotel) return ResultHelpers::errors('ID Hotel must filled for new data.', 400, false);

            $data = new HotelLayout();
            $data->soft_delete = 0;
        }

        $id_hotel && $data->id_hotel = $id_hotel;
        $room_name && $data->room_name = $room_name;
        $room_type && $data->room_type = $room_type;
        $number_of_room && $data->number_of_room = $number_of_room;
        $smoking_policy && $data->smoking_policy = $smoking_policy;
        $guest_count && $data->guest_count = $guest_count;
        $room_size && $data->room_size = $room_size;
        $price && $data->price = $price;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();
        $id_hotel_layout = $data->id_hotel_layout;

        if($bed_layout){
            HotelBed::where('id_hotel_layout', $id_hotel_layout)
                ->update([
                    'soft_delete' => 1
                ]);
            foreach ($bed_layout as $key => $value) {
                $bed = HotelBed::where('id_hotel_layout', $id_hotel_layout)
                    ->where('bed_type', $value['bed_type'])
                    ->first();
    
                if(!$bed){
                    $bed = new HotelBed();
                    $bed->id_hotel_layout = $id_hotel_layout;
                    $bed->bed_type = $value['bed_type'];
                }else $bed->soft_delete = 0;
    
                $value['amount'] && $bed->amount = $value['amount'];
                $bed->save();
            }
        }

        HotelAmenities::where('id_hotel_layout', $id_hotel_layout)
            ->forceDelete();

        if($amenities){
            foreach ($amenities as $key => $value) {
                $new_amenitites = new HotelAmenities();
                $new_amenitites->id_hotel = $data->id_hotel;
                $new_amenitites->amenities_name = $value;
                $new_amenitites->id_hotel_layout = $id_hotel_layout;
                $new_amenitites->save();
            }
        }

        $data = HotelLayout::with(['HotelBed','Amenities'])
            ->find($id_hotel_layout);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/bed/store",
     *      operationId="storeHotelLayoutBed",
     *      tags={"Hotel Layout"},
     *      summary="Store new or update hotel bed layout",
     *      description="Returns hotel bed layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_bed object for create new data Hotel Bed <b>or</b>
                    <br> - Fill in the id_hotel_bed object for update data Hotel Bed
                    <br> - id_hotel_layout is get from Hotel Layout <b>(required for new data)</b>
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_bed", type="int", example="1"),
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="bed_type", type="string", example="Single bed"),
     *              @OA\Property(property="amount", type="int", example="2"),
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
    public function storeBed(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_bed',
            'id_hotel_layout',
            'bed_type',
            'amount',
            'soft_delete',
        ]);

        $id_hotel_bed = $requestData['id_hotel_bed'] ?? null;
        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $bed_type = $requestData['bed_type'] ?? null;
        $amount = $requestData['amount'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_bed != null){
            $data = HotelBed::find($id_hotel_bed);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$id_hotel_layout) return ResultHelpers::errors('ID Hotel Layout must filled for new data.', 400, false);

            $data = new HotelBed();
            $data->soft_delete = 0;
        }

        $id_hotel_layout && $data->id_hotel_layout = $id_hotel_layout;
        $bed_type && $data->bed_type = $bed_type;
        $amount && $data->amount = $amount;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/bed/store-v2",
     *      operationId="storeV2HotelLayoutBed",
     *      tags={"Hotel Layout"},
     *      summary="Store only new hotel bed layout on array formdata",
     *      description="Returns hotel bed layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_layout is get from Hotel Layout <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(
     *                  property="bed_layout",
     *                  type="array",
     *                  example={
     *                      {"id_hotel_layout": "1", "bed_type": "Single bed", "amount": "2"},
     *                      {"id_hotel_layout": "1", "bed_type": "King bed", "amount": "1"},
     *                  },
     *                  @OA\Items(
     *                      @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *                      @OA\Property(property="bed_type", type="string", example="Single bed"),
     *                      @OA\Property(property="amount", type="int", example="2"),
     *                  ),
     *              ),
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
    public function storeBedV2(Request $request)
    {
        $requestData = $request->only([
            'bed_layout',
        ]);

        $bed_layout = $requestData['bed_layout'] ?? null;

        if($bed_layout){
            foreach ($bed_layout as $key => $value) {
                $data = HotelBed::where('id_hotel_layout', $value['id_hotel_layout'])
                    ->where('bed_type', $value['bed_type'])
                    ->first();
    
                if(!$data){
                    $data = new HotelBed();
                    $data->id_hotel_layout = $value['id_hotel_layout'];
                    $data->bed_type = $value['bed_type'];
                }else $data->soft_delete = 0;
    
                $value['amount'] && $data->amount = $value['amount'];
                $data->save();
            }
        }

        return ResultHelpers::success('Hotel bed saved successfully.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/show",
     *      operationId="showHotelLayout",
     *      tags={"Hotel Layout"},
     *      summary="Show hotel layout",
     *      description="Returns hotel layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is get from Hotel <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $data = HotelLayout::where('id_hotel', $id_hotel)
            ->with(['HotelLayoutPhoto','HotelBed' => function ($with) {
                $with->where('hotel_bed.soft_delete', 0);
            }])
            ->where('hotel_layout.soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/show-v2",
     *      operationId="showV2HotelLayout",
     *      tags={"Hotel Layout"},
     *      summary="Show V2 hotel layout",
     *      description="Returns hotel layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is get from Hotel <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
    public function showV2(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $data = HotelLayout::where('id_hotel', $id_hotel)
            ->with(['HotelLayoutPhoto','HotelBed' => function ($with) {
                $with->where('hotel_bed.soft_delete', 0);
            }])
            ->where('hotel_layout.soft_delete', 0)
            ->get()
            ->groupBy('room_name');

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout/show-v3",
     *      operationId="showV3HotelLayout",
     *      tags={"Hotel Layout"},
     *      summary="Show V3 hotel layout",
     *      description="Returns hotel layout data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_layout is get from Hotel Layout <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
    public function showV3(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $data = HotelLayout::where('hotel_layout.soft_delete', 0)
            ->with(['HotelLayoutPhoto','Amenities','HotelBed' => function ($with) {
                $with->where('hotel_bed.soft_delete', 0);
            }])
            ->find($id_hotel_layout);

        return ResultHelpers::success($data, 200, true);
    }
}
