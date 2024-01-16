<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\Models\Customer;
use App\Models\HotelBooking;
use App\Models\AuthenticationToken;

class AdminCustomerController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-customer/statistic",
     *      operationId="statisticAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="Show list of customer statistic",
     *      description="Returns customer statistic data",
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
        $listed_customer = Customer::where('soft_delete', 0)
            ->count();
        $listed_customer_before = Customer::where('soft_delete', 0)
            ->whereDate('created_at', '<=', $now->copy()->subMonths(1)->format('Y-m-d'))
            ->count();
        $listed_customer_before != 0 ? $listed_customer_percentage = round(($listed_customer_before / $listed_customer) * 100) : $listed_customer_percentage = 0;

        $new_customer = Customer::where('soft_delete', 0)
            ->whereDate('created_at', '>=', $now->copy()->firstOfMonth()->format('Y-m-d'))
            ->count();
        $new_customer != 0 ? $new_customer_percentage = round(($new_customer / $listed_customer) * 100) : $new_customer_percentage = 0;

        $active_customer = Customer::where('soft_delete', 0)
            ->whereDate('status', 3)
            ->count();
        $active_customer != 0 ? $active_customer_percentage = round(($active_customer / $listed_customer) * 100) : $active_customer_percentage = 0;

        $data['listed_customer'] = $listed_customer;
        $data['active_customer'] = $active_customer;
        $data['new_customer'] = $new_customer;
        $data['listed_customer_percentage'] = $listed_customer_percentage;
        $data['active_customer_percentage'] = $active_customer_percentage;
        $data['new_customer_percentage'] = $new_customer_percentage;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-customer/list",
     *      operationId="listAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="Show list of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = Need Confirmation, 1 = Active, 9 = Permanent Deleted).
                    <br> - filter (1 = today, 2 = weekly, 3 = monthly, 4 = current year)
                    <br> - status (0 = Active, 1 = verified, 2 = suspended).
                    <br> - limit is for set limit retrive data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example=1),
     *              @OA\Property(property="status", type="int", example=null),
     *              @OA\Property(property="search", type="string", example="hello customer"),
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
    public function list(Request $request)
    {
        $requestData = $request->only([
            'filter',
            'status',
            'search',
            'show_per_page',
        ]);

        $filter = $requestData['filter'] ?? null;
        $status = $requestData['status'] ?? null;
        $search = $requestData['search'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = Customer::where(function ($q) use ($status) {
            $q->where('customer.soft_delete',0);
            $status && $q->where('customer.status', $status);
        })
            ->with(['CustomerPersonal'])
            ->rightJoin('customer_personal', 'customer.id_customer', '=','customer_personal.id_customer')
            ->select([
                'customer.id_customer',
                'customer.type_login',
                'customer.agency_name',
                'customer.status',
                'customer.soft_delete',
            ]);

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

        if($search){
            $data->where(function($query) use ($search){
                $query->where('customer.agency_name' , 'LIKE', "%$search%")
                ->orWhere('customer_personal.fullname','LIKE', "%$search%")
                ->orWhere('customer_personal.email','LIKE', "%$search%")
                ->orWhere('customer_personal.phone','LIKE', "%$search%")
                ->orWhere('customer_personal.country','LIKE', "%$search%")
                ->orWhere('customer_personal.address','LIKE', "%$search%");
            });
        }
        $data = $data->paginate($show_per_page);

        foreach ($data as $key => $value) {
            $last_active = AuthenticationToken::where('soft_delete', 0)
                ->where('user_auth', 'customer-' . $value->id_customer)
                ->orderBy('id_authentication_token', 'DESC')
                ->first();

            if (!$last_active) $value['last_active'] = Carbon::parse($value->updated_at)->diffForHumans();
            else $value['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-customer/details",
     *      operationId="detailsAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="Show details of customer",
     *      description="Returns details customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example=1),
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
    public function details(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        $customer = Customer::with(['CustomerPersonal'])
            ->select([
                'id_customer',
                'type_login',
                'agency_name',
                'status',
                'note',
                'soft_delete',
            ])
            ->find($id_customer);

        if (!$customer) return ResultHelpers::errors('Data customer not found.', 400, false);

        $last_active = AuthenticationToken::where('soft_delete', 0)
            ->where('user_auth', 'customer-' . $customer->customer)
            ->orderBy('id_authentication_token', 'DESC')
            ->first();

        if (!$last_active) $customer['last_active'] = Carbon::parse($customer->updated_at)->diffForHumans();
        else $customer['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();

        $now = Carbon::now();
        $first_month = $now->copy()->firstOfMonth();
        $end_month = $now->copy()->endOfMonth();

        $recent_booking = HotelBooking::where('id_customer', $customer->id_customer)
            ->where('soft_delete', 0)
            ->with(['Hotel', 'HotelLayout'])
            ->orderBy('id_hotel_booking', 'DESC')
            ->get();

        $data['customer'] = $customer;
        $data['recent_booking'] = $recent_booking;

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-customer/block",
     *      operationId="blockCustomerAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="Block of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example=1),
     *              @OA\Property(property="note", type="string", example="Block customer reason."),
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
    public function block(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'note',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $note = $requestData['note'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $data = Customer::find($id_customer);
        if (!$data) return ResultHelpers::errors('Data Customer not found.', 400, false);

        $data->soft_delete = 1;
        $note && $data->note = $note;
        $data->save();

        return ResultHelpers::success('Customer block successfully.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-customer/unblock",
     *      operationId="unblockCustomerAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="Unblock of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example=1),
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
    public function unblock(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $data = Customer::find($id_customer);
        if (!$data) return ResultHelpers::errors('Data Customer not found.', 400, false);

        $data->soft_delete = 0;
        $data->note = null;
        $data->save();

        return ResultHelpers::success('Customer unblock successfully.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-customer/suspend",
     *      operationId="suspendCustomerAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="suspend of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example=1),
     *              @OA\Property(property="note", type="string", example="suspend customer reason."),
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
    public function suspend(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'note',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $note = $requestData['note'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $data = Customer::find($id_customer);
        if (!$data) return ResultHelpers::errors('Data Customer not found.', 400, false);

        $data->status = 2;
        $note && $data->note = $note;
        $data->save();

        return ResultHelpers::success('Customer suspend successfully.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-customer/unsuspend",
     *      operationId="unsuspendCustomerAdminCustomer",
     *      tags={"Admin Customer"},
     *      summary="unsuspend of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example=1),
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
    public function unsuspend(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $data = Customer::find($id_customer);
        if (!$data) return ResultHelpers::errors('Data Customer not found.', 400, false);

        $data->status = 2;
        $data->note = null;
        $data->save();

        return ResultHelpers::success('Customer unsuspend successfully.', 200, true);
    }
}
