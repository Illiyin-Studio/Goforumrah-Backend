<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use App\Imports\CarsImport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

use App\Models\CarBusiness;
use App\Models\CarBooking;
use App\Models\CarReview;
use App\Models\CarBusinessFleet;
use App\Models\CarBusinessFleetFacilities;
use App\Models\CarBusinessFleetPhoto;
use App\Models\AuthenticationToken;
use App\Models\CarFacilities;

class AdminCarBusinessController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-car-business/car-partner-statistic",
     *      operationId="carPartnerStatisticAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show list of car partner statistic",
     *      description="Returns car partner statistic data",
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
    public function carPartnerStatistic()
    {
        $now = Carbon::now();
        $listed_partner = CarBusiness::where('soft_delete', 0)
            ->count();
        $listed_partner_before = CarBusiness::where('soft_delete', 0)
            ->whereDate('created_at', '<=', $now->copy()->subMonths(1)->format('Y-m-d'))
            ->count();
        $listed_partner_before != 0 ? $listed_partner_percentage = round(($listed_partner_before / $listed_partner) * 100) : $listed_partner_percentage = 0;

        $new_partner = CarBusiness::where('soft_delete', 0)
            ->whereDate('created_at', '>=', $now->copy()->firstOfMonth()->format('Y-m-d'))
            ->count();
        $new_partner != 0 ? $new_partner_percentage = round(($new_partner / $listed_partner) * 100) : $new_partner_percentage = 0;

        $active_partner = CarBusiness::where('soft_delete', 0)
            ->whereDate('status', 1)
            ->count();
        $active_partner != 0 ? $active_partner_percentage = round(($active_partner / $listed_partner) * 100) : $active_partner_percentage = 0;

        $data['listed_partner'] = $listed_partner;
        $data['active_partner'] = $active_partner;
        $data['new_partner'] = $new_partner;
        $data['listed_partner_percentage'] = $listed_partner_percentage;
        $data['active_partner_percentage'] = $active_partner_percentage;
        $data['new_partner_percentage'] = $new_partner_percentage;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/car-partner",
     *      operationId="carPartnerAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show list of car partner",
     *      description="Returns car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - filter (1 = today, 2 = weekly, 3 = monthly, 4 = current year ) <br>
                 - status (0 = need verification, 1 = verified ) <br>
                 - soft_delete (0 = active, 1 = not active/deleted ) <br>
                 - limit is for set limit retrive data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="string", example="hello"),
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example=null),
     *              @OA\Property(property="soft_delete", type="int", example=0),
     *              @OA\Property(property="sort", type="string", example="desc"),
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
    public function carPartner(Request $request)
    {
        $requestData = $request->only([
            'filter',
            'status',
            'soft_delete',
            'show_per_page',
            'sort',
            'search'
        ]);

        $search = $requestData['search'] ?? null;
        $filter = $requestData['filter'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $data = CarBusiness::where(function ($q) use ($status, $soft_delete) {
            $status && $q->where('car_business.status', $status);
            if ($soft_delete !== null) {
                $q->where('car_business.soft_delete', $soft_delete);
            }
        })
            ->where('car_business.soft_delete', 0)
            ->with(['CompanyDetail', 'CarFleet', 'CarLocation'])
            ->select([
                'car_business.id_car_business',
                'car_business.firstname',
                'car_business.lastname',
                'car_business.email',
                'car_business.phone',
                'car_business.status',
                'car_business.soft_delete',
            ]);

        if ($filter) {
            if ($filter === 1) {
                $data->whereDate('car_business.updated_at', now());
            } else if ($filter === 2) {
                $data->whereBetween('car_business.updated_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $data->whereYear('car_business.updated_at', now()->year)
                    ->whereMonth('car_business.updated_at', now()->month);
            }
        }

        if ($search) {
            $data->where(function ($query) use ($search) {
                $query->where('car_business.firstname', 'like', "%$search%")
                    ->orWhere('car_business.lastname', 'like', "%$search%")
                    ->orWhereHas('CompanyDetail', function ($query) use ($search) {
                        $query->where('car_business_company_details.company_name', 'like', "%$search%")
                            ->orWhere('car_business_company_details.country', 'like', "%$search%")
                            ->orWhere('car_business_company_details.currency', 'like', "%$search%");
                    });
            });
        }

        $data = $data
            ->orderBy('car_business.id_car_business', $sort)
            ->paginate($show_per_page);

        foreach ($data as $key => $value) {
            $last_active = AuthenticationToken::where('soft_delete', 0)
                ->where('user_auth', 'carbusiness-' . $value->id_car_business)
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
     *      path="/admin-car-business/car-details",
     *      operationId="carDetailsAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show details of car partner",
     *      description="Returns details car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example=1),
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
    public function carDetails(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car = CarBusiness::where('car_business.soft_delete', 0)
            ->with(['CompanyDetail', 'CarFleet', 'CarLocation'])
            ->where('car_business.soft_delete', 0)
            ->select([
                'car_business.id_car_business',
                'car_business.firstname',
                'car_business.lastname',
                'car_business.email',
                'car_business.phone',
                'car_business.status',
                'car_business.created_at',
                'car_business.updated_at',
            ])
            ->find($id_car_business);

        if (!$car) return ResultHelpers::errors('Data car not found.', 400, false);

        $last_active = AuthenticationToken::where('soft_delete', 0)
            ->where('user_auth', 'carbusiness-' . $car->id_car_business)
            ->orderBy('id_authentication_token', 'DESC')
            ->first();

        if (!$last_active) $car['last_active'] = Carbon::parse($car->updated_at)->diffForHumans();
        else $car['last_active'] = Carbon::parse($last_active->updated_at)->diffForHumans();

        $car_review_star_average = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.star');
        $car_review_staff = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.staff');
        $car_review_facilities = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.facilities');
        $car_review_clean = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.clean');
        $car_review_comfortable = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.comfortable');
        $car_review_money = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.money');
        $car_review_condition = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $id_car_business)
            ->orderBy('car_review.created_at', 'DESC')
            ->avg('car_review.condition');
        $car['car_review_star_average'] = $car_review_star_average;
        $car['car_review_staff'] = $car_review_staff;
        $car['car_review_facilities'] = $car_review_facilities;
        $car['car_review_clean'] = $car_review_clean;
        $car['car_review_comfortable'] = $car_review_comfortable;
        $car['car_review_money'] = $car_review_money;
        $car['car_review_condition'] = $car_review_condition;

        $car_review = CarReview::where('car_review.soft_delete', 0)
            ->rightJoin('car_booking', 'car_booking.id_car_booking', '=', 'car_review.id_car_booking')
            ->rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->rightJoin('customer', 'customer.id_customer', '=', 'car_review.id_customer')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->orderBy('id_car_review', 'DESC')
            ->select([
                'car_review.id_car_review',
                'car_review.id_customer',
                'car_review.star',
                'car_review.staff',
                'car_review.facilities',
                'car_review.clean',
                'car_review.comfortable',
                'car_review.money',
                'car_review.condition',
                'car_review.description',
                'customer.email',
                'customer.phone',
            ])
            ->get();
        $car['car_review'] = $car_review;

        $now = Carbon::now();
        $first_month = $now->copy()->firstOfMonth();
        $end_month = $now->copy()->endOfMonth();

        $transaction = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', 2)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->sum('car_booking.total_price');

        $new_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $completed_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', 2)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $cancelled_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->where('car_booking.status', '>=', 3)
            ->whereDate('car_booking.created_at', '>=', $first_month->copy()->format('Y-m-d'))
            ->whereDate('car_booking.created_at', '<=', $end_month->copy()->format('Y-m-d'))
            ->count();

        $monthly_overview['transaction'] = $transaction;
        $monthly_overview['new_booking'] = $new_booking;
        $monthly_overview['completed_booking'] = $completed_booking;
        $monthly_overview['cancelled_booking'] = $cancelled_booking;

        $data['car'] = $car;
        $data['monthly_overview'] = $monthly_overview;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/overview-revenue",
     *      operationId="overviewRevenueAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show overview revenue of car partner",
     *      description="Returns overview revenue car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business & filter is required.
                    <br> - filter (1 = this week, 2 = this month, 3 = this year) default = 2.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example=1),
     *              @OA\Property(property="filter", type="int", example=2),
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
    public function overviewRevenue(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'filter',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $filter = $requestData['filter'] ?? 2;

        $car = CarBusiness::find($id_car_business);
        if (!$car) return ResultHelpers::errors('Data car not found.', 400, false);

        $now = Carbon::now();
        if ($filter == 1) {
            $day_now = $now->copy()->startOfWeek();
            $data = [];

            for ($i = 0; $i < 7; $i++) {
                $total_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', $day_now)
                    ->count();

                $revenue = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', $day_now)
                    ->sum('car_booking.total_price');

                $data_month['total_booking'] = $total_booking;
                $data_month['revenue'] = $revenue;
                $data_month['label'] = $day_now->copy()->format('D');
                $data_month['label_number'] = ($i + 1);
                $data_month['date'] = $day_now->copy()->format('Y-m-d');

                array_push($data, $data_month);
                $day_now = $day_now->addDays(1);
            }
        } else if ($filter == 2) {
            $total_header = $now->copy()->endOfMonth()->weekOfMonth;
            $start_week = $now->copy()->firstOfMonth()->startOfWeek();
            $end_week = $now->copy()->firstOfMonth()->endOfWeek();
            $data = [];

            for ($i = 1; $i <= $total_header; $i++) {
                if ($i == 1) $start_week = $now->copy()->firstOfMonth();
                if ($i == $total_header) $end_week = $now->copy()->endOfMonth();

                $total_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', '>=', $start_week)
                    ->whereDate('car_booking.created_at', '<=', $end_week)
                    ->count();

                $revenue = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', '>=', $start_week)
                    ->whereDate('car_booking.created_at', '<=', $end_week)
                    ->sum('car_booking.total_price');

                $data_month['total_booking'] = $total_booking;
                $data_month['revenue'] = $revenue;
                $data_month['label'] = 'Week-' . ($i);
                $data_month['label_number'] = ($i);

                array_push($data, $data_month);
                $start_week = $start_week->addWeeks(1)->startOfWeek();
                $end_week = $end_week->addWeeks(1)->endOfWeek();
            }
        } else {
            $month_name = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $month_now = $now->copy()->firstOfYear();
            $data = [];

            for ($i = 0; $i < 12; $i++) {
                $first_month = $month_now->copy()->firstOfMonth();
                $end_month = $month_now->copy()->endOfMonth();

                $total_booking = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', '>=', $first_month)
                    ->whereDate('car_booking.created_at', '<=', $end_month)
                    ->count();

                $revenue = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
                    ->where('car_business_fleet.id_car_business', $car->id_car_business)
                    ->where('car_booking.soft_delete', 0)
                    ->where('car_booking.status', 2)
                    ->whereDate('car_booking.created_at', '>=', $first_month)
                    ->whereDate('car_booking.created_at', '<=', $end_month)
                    ->sum('car_booking.total_price');

                $data_month['total_booking'] = $total_booking;
                $data_month['revenue'] = $revenue;
                $data_month['label'] = $month_name[$i];
                $data_month['label_number'] = ($i + 1);

                array_push($data, $data_month);
                $month_now = $month_now->addMonths(1);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/overview-booking",
     *      operationId="overviewBookingAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show overview booking of car partner",
     *      description="Returns overview booking car partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business & filter is required.
                    <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                    <br> - status completed = status = 2 and dropoff_date_time greater than current date
                    <br> - filter (1 = this week, 2 = this month, 3 = this year) default = 2.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example=1),
     *              @OA\Property(property="filter", type="int", example=2),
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
    public function overviewBooking(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'filter',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $filter = $requestData['filter'] ?? 2;

        $car = CarBusiness::find($id_car_business);
        if (!$car) return ResultHelpers::errors('Data car not found.', 400, false);

        $now = Carbon::now();
        if ($filter == 1) {
            $start_date = $now->copy()->startOfWeek()->toDateString();
            $end_date = $now->copy()->endOfWeek()->toDateString();
        } else if ($filter == 2) {
            $start_date = $now->copy()->firstOfMonth()->toDateString();
            $end_date = $now->copy()->endOfMonth()->toDateString();
        } else {
            $start_date = $now->copy()->firstOfYear()->toDateString();
            $end_date = $now->copy()->endOfYear()->toDateString();
        }

        $data = CarBooking::rightJoin('car_business_fleet', 'car_business_fleet.id_car_business_fleet', '=', 'car_booking.id_car_business_fleet')
            ->where('car_business_fleet.id_car_business', $car->id_car_business)
            ->where('car_booking.soft_delete', 0)
            ->whereDate('car_booking.created_at', '>=', $start_date)
            ->whereDate('car_booking.created_at', '<=', $end_date)
            ->limit(10)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/fleet-facilities/show",
     *      operationId="showFleetFacilitiesAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show fleet facilities of car",
     *      description="Returns fleet facilities car data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required.
                    <br> - <b>status</b> is for checklist (0: unchecked/X, 1: checked/V).",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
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
    public function showFleetFacilities(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        $data = CarBusinessFleet::where('id_car_business', $id_car_business)
            ->where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            $car_fleet_facilities = CarBusinessFleetFacilities::where('car_business_fleet_facilities.id_car_business_fleet', $value->id_car_business_fleet)
                ->leftJoin('car_facilities', 'car_business_fleet_facilities.id_car_facilities', '=', 'car_facilities.id_car_facilities')
                ->where('car_business_fleet_facilities.soft_delete', 0)
                ->orderBy('car_business_fleet_facilities.id_fleet_facilities', 'ASC')
                ->select([
                    'car_business_fleet_facilities.status',
                    'car_business_fleet_facilities.amount',
                    'car_facilities.name_facility',
                ])
                ->get();

            $value['car_fleet_facilities'] = $car_fleet_facilities;
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/fleet-facilities/store",
     *      operationId="storeFleetFacilitiesAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Store fleet facilities of car",
     *      description="Returns fleet facilities car data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is required.
                    <br> - for <b>checklist input</b> (0: unchecked, 1: checked).",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
     *              @OA\Property(property="seat", type="string", example="4"),
     *              @OA\Property(property="doors", type="string", example="4"),
     *              @OA\Property(property="transmission", type="string", example="Manual"),
     *              @OA\Property(property="air_condition", type="string", example="1"),
     *              @OA\Property(property="baggage", type="string", example="1"),
     *              @OA\Property(property="baby_seat", type="string", example="1"),
     *              @OA\Property(property="wifi", type="string", example="1"),
     *              @OA\Property(property="child_seat", type="string", example=0),
     *              @OA\Property(property="gps", type="string", example="1"),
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
    public function storeFleetFacilities(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'seat',
            'doors',
            'transmission',
            'air_condition',
            'baggage',
            'baby_seat',
            'wifi',
            'child_seat',
            'gps',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $seat = $requestData['seat'] ?? null;
        $doors = $requestData['doors'] ?? null;
        $transmission = $requestData['transmission'] ?? null;
        $air_condition = $requestData['air_condition'] ?? null;
        $baggage = $requestData['baggage'] ?? null;
        $baby_seat = $requestData['baby_seat'] ?? null;
        $wifi = $requestData['wifi'] ?? null;
        $child_seat = $requestData['child_seat'] ?? null;
        $gps = $requestData['gps'] ?? null;

        $car_fleet = CarBusinessFleet::find($id_car_business_fleet);
        if (!$car_fleet) return ResultHelpers::errors('Data car fleet not found.', 400, false);

        // Seat
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 1)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 1;
        $data->status = 1;
        $seat && $data->amount = $seat;
        $data->soft_delete = 0;
        $data->save();

        // Doors
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 2)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 2;
        $data->status = 1;
        $doors && $data->amount = $doors;
        $data->soft_delete = 0;
        $data->save();

        // Transmission
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 3)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 3;
        $data->status = 1;
        $transmission && $data->amount = $transmission;
        $data->soft_delete = 0;
        $data->save();

        // Air Condition
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 4)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 4;
        $air_condition !== null &&  $data->status = $air_condition;
        $data->soft_delete = 0;
        $data->save();

        // Baggae
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 5)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 5;
        $baggage !== null  && $data->status = $baggage;
        $data->soft_delete = 0;
        $data->save();

        // Baby Seat
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 6)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 6;
        $baby_seat !== null  && $data->status = $baby_seat;
        $data->soft_delete = 0;
        $data->save();

        // Wifi
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 7)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 7;
        $wifi !== null  && $data->status = $wifi;
        $data->soft_delete = 0;
        $data->save();

        // Child Seat
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 8)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 8;
        $child_seat !== null && $data->status = $child_seat;
        $data->soft_delete = 0;
        $data->save();

        // GPS
        $data = CarBusinessFleetFacilities::where('id_car_business_fleet', $id_car_business_fleet)
            ->where('id_car_facilities', 9)
            ->first();
        if (!$data) $data = new CarBusinessFleetFacilities();
        $data->id_car_business_fleet = $id_car_business_fleet;
        $data->id_car_facilities = 9;
        $gps !== null  && $data->status = $gps;
        $data->soft_delete = 0;
        $data->save();

        return ResultHelpers::success('Car fleet facilities saved.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/fleet-photo/show",
     *      operationId="showFleetPhotoAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Show fleet photo of car",
     *      description="Returns fleet photo car data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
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
    public function showFleetPhoto(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        $data = CarBusinessFleet::where('id_car_business', $id_car_business)
            ->where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            $car_photo = CarBusinessFleetPhoto::where('id_car_business_fleet', $value->id_car_business_fleet)
                ->where('soft_delete', 0)
                ->select([
                    'id_fleet_photo',
                    'photo',
                ])
                ->orderBy('id_fleet_photo', 'DESC')
                ->get();

            $value['car_fleet_photo'] = $car_photo;
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/fleet-photo/store",
     *      operationId="storeFleetPhotoAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Store fleet photo of car",
     *      description="Returns fleet photo car data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business_fleet is required.
                    <br> - photos is <b>array of base64 string datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business_fleet", type="int", example="1"),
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
    public function storeFleetPhoto(Request $request)
    {
        $requestData = $request->only([
            'id_car_business_fleet',
            'photos',
        ]);

        $id_car_business_fleet = $requestData['id_car_business_fleet'] ?? null;
        $photos = $requestData['photos'] ?? null;

        $car_fleet = CarBusinessFleet::find($id_car_business_fleet);
        if (!$car_fleet) return ResultHelpers::errors('Data car fleet not found.', 400, false);

        if ($photos) {
            foreach ($photos as $key => $value) {
                try {
                    $data = new CarBusinessFleetPhoto();
                    $data->id_car_business_fleet = $id_car_business_fleet;

                    $image_64 = $value; //your base64 encoded data

                    $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                    $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                    // find substring fro replace here eg: data:image/png;base64,

                    $image = str_replace($replace, '', $image_64);

                    $image = str_replace(' ', '+', $image);

                    $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                    $image_path = 'car_fleet_photos/' . $image_name;

                    Storage::disk('public')->put($image_path, base64_decode($image));
                    $data->photo = $image_path;
                    $data->save();
                } catch (\Throwable $th) {
                    // throw $th;
                }
            }
        }

        return ResultHelpers::success('Success save photos', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/fleet-photo/delete",
     *      operationId="deleteFleetPhotoAdminCarBusiness",
     *      tags={"Admin Car Business"},
     *      summary="Delete fleet photo of car",
     *      description="Returns fleet photo car data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_fleet_photo is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_fleet_photo", type="int", example="1"),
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
    public function deleteFleetPhoto(Request $request)
    {
        $requestData = $request->only([
            'id_fleet_photo',
        ]);

        $id_fleet_photo = $requestData['id_fleet_photo'] ?? null;

        $data = CarBusinessFleetPhoto::find($id_fleet_photo);
        if (!$data) return ResultHelpers::errors('Data car fleet photo not found.', 400, false);

        try {
            if ($data->photo) {
                $storage_photo = explode('storage/', $data->photo);
                $storage_photo = $storage_photo[count($storage_photo) - 1];
                Storage::disk('public')->delete($storage_photo);

                $data->soft_delete = 1;
                $data->save();
            }
        } catch (\Throwable $th) {
            // throw $th;
        }

        return ResultHelpers::success('Car fleet photo deleted.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-car-business/import",
     *      operationId="adminCarBusinessImport",
     *      tags={"Admin Car Business"},
     *      summary="Import data car businesss",
     *      description="Returns car imported data",
     *      @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 allOf={
     *                     @OA\Schema(
     *                         @OA\Property(
     *                             description="File car Import (.xlsx / .csv)",
     *                             property="file",
     *                             type="string", format="binary"
     *                         )
     *                     )
     *                 }
     *             )
     *         )
     *     ),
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

    public function import(Request $request)
    {
        $requestData = $request->only([
            'file',
        ]);

        $file = $requestData['file'] ?? null;

        try {
            $data = Excel::import(new CarsImport, $file);
            return ResultHelpers::success('Success import car business data.', 200, true);
        } catch (\Throwable $th) {
            throw $th;
            return ResultHelpers::errors('File is not valid.', 400, false);
        }
    }
}
