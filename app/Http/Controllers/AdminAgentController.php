<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\AuthenticationToken;
use App\Models\CarBooking;
use App\Models\Customer;
use App\Models\HotelBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAgentController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-agent/statistic",
     *      operationId="adminAgentStatistic",
     *      tags={"Admin Agent"},
     *      summary="Show list of  agent statistic",
     *      description="Returns agent statistic data",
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

    public function statistic()
    {
        $now = Carbon::now();
        $listed_agent = Customer::where('soft_delete', 0)->where('type_customer', 2)
            ->count();
        $listed_agent_before = Customer::where('soft_delete', 0)->where('type_customer', 2)
            ->whereDate('created_at', '<=', $now->copy()->subMonths(1)->format('Y-m-d'))
            ->count();
        $listed_agent_before != 0 ? $listed_agent_percentage = round(($listed_agent_before / $listed_agent) * 100) : $listed_agent_percentage = 0;

        $new_agent = Customer::where('soft_delete', 0)->where('type_customer', 2)
            ->whereDate('created_at', '>=', $now->copy()->firstOfMonth()->format('Y-m-d'))
            ->count();
        $new_agent != 0 ? $new_agent_percentage = round(($new_agent / $listed_agent) * 100) : $new_agent_percentage = 0;
        $active_agent = Customer::where('soft_delete', 0)->where('type_customer', 2)
            ->count();
        $active_agent != 0 ? $active_agent_percentage = round(($active_agent / $listed_agent) * 100) : $active_agent_percentage = 0;
        $inactive_agent = Customer::where('soft_delete', 1)->where('type_customer', 2)
            ->count();
        $inactive_agent != 0 ? $inactive_agent_percentage = round(($inactive_agent / $listed_agent) * 100) : $inactive_agent_percentage = 0;


        $data['listed_agent'] = $listed_agent;
        $data['active_agent'] = $active_agent;
        $data['new_agent'] = $new_agent;
        $data['inactive_agent'] = $inactive_agent;
        $data['listed_agent_percentage'] = $listed_agent_percentage;
        $data['active_agent_percentage'] = $active_agent_percentage;
        $data['new_agent_percentage'] = $new_agent_percentage;
        $data['inactive_agent_percentage'] = $inactive_agent_percentage;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-agent/data",
     *      operationId="adminAgentData",
     *      tags={"Admin Agent"},
     *      summary="admin Agent data",
     *      description="Returns admin Agent data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter (1 = today, 2 = weekly, 3 = monthly, 4 = current year) <br>
                 - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="show_per_page", type="int", example="10"),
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

    public function data(Request $request)
    {
        $requestData = $request->only([
            'status',
            'filter',
            'show_per_page'
        ]);

        $filter = $requestData['filter'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = Customer::where('customer.soft_delete', 0)
            ->where('customer.type_customer', 2)
            ->leftJoin('customer_personal', 'customer.id_customer', '=', 'customer_personal.id_customer');
        if ($filter) {
            if ($filter === 1) {
                $data->whereDate('customer.updated_at', now());
            } else if ($filter === 2) {
                $data->whereBetween('customer.updated_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $data->whereYear('customer.updated_at', now()->year)
                    ->whereMonth('customer.updated_at', now()->month);
            }
        }

        $data->select([
            'customer.id_customer',
            'customer_personal.fullname',
            'customer_personal.email',
            'customer_personal.phone',
            'customer.status',
            DB::raw('(SELECT COUNT(*) FROM hotel_booking WHERE hotel_booking.id_customer = customer.id_customer) +
            (SELECT COUNT(*) FROM car_booking WHERE car_booking.id_customer = customer.id_customer)  as total_booking'),
            'customer.soft_delete',
            'customer.updated_at'
        ]);


        $data = $data->paginate($show_per_page);

        foreach ($data as $customer) {
            $last_active =  AuthenticationToken::where('user_auth', "customer-$customer->id_customer")->latest()->first();
            if ($last_active) {
                $customer['last_active'] = $last_active->updated_at;
            } else if (!$last_active  || $last_active == null) {
                $customer['last_active'] = $customer->updated_at;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-agent/agent-details",
     *      operationId="adminAgentDetailsData",
     *      tags={"Admin Agent"},
     *      summary="admin Agent details data",
     *      description="Returns admin Agent details data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_agent <b>is required</b> <br>
                 - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1"),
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

    public function agentDetails(Request $request)
    {
        $requestData = $request->only([
            'id_agent'
        ]);

        $id_agent = $requestData['id_agent'] ?? null;
        if (!$id_agent) return ResultHelpers::errors('id_agent is required', 400, false);

        $agent = Customer::where('type_customer', 2)->find($id_agent);
        if (!$agent) return ResultHelpers::errors('agent not found', 400, false);

        $agent = Customer::join('customer_personal', 'customer.id_customer', 'customer_personal.id_customer');
        $personal = $agent->select([
            'customer.id_customer',
            'customer_personal.fullname',
            'customer_personal.email',
            'customer_personal.profile_photo',
            'customer.soft_delete',
            'customer.status',
            'customer.created_at as joined'
        ])->find($id_agent);

        if (!$personal) return ResultHelpers::errors('agent personal info not found, please update', 400, false);
        $data['personal_info'] = $personal;

        $last_active = AuthenticationToken::where('user_auth', "customer-$id_agent")->latest()->first();
        $data['personal_info']['last_active'] = $last_active ? $last_active->updated_at : $personal->joined;

        $sales_overview = [
            'January' =>  '',
            'February' => '',
            'March' => '',
            'April' => '',
            'May' => '',
            'June' => '',
            'July' => '',
            'August' => '',
            'September' => '',
            'October' => '',
            'November' => '',
            'December' => ''
        ];


        foreach ($sales_overview as $month => $value) {
            $monthNumber = array_search($month, array_keys($sales_overview)) + 1;

            $total_booking_hotel = HotelBooking::where('soft_delete', 0)
                ->where('id_customer', $id_agent)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', $monthNumber)
                ->count();

            $total_booking_car = CarBooking::where('soft_delete', 0)
                ->where('id_customer', $id_agent)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', $monthNumber)
                ->count();

            $sales_overview[$month] = $total_booking_hotel + $total_booking_car;
        }

        $data['sales_overview'] = $sales_overview;

        $hotel_booking = HotelBooking::where('soft_delete', 0)
            ->where('id_customer', $id_agent);

        $hotel_booking_data = $hotel_booking->select([
            'id_hotel_booking',
            'fullname',
            'checkin',
            'status'
        ])->selectRaw("'hotel' as booking_type")->get();

        $car_booking = CarBooking::where('soft_delete', 0)
            ->where('id_customer', $id_agent);

        $car_booking_data = $car_booking->select([
            'id_car_booking',
            'fullname',
            'pickup_date_time',
            'status'
        ])->selectRaw("'car' as booking_type")->get();

        $data['booking_data'] = $hotel_booking_data->merge($car_booking_data);

        $priceHotel = $hotel_booking->select('price_amount')->get();
        $priceCar = $car_booking->select('total_price')->get();
        $totalPriceHotel = 0;
        $totalPriceCar = 0;

        foreach ($priceHotel as $price) {
            $totalPriceHotel += $price->price_amount;
        }

        foreach ($priceCar as $price) {
            $totalPriceCar += $price->total_price;
        }

        $totalBooking = $hotel_booking->count() + $car_booking->count();
        $completeBooking = $hotel_booking->where('status', 2)->count() + $car_booking->where('status', 2)->count();
        $canceledBooking = $hotel_booking->where('status', 4)->count() + $car_booking->where('status', 4)->count();

        $data['monthly_overview']['transaction'] = $totalPriceCar + $totalPriceHotel;
        $data['monthly_overview']['total_booking'] = $totalBooking;
        $data['monthly_overview']['complete_booking'] = $completeBooking;
        $data['monthly_overview']['canceled_booking'] = $canceledBooking;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-agent/update-status",
     *      operationId="adminAgentUpdateStatus",
     *      tags={"Admin Agent"},
     *      summary="admin Agent Update Status",
     *      description="Returns suspedn status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_agent is required <br>
                 - soft_delete = ( 0 = active, 1 = deleted) <br>
                 - status : ( 1 = unsuspend, 2 = suspend ) <br>
                 - remove soft_delete to suspend/unsuspend agent <br>
                 - remove status to delete the agent",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_agent", type="int", example="1"),
     *              @OA\Property(property="soft_delete", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="2"),
     *              @OA\Property(property="note", type="string", example="agent are die")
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
            'id_agent',
            'soft_delete',
            'status',
            'note'
        ]);

        $id_agent = $requestData['id_agent'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;
        $status = $requestData['status'] ?? null;
        $note = $requestData['note'] ?? null;

        if (!$id_agent) return ResultHelpers::errors('id_agent required', 400, false);
        if ($soft_delete && $status) return ResultHelpers::errors('read the description first', 400, false);

        $agent = Customer::where('type_customer', 2)->find($id_agent);
        if (!$agent)  return ResultHelpers::errors('agent not found', 400, false);

        $message = '';

        if ($soft_delete) {
            $agent->soft_delete =  $soft_delete;
            $soft_delete == 1 && $message = 'agent successfully deleted';
        } else if ($status) {
            $agent->status =  $status;
            $agent->note = $note;
            $status == 2 && $message = 'agent successfully suspended';
            $status == 1 && $message = 'agent successfully actived';
        }
        $agent->save();

        return ResultHelpers::errors($message, 400, false);
    }
}
