<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\CarBusiness;
use App\Models\HotelBusiness;
use App\Models\Withdraw;
use Illuminate\Http\Request;

class WithdrawController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/withdraw/store",
     *      operationId="withdrawStore",
     *      tags={"Withdraw"},
     *      summary="Withdraw Store",
     *      description="Returns store status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                -  status = (1 : request, 2 : Transferred)<br>
                - businses_type = (1: car, 2 = hotel) <br>
                - remove id_withdraw to store new data <br>
                - only update by id_withdraw    ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw", type="int", example=1),
     *              @OA\Property(property="total_value", type="int", example=500),
     *              @OA\Property(property="business_type", type="", example=1),
     *              @OA\Property(property="id_business", type="int", example=1),
     *              @OA\Property(property="status", type="int", example=1),
     *              @OA\Property(property="soft_delete", type="int", example=1),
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
            'id_withdraw',
            'total_value',
            'business_type',
            'id_business',
            'status',
            'soft_delete'
        ]);

        $id_withdraw = $requestData['id_withdraw'] ?? null;
        $total_value = $requestData['total_value'] ?? null;
        $business_type = $requestData['business_type'] ?? null;
        $id_business = $requestData['id_business'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        $withdraw = Withdraw::find($id_withdraw);
        if (!$withdraw) $withdraw = new Withdraw();

        if ($business_type == 1) {
            $carBusiness = CarBusiness::find($id_business);
            if ($carBusiness) $withdraw->id_business = $id_business;
            else return ResultHelpers::errors('Car Business not found', 400, false);
        }

        if ($business_type == 2) {
            $hotelBusiness = HotelBusiness::find($id_business);
            if ($hotelBusiness) $withdraw->id_business = $id_business;
            else return ResultHelpers::errors('hotel Business not found', 400, false);
        }
        $business_type && $withdraw->business_type = $business_type;
        $total_value && $withdraw->total_value = $total_value;
        $status && $withdraw->status = $status;
        $soft_delete !== null && $withdraw->soft_delete = $soft_delete;
        $withdraw->save();

        return ResultHelpers::success($withdraw, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/withdraw/show",
     *      operationId="withdrawShow",
     *      tags={"Withdraw"},
     *      summary="Withdraw Show",
     *      description="Returns Show withdraw",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                -   ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw", type="int", example=1),
     *              @OA\Property(property="business_type", type="int", example=1),
     *              @OA\Property(property="id_business", type="int", example=1),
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
            'id_withdraw',
            'business_type',
            'id_business',
        ]);

        $id_withdraw = $requestData['id_withdraw'] ?? null;
        $id_business = $requestData['id_business'] ?? null;
        $business_type = $requestData['business_type'] ?? null;

        $withdraw = Withdraw::where(function ($query) use ($id_withdraw, $id_business, $business_type) {
            $id_withdraw && $query->where('id_withdraw', $id_withdraw);
            $id_business && $query->where('id_business', $id_business);
            $business_type && $query->where('business_type', $business_type);
        })->where('soft_delete', 0)->get();

        foreach ($withdraw as $item) {
            if ($item['business_type'] == 1) {
                $carBusiness = CarBusiness::find($item['id_business']);
                $item['business'] = $carBusiness;
            }
            if ($item['business_type'] == 2) {
                $hotelBusiness = HotelBusiness::find($item['id_business']);
                $item['business'] = $hotelBusiness;
            }
        }

        return ResultHelpers::success($withdraw, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/withdraw/update-status",
     *      operationId="withdrawUpdateStatus",
     *      tags={"Withdraw"},
     *      summary="Withdraw Update status",
     *      description="Returns status update",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                -  status = (1 : request, 2 : Transferred)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw", type="int", example=1),
     *              @OA\Property(property="status", type="int", example=1)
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

    public function updateStatus(Request $request)
    {
        $requestData = $request->only([
            'id_withdraw',
            'status',
        ]);

        $id_withdraw = $requestData['id_withdraw'] ?? null;
        $status = $requestData['status'] ?? null;

        if (!$id_withdraw) return ResultHelpers::errors('id_withdraw required', 400, false);
        $withdraw = Withdraw::find($id_withdraw);
        if (!$withdraw) return ResultHelpers::errors('data withdraw not found', 400, false);
        $status && $withdraw->status = $status;
        $withdraw->save();

        return ResultHelpers::success($withdraw, 200, false);
    }
}
