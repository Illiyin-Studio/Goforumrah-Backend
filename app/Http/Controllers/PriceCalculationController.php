<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\PriceCalculation;
use Illuminate\Http\Request;

class PriceCalculationController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-price-calculation/store",
     *      operationId="hotelPriceCalculation",
     *      tags={"Hotel Price Calculation"},
     *      summary="Hotel Price Calculation Store",
     *      description="return price calculation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                - remove id_price_calculation to store new data <br>
                - all value Represented as a percentage ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_price_calculation", type="int", example=1),
     *              @OA\Property(property="wholesale_cost", type="int", example="100"),
     *              @OA\Property(property="commission_rate", type="int", example="15"),
     *              @OA\Property(property="processing_fee_rate", type="int", example="2.5"),
     *              @OA\Property(property="sales_marketing_cost_rate", type="int", example="15"),
     *              @OA\Property(property="profit_margin_rate", type="int", example="40"),
     *              @OA\Property(property="selling_rate_discount", type="int", example="30"),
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

    public function Store(Request $request)
    {
        $requestData = $request->only(
            [
                'id_price_calculation',
                'wholesale_cost',
                'commission_rate',
                'processing_fee_rate',
                'sales_marketing_cost_rate',
                'profit_margin_rate',
                'selling_rate_discount',
                'soft_delete'
            ]
        );

        $id_price_calculation = $requestData['id_price_calculation'] ?? null;
        $commission_rate = $requestData['commission_rate'] ?? null;
        $wholesale_cost = $requestData['wholesale_cost'] ?? null;
        $processing_fee_rate = $requestData['processing_fee_rate'] ?? null;
        $sales_marketing_cost_rate = $requestData['sales_marketing_cost_rate'] ?? null;
        $profit_margin_rate = $requestData['profit_margin_rate'] ?? null;
        $selling_rate_discount = $requestData['selling_rate_discount'] ?? null;;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_price_calculation) {
            $priceCalculation = PriceCalculation::find($id_price_calculation);
            if (!$priceCalculation) return ResultHelpers::errors('price calculation data not found', 400, false);
        }
        if (!$id_price_calculation) {
            $priceCalculation = new PriceCalculation();
            $priceCalculation->soft_delete = 0;
        }

        $wholesale_cost && $priceCalculation->wholesale_cost = $wholesale_cost;
        $commission_rate && $priceCalculation->commission_rate = $commission_rate;
        $processing_fee_rate && $priceCalculation->processing_fee_rate = $processing_fee_rate;
        $sales_marketing_cost_rate && $priceCalculation->sales_marketing_cost_rate = $sales_marketing_cost_rate;
        $profit_margin_rate && $priceCalculation->profit_margin_rate = $profit_margin_rate;
        $selling_rate_discount && $priceCalculation->selling_rate_discount = $selling_rate_discount;
        $soft_delete !== null && $priceCalculation->soft_delete = $soft_delete;
        $priceCalculation->save();

        return ResultHelpers::success($priceCalculation, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-price-calculation/show",
     *      operationId="hotelPriceCalculationShow",
     *      tags={"Hotel Price Calculation"},
     *      summary="Hotel Price Calculation Store show",
     *      description="return price calculation data show",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>  ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_price_calculation", type="int", example=1)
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
        $requestData = $request->only(
            [
                'id_price_calculation'
            ]
        );

        $id_price_calculation = $requestData['id_price_calculation'] ?? null;

        $priceCalculation = PriceCalculation::where(function ($query) use ($id_price_calculation) {
            $id_price_calculation && $query->where('id_price_calculation', $id_price_calculation);
        })
            ->where('soft_delete', 0)
            ->first();
        return ResultHelpers::success($priceCalculation, 200, true);
    }
}
