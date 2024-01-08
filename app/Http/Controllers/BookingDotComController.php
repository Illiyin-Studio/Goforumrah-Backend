<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;

class BookingDotComController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\POST(
     *      path="/booking-dot-com/hotels/synchronize",
     *      operationId="synchronizeHotelsBookingDotCom",
     *      tags={"Booking Dot Com - Rapid API"},
     *      summary="Synchronize all hotel data",
     *      description="Returns all hotel Data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b> page (each page is retrieve 500 data) default: 0 for only retrieve 500 data hotels",
     *          required=false,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="page", type="int", example="0"),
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

    public function hotelsSynchronize(Request $request)
    {
        $requestData = $request->only([
            'page',
        ]);

        $page = $requestData['page'] ?? 0;

        for($i = 0; $i <= $page; $i++){
            try {
                $response = Http::withHeaders([
                    'X-RapidAPI-Host' => env('RAPID_API_HOST'),
                    'X-RapidAPI-Key' => env('RAPID_API_KEY'),
                ])->get('https://booking-com.p.rapidapi.com/v1/static/hotels?country=sa&page='.$i);
    
                $data = json_decode($response->getBody());
                
                if($data){
                    foreach ($data->result as $key => $value) {
                        $hotel = Hotel::where('property_name', $value->name)
                            ->where('postcode', $value->zip)
                            ->update([
                                'hotel_id_bdc' => $value->hotel_id
                            ]);
                    }
                }
            } catch (\Throwable $th) {
                throw $th;
            }
        }
        
        return ResultHelpers::success('Synchronize finished.', 200, true);
    }
}
