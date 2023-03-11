<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Models\Hotel;
use App\Models\HotelPhoto;

class HotelPhotoController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-photo/store",
     *      operationId="storeHotelPhoto",
     *      tags={"Hotel Photo"},
     *      summary="Store new or update hotel photo",
     *      description="Returns hotel photo data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is get from Hotel <b>(required)</b>
                    <br> - photos is <b>array of base64 string datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(
     *                  property="photos",
     *                  type="array",
     *                  example={"photo1_base64", "photo2_base64", "photo3_base64"},
     *                  @OA\Items(type="string"),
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
            'photos',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $photos = $requestData['photos'] ?? null;

        $hotel = Hotel::find($id_hotel);

        if(!$hotel) return ResultHelpers::errors('Data hotel not found.', 400, false);

        if($photos){
            foreach ($photos as $key => $value) {
                try {
                    $data = new HotelPhoto();
                    $data->id_hotel = $id_hotel;
                    
                    $image_64 = $value; //your base64 encoded data
    
                    $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf
    
                    $replace = substr($image_64, 0, strpos($image_64, ',')+1); 
    
                    // find substring fro replace here eg: data:image/png;base64,
    
                    $image = str_replace($replace, '', $image_64); 
    
                    $image = str_replace(' ', '+', $image); 
    
                    $image_name = Carbon::now()->timestamp.'-'.Str::random(10).'.'.$extension;
                    $image_path = 'hotel_photos/'.$image_name;
    
                    Storage::disk('public')->put($image_path, base64_decode($image));
                    $data->photo = $image_path;
                    $data->save();

                } catch (\Throwable $th) {
                    //throw $th;
                }
            }
        }

        return ResultHelpers::success('Success save photos', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-photo/show",
     *      operationId="showHotelPhoto",
     *      tags={"Hotel Photo"},
     *      summary="Show hotel photo",
     *      description="Returns hotel photo data",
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
        $data = HotelPhoto::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            $url_photo = Storage::disk('public')->url($value->photo);
            $value['photo'] = $url_photo;
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-photo/delete",
     *      operationId="deleteHotelPhoto",
     *      tags={"Hotel Photo"},
     *      summary="Delete new or update hotel photo",
     *      description="Returns hotel photo data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_photo", type="int", example="1"),
     *              @OA\Property(
     *                  property="photos",
     *                  type="array",
     *                  example={"photo1_base64", "photo2_base64", "photo3_base64"},
     *                  @OA\Items(type="string"),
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
    public function delete(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_photo',
        ]);

        $id_hotel_photo = $requestData['id_hotel_photo'] ?? null;

        $data = HotelPhoto::find($id_hotel_photo);
        if(!$data) return ResultHelpers::errors('Data  not found.', 400, false);

        Storage::disk('public')->delete($data->photo);

        $data->soft_delete = 1;
        $data->save();

        return ResultHelpers::success('Success save photos', 200, true);
    }
    
}
