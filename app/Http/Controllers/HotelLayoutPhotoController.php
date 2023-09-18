<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Models\HotelLayout;
use App\Models\HotelLayoutPhoto;

class HotelLayoutPhotoController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout-photo/store",
     *      operationId="storeHotelLayoutPhoto",
     *      tags={"Hotel Layout Photo"},
     *      summary="Store new or update hotel layout photo",
     *      description="Returns hotel layout photo data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_layout is get from Hotel Layout <b>(required)</b>
                    <br> - photos is <b>array of base64 string datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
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
            'id_hotel_layout',
            'photos',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $photos = $requestData['photos'] ?? null;

        $hotel_layout = HotelLayout::find($id_hotel_layout);

        if(!$hotel_layout) return ResultHelpers::errors('Data hotel layout not found.', 400, false);

        if($photos){
            foreach ($photos as $key => $value) {
                try {
                    $data = new HotelLayoutPhoto();
                    $data->id_hotel_layout = $id_hotel_layout;
                    
                    $image_64 = $value; //your base64 encoded data
    
                    $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf
    
                    $replace = substr($image_64, 0, strpos($image_64, ',')+1); 
    
                    // find substring fro replace here eg: data:image/png;base64,
    
                    $image = str_replace($replace, '', $image_64); 
    
                    $image = str_replace(' ', '+', $image); 
    
                    $image_name = Carbon::now()->timestamp.'-'.Str::random(10).'.'.$extension;
                    $image_path = 'hotel_layout_photos/'.$image_name;
    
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
     *      path="/hotel-layout-photo/show",
     *      operationId="showHotelLayoutPhoto",
     *      tags={"Hotel Layout Photo"},
     *      summary="Show hotel photo",
     *      description="Returns hotel photo data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_layout is get from Hotel <b>(required)</b>",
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout',
        ]);

        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $data = HotelLayoutPhoto::where('id_hotel_layout', $id_hotel_layout)
            ->where('soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout-photo/show-v2",
     *      operationId="showV2HotelLayoutPhoto",
     *      tags={"Hotel Layout Photo"},
     *      summary="Show V2 hotel photo",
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
    public function showV2(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $data = HotelLayout::where('id_hotel', $id_hotel)
            ->with(['HotelLayoutPhoto'])
            ->select([
                'id_hotel_layout',
                'room_name',
                'room_type',
            ])
            ->where('hotel_layout.soft_delete', 0)
            ->get()
            ->groupBy('room_name');

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout-photo/delete",
     *      operationId="deleteHotelLayoutPhoto",
     *      tags={"Hotel Layout Photo"},
     *      summary="Delete new or update hotel photo",
     *      description="Returns hotel photo data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_layout_photo", type="int", example="1"),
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
            'id_hotel_layout_photo',
        ]);

        $id_hotel_layout_photo = $requestData['id_hotel_layout_photo'] ?? null;

        $data = HotelLayoutPhoto::find($id_hotel_layout_photo);
        if(!$data) return ResultHelpers::errors('Data  not found.', 400, false);

        Storage::disk('public')->delete($data->photo);

        $data->soft_delete = 1;
        $data->save();

        return ResultHelpers::success('Success delete photos', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-layout-photo/delete-v2",
     *      operationId="deleteV2HotelLayoutPhoto",
     *      tags={"Hotel Layout Photo"},
     *      summary="Delete V2 new or update hotel photo",
     *      description="Returns hotel photo data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(
     *                  property="id_hotel_layout_photo",
     *                  type="array",
     *                  example={"1", "2", "3"},
     *                  @OA\Items(type="int"),
     *              ),
     *          )
     *          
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
    public function deleteV2(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_layout_photo',
        ]);

        $id_hotel_layout_photo = $requestData['id_hotel_layout_photo'] ?? null;

        if($id_hotel_layout_photo){
            foreach ($id_hotel_layout_photo as $key => $value) {
                $data = HotelLayoutPhoto::find($value);
                if($data){
                    Storage::disk('public')->delete($data->photo);
            
                    $data->soft_delete = 1;
                    $data->save();
                }
            }
        }

        return ResultHelpers::success('Success delete photos', 200, true);
    }
}
