<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use App\Models\CarBusiness;
use App\Models\CarBusinessFleet;
use App\Models\CarAllocation;
use App\Models\CarBooking;

class CarBusinessAllocationController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-allocation/show",
     *      operationId="showCarBusinessAllocation",
     *      tags={"Car Business Allocation"},
     *      summary="Show car business allocation",
     *      description="Returns car business allocation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b> for <b>retrieve group by car business</b>
                    <br> - date default this month",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="date", type="string", example="2023-08-01"),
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
            'id_car_business',
            'date',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $date = $requestData['date'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Car Business not found.', 400, false);

        if($date) $date = Carbon::parse($date);
        else $date = Carbon::now();

        $start_date = $date->copy()->firstOfMonth();
        $end_date = $date->copy()->endOfMonth();

        $data = CarBusinessFleet::where('soft_delete', 0)
            ->where('id_car_business', $id_car_business)
            ->orderBy('id_car_business_fleet', 'DESC')
            ->get();

        foreach ($data as $key => $value) {
            $diff_date = $start_date->diff($end_date)->days;
            $date_now = $start_date->copy();
            $allocation = [];
            for($i = 0; $i <= $diff_date; $i++){
                $car_allocation = CarAllocation::where('id_car_business_fleet', $value->id_car_business_fleet)
                    ->whereDate('date', $date_now)
                    ->where('soft_delete', 0)
                    ->first();

                if($car_allocation){
                    $allocation[$i]['status_available'] = (int)$car_allocation->status_available ?? 1;
                    $allocation[$i]['total_car'] = $car_allocation->total_car ?? $value->total_car;
                    $allocation[$i]['price'] = $car_allocation->price ?? $value->price;
                }else{
                    $allocation[$i]['status_available'] = 1;
                    $allocation[$i]['total_car'] = $value->total_car;
                    $allocation[$i]['price'] = $value->price;
                }

                $allocation[$i]['date'] = $date_now->copy()->toDateString();
                $allocation[$i]['date_number'] = $date_now->copy()->day;
                $date_now->addDays(1);
            }

            $value['allocation'] = $allocation;
        }

        return ResultHelpers::success($data, 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-allocation/show-for-edit",
     *      operationId="showForEditCarBusinessAllocation",
     *      tags={"Car Business Allocation"},
     *      summary="Show for edit car business allocation",
     *      description="Returns car business allocation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is <b>required</b>
                    <br> - date default this month",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="date", type="string", example="2023-08-01"),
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
    public function showForEdit(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'date',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $date = $requestData['date'] ?? null;

        $data = CarBusinessFleet::find($id_car_business_fleet);
        if(!$data) return ResultHelpers::errors('Car Business Fleet not found.', 400, false);

        if($date) $date = Carbon::parse($date);
        else $date = Carbon::now();

        $start_date = $date->copy()->firstOfMonth();
        $end_date = $date->copy()->endOfMonth();

        $first_allocation = CarAllocation::where('id_car_business_fleet', $id_car_business_fleet)
            ->whereDate('date', $start_date->copy()->toDateString())
            ->where('soft_delete', 0)
            ->first();

        $allocation_edit['start_date'] = $start_date->copy()->toDateString();
        $allocation_edit['end_date'] = $end_date->copy()->toDateString();

        if($first_allocation){
            $allocation_edit['status_available'] = (int)$first_allocation->status_available ?? 1;
            $allocation_edit['total_car'] = $first_allocation->total_car ?? $data->total_car;
            $allocation_edit['price'] = $first_allocation->price ?? $data->price;
        }else{
            $allocation_edit['status_available'] = 1;
            $allocation_edit['total_car'] = $data->total_car;
            $allocation_edit['price'] = $data->price;
        }

        $data['allocation_edit'] = $allocation_edit;

        return ResultHelpers::success($data, 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business-allocation/store",
     *      operationId="storeCarBusinessAllocation",
     *      tags={"Car Business Allocation"},
     *      summary="Store new or update car allocation",
     *      description="Returns car allocation data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is required
                    <br> - start_date & end date is required
                    <br> - Remove price object to set default price for that car
                    <br> - status_available (0 = closed, 1 = open)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="total_car", type="int", example="1"),
     *              @OA\Property(property="status_available", type="int", example="1"),
     *              @OA\Property(property="start_date", type="string", example="2023-05-10"),
     *              @OA\Property(property="end_date", type="string", example="2023-05-10"),
     *              @OA\Property(property="price", type="int", example="null"),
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
            'id_car_business_fleet',
            'total_car',
            'status_available',
            'start_date',
            'end_date',
            'price',
            'soft_delete',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $total_car = $requestData['total_car'] ?? null;
        $status_available = $requestData['status_available'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $end_date = $requestData['end_date'] ?? null;
        $price = $requestData['price'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        // For Hardcode default status_available is active
        $status_available = 1;

        $car_business_fleet = CarBusinessFleet::find($id_car_business_fleet);
        if (!$car_business_fleet) return ResultHelpers::errors('Car business fleet not found.', 400, false);

        $carbon_start = Carbon::parse($start_date);
        $carbon_end = Carbon::parse($end_date);

        $diff_date = $carbon_start->diff($carbon_end)->days;
        $date_now = $carbon_start->copy();
        for($i = 0; $i <= $diff_date; $i++){
            $data = CarAllocation::where('id_car_business_fleet', $id_car_business_fleet)
                ->whereDate('date', $date_now->copy()->toDateString())
                ->first();

            if(!$data){
                $data = new CarAllocation();
                $data->id_car_business_fleet = $id_car_business_fleet;
                $data->date = $date_now->copy()->toDateString();
            }else $data->soft_delete = 0;

            if($total_car){
                if($total_car > $car_business_fleet->total_car) return ResultHelpers::errors('Car to sell exceeds the total available car..', 400, false);
                else $data->total_car = $total_car;
            }else $data->total_car = $car_business_fleet->total_car;

            $booked_car = CarBooking::where('id_car_business_fleet', $id_car_business_fleet)
                ->whereDate('pickup_date_time', '<=', $date_now->copy()->toDateString())
                ->whereDate('dropoff_date_time', '>=', $date_now->copy()->toDateString())
                ->where('soft_delete', 0)
                ->where('status', '<=', 2)
                ->count();

            $data->booked = $booked_car;
            $data->status_available = $status_available;

            if($price) $data->price = $price;
            else $data->price = $car_business_fleet->price;

            $soft_delete != null && $data->soft_delete = $soft_delete;
            $data->save();
            $date_now->addDays(1);
        }

        return ResultHelpers::success('Data car allocation was updated.', 200, true);
    }
}
