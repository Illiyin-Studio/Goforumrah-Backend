<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;
use App\Models\HotelLayout;
use App\Models\HotelAmenities;

class HotelAmenitiesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-amenities/store",
     *      operationId="storeHotelAmenities",
     *      tags={"Hotel Amenities"},
     *      summary="Store new or update hotel amenities",
     *      description="Returns hotel amenities data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is get from Hotel <b>(required)</b>
                    <br> - <b>Hit this API twice will change delete old data and replace with new data</b>
                    <br> - extra_bed (0 = No, 1 = Yes)
                    <br> - amenities is <b>array or object datatype</b>
                    <br> - id_hotel_layout is get from Hotel Layout",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="extra_bed", type="int", example="1"),
     *              @OA\Property(
     *                  property="amenities",
     *                  type="array",
     *                  example={
     *                      {"amenities_name": "Air Conditioning", "id_hotel_layout": {1,2}},
     *                      {"amenities_name": "Spa Tub", "id_hotel_layout": {2}},
     *                      {"amenities_name": "Flat-screen TV", "id_hotel_layout": {1,2}},
     *                  },
     *                  @OA\Items(
     *                      @OA\Property(property="amenities_name", type="object"),
     *                      @OA\Property(property="id_hotel_layout", type="object", 
     *                          type="array", example={1,2},
     *                          @OA\Items(
     *                              @OA\Property(type="int"),
     *                          ),
     *                      ),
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
    public function store(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'extra_bed',
            'amenities',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $extra_bed = $requestData['extra_bed'] ?? null;
        $amenities = $requestData['amenities'] ?? null;

        $hotel = Hotel::find($id_hotel);
        if(!$hotel) return ResultHelpers::errors('Data hotel not found.', 400, false);
        if(!$extra_bed) return ResultHelpers::errors('Extra bed is required.', 400, false);

        HotelAmenities::where('id_hotel', $id_hotel)
            ->forceDelete();
        
        if($amenities){
            foreach ($amenities as $key => $value) {
                foreach ($value['id_hotel_layout'] as $key_layout => $value_layout) {
                    $hotel_layout = HotelLayout::find($value_layout);
                    if($hotel_layout){
                        $data = new HotelAmenities();
                        $data->id_hotel = $id_hotel;
                        $data->extra_bed = $extra_bed;
                        $data->amenities_name = $value['amenities_name'];
                        $data->id_hotel_layout = $value_layout;
                        $data->save();
                    }
                }
            }
        }
        return ResultHelpers::success('Success save amenities', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-amenities/update",
     *      operationId="updateHotelAmenities",
     *      tags={"Hotel Amenities"},
     *      summary="Update new or update hotel amenities",
     *      description="Returns hotel amenities data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is get from Hotel <b>(required)</b>
                    <br> - <b>Hit this API twice will change delete old data and replace with new data</b>
                    <br> - extra_bed (0 = No, 1 = Yes)
                    <br> - amenities is <b>array or object datatype</b>
                    <br> - id_hotel_layout is get from Hotel Layout",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(
     *                  property="amenities",
     *                  type="array",
     *                  example={"Air Conditioning","Spa Tub","Flat-screen TV"},
     *                  @OA\Items(
     *                      @OA\Property(type="string"),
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
    public function update(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout',
            'amenities',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $amenities = $requestData['amenities'] ?? null;

        $hotel_layout = HotelLayout::find($id_hotel_layout);
        if(!$hotel_layout) return ResultHelpers::errors('Data hotel layout not found.', 400, false);

        HotelAmenities::where('id_hotel_layout', $id_hotel_layout)
            ->forceDelete();
        
        if($amenities){
            foreach ($amenities as $key => $value) {
                $data = new HotelAmenities();
                $data->id_hotel = $hotel_layout->id_hotel;
                $data->amenities_name = $value;
                $data->id_hotel_layout = $id_hotel_layout;
                $data->save();
            }
        }
        return ResultHelpers::success('Success save amenities', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-amenities/show",
     *      operationId="showHotelAmenities",
     *      tags={"Hotel Amenities"},
     *      summary="Show hotel amenities",
     *      description="Returns hotel amenities data",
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
        $data = HotelAmenities::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-amenities/show-v2",
     *      operationId="showV2HotelAmenities",
     *      tags={"Hotel Amenities"},
     *      summary="Show V2 hotel amenities",
     *      description="Returns hotel amenities data",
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
            ->with(['Amenities'])
            ->get()
            ->groupBy('room_name');

        return ResultHelpers::success($data, 200, true);
    }
}
