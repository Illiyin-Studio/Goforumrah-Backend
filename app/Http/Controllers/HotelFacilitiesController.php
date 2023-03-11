<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;
use App\Models\HotelFacilities;

class HotelFacilitiesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-facilities/store",
     *      operationId="storeHotelFacilities",
     *      tags={"Hotel Facilities"},
     *      summary="Store new or update hotel facilities",
     *      description="Returns hotel facilities data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_facilities object for create new data Hotel Facilities <b>or</b>
                    <br> - Fill in the id_hotel_facilities object for update data Hotel Facilities
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - languages is <b>array datatype</b>
                    <br> - facilities is <b>array datatype</b>
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_facilities", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="parking", type="string", example="Basement fit for 25 cars"),
     *              @OA\Property(property="breakfast", type="string", example="Breakfast available"),
     *              @OA\Property(property="breakfast_price", type="double", example="20.75"),
     *              @OA\Property(
     *                  property="languages",
     *                  type="array",
     *                  example={"English","Arabic"},
     *                  @OA\Items(type="string"),
     *              ),
     *              @OA\Property(
     *                  property="facilities",
     *                  type="array",
     *                  example={"Restaurant","Airport Suffle","Spa","Bathub"},
     *                  @OA\Items(type="string"),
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
            'id_hotel_facilities',
            'id_hotel',
            'parking',
            'breakfast',
            'breakfast_price',
            'languages',
            'facilities',
            'soft_delete',
        ]);

        $id_hotel_facilities = $requestData['id_hotel_facilities'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $parking = $requestData['parking'] ?? null;
        $breakfast = $requestData['breakfast'] ?? null;
        $breakfast_price = $requestData['breakfast_price'] ?? null;
        $languages = $requestData['languages'] ?? null;
        $facilities = $requestData['facilities'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_facilities != null){
            $data = HotelFacilities::find($id_hotel_facilities);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            $data = HotelFacilities::where('id_hotel', $id_hotel)
                ->first();

            if(!$data){
                if (!$id_hotel) return ResultHelpers::errors('ID Hotel must filled for new data.', 400, false);
    
                $data = new HotelFacilities();
            }
            $data->soft_delete = 0;
        }

        $id_hotel && $data->id_hotel = $id_hotel;
        $parking && $data->parking = $parking;
        $breakfast && $data->breakfast = $breakfast;
        $breakfast_price && $data->breakfast_price = $breakfast_price;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        if($facilities){
            if(!is_array($facilities)){
                $facilities = str_replace('[', '', $facilities);
                $facilities = str_replace(']', '', $facilities);
                $facilities = str_replace(' ,', ',', $facilities);
                $facilities = str_replace(', ', ',', $facilities);
                $facilities = str_replace('\'', '', $facilities);
                $facilities = str_replace('\"', '', $facilities);
            }else{
                $facilities = implode(',', $facilities);
            }

            $data->facilities = $facilities;
        }

        if($languages){
            if(!is_array($languages)){
                $languages = str_replace('[', '', $languages);
                $languages = str_replace(']', '', $languages);
                $languages = str_replace(' ,', ',', $languages);
                $languages = str_replace(', ', ',', $languages);
                $languages = str_replace('\'', '', $languages);
                $languages = str_replace('\"', '', $languages);
            }else{
                $languages = implode(',', $languages);
            }

            $data->languages = $languages;
        }

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-facilities/show",
     *      operationId="showHotelFacilities",
     *      tags={"Hotel Facilities"},
     *      summary="Show hotel facilities",
     *      description="Returns hotel facilities data",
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
        $data = HotelFacilities::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
