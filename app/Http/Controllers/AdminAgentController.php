<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\AuthenticationToken;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
                 - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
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
        $status = $requestData['status'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = Customer::where('soft_delete', 0)->where('type_customer', 2);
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
        if ($status) {
            $data->where('status', $status);
        }
        $data = $data->paginate($show_per_page);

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
                 - id_agent <b>is required</b>",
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
            'customer_personal.fullname',
            'customer_personal.email',
            'customer_personal.profile_photo',
            'customer.status',
            'customer.created_at as joined'
        ])->find($id_agent);

        if (!$personal) return ResultHelpers::errors('agent not found', 400, false);
        $data['personal_info'] = $personal;

        $last_active = AuthenticationToken::where('user_auth', "customer-$id_agent")->latest()->first();
        $data['personal_info']['last_active'] = $last_active ? $last_active->updated_at : $agent->created_at;

        return ResultHelpers::success($data, 200, true);

        $bookingList = [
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
    }
}
