<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;
use App\Models\HotelPolicies;

class HotelPoliciesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-policies/store",
     *      operationId="storeHotelPolicies",
     *      tags={"Hotel Policies"},
     *      summary="Store new or update hotel policies",
     *      description="Returns hotel policies data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_policies object for create new data Hotel Policies <b>or</b>
                    <br> - Fill in the id_hotel_policies object for update data Hotel Policies
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - cancellation_day (fill 3 = 3 days of arrival)
                    <br> - protect_against (0 = no, 1 = checked)
                    <br> - pets (0 = no, 1 = allowed pets)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_policies", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="cancellation_day", type="int", example="3"),
     *              @OA\Property(property="protect_against", type="int", example="0"),
     *              @OA\Property(property="checkin_from", type="string", example="14:00"),
     *              @OA\Property(property="checkin_to", type="string", example="16:00"),
     *              @OA\Property(property="checkout_from", type="string", example="11:00"),
     *              @OA\Property(property="checkout_to", type="string", example="13:00"),
     *              @OA\Property(property="children", type="int", example="2"),
     *              @OA\Property(property="pets", type="int", example="1"),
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
            'id_hotel_policies',
            'id_hotel',
            'cancellation_day',
            'protect_against',
            'checkin_from',
            'checkin_to',
            'checkout_from',
            'checkout_to',
            'children',
            'pets',
            'soft_delete',
        ]);

        $id_hotel_policies = $requestData['id_hotel_policies'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $cancellation_day = $requestData['cancellation_day'] ?? null;
        $protect_against = $requestData['protect_against'] ?? null;
        $checkin_from = $requestData['checkin_from'] ?? null;
        $checkin_to = $requestData['checkin_to'] ?? null;
        $checkout_from = $requestData['checkout_from'] ?? null;
        $checkout_to = $requestData['checkout_to'] ?? null;
        $children = $requestData['children'] ?? null;
        $pets = $requestData['pets'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_hotel_policies != null){
            $data = HotelPolicies::find($id_hotel_policies);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$id_hotel) return ResultHelpers::errors('ID Hotel must filled for new data.', 400, false);

            $data = new HotelPolicies();
            $data->soft_delete = 0;
        }

        $id_hotel && $data->id_hotel = $id_hotel;
        $cancellation_day && $data->cancellation_day = $cancellation_day;
        $protect_against && $data->protect_against = $protect_against;
        $checkin_from && $data->checkin_from = $checkin_from;
        $checkin_to && $data->checkin_to = $checkin_to;
        $checkout_from && $data->checkout_from = $checkout_from;
        $checkout_to && $data->checkout_to = $checkout_to;
        $children && $data->children = $children;
        $pets && $data->pets = $pets;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-policies/show",
     *      operationId="showHotelPolicies",
     *      tags={"Hotel Policies"},
     *      summary="Show hotel policies",
     *      description="Returns hotel policies data",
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
        $data = HotelPolicies::where('id_hotel', $id_hotel)
            ->where('soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
