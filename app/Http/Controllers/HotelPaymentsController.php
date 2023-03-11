<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;
use App\Models\HotelPayments;

class HotelPaymentsController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-payments/store",
     *      operationId="storeHotelPayments",
     *      tags={"Hotel Payments"},
     *      summary="Store new or update hotel payments",
     *      description="Returns hotel payments data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_payments object for create new data Hotel Payments <b>or</b>
                    <br> - Fill in the id_hotel_payments object for update data Hotel Payments
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_payments", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="payments", type="string", example="American Express"),
     *              @OA\Property(property="commision_name", type="string", example="Sheraton"),
     *              @OA\Property(property="payment_address", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Mecca, Saudi Arabia"),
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
            'id_hotel_payments',
            'id_hotel',
            'payments',
            'commision_name',
            'payment_address',
            'soft_delete',
        ]);

        $id_hotel_payments = $requestData['id_hotel_payments'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $payments = $requestData['payments'] ?? null;
        $commision_name = $requestData['commision_name'] ?? null;
        $payment_address = $requestData['payment_address'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_payments != null){
            $data = HotelPayments::find($id_hotel_payments);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$id_hotel) return ResultHelpers::errors('ID Hotel must filled for new data.', 400, false);

            $data = new HotelPayments();
            $data->soft_delete = 0;
        }

        $id_hotel && $data->id_hotel = $id_hotel;
        $payments && $data->payments = $payments;
        $commision_name && $data->commision_name = $commision_name;
        $payment_address && $data->payment_address = $payment_address;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-payments/show",
     *      operationId="showHotelPayments",
     *      tags={"Hotel Payments"},
     *      summary="Show hotel payments",
     *      description="Returns hotel payments data",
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
        $data = HotelPayments::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
