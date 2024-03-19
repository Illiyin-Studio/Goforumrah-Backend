<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\TourBooking;
use Illuminate\Http\Request;

class AdminTourPackageController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-tour-package/show-all",
     *      operationId="adminTourPackageShowAll",
     *      tags={"Admin Tour Package"},
     *      summary="Tour Package show all tour package booking with filter",
     *          description="<b>Note:</b><br>
                 - filter :  (1 = today, 2 = current week, 3 = current month, 4 = current year) <br>
                 - booking_status : (1 = on going, 2 = completed, 3 = canceled)",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="booking_status", type="int", example="1"),
     *              @OA\Property(property="search", type="string", example="Package"),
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

    public function showAll(Request $request)
    {

        $requestData = $request->only([
            'filter',
            'booking_status',
            'search',
            'show_per_page'
        ]);

        $filter = $requestData['filter'] ?? null;
        $booking_status = $requestData['booking_status'] ?? null;
        $search = $requestData['search'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $tourPackageBooking = TourBooking::where('tour_booking.soft_delete', 0)
            ->rightJoin('tour_package', 'tour_booking.id_tour_package', '=', 'tour_package.id_tour_package')
            ->rightJoin('tour_package_plan', 'tour_booking.id_tour_plan', '=', 'tour_package_plan.id_tour_plan');

        if ($filter) {
            if ($filter === 1) {
                $tourPackageBooking->whereDate('tour_booking.updated_at', now());
            } else if ($filter === 2) {
                $tourPackageBooking->whereBetween('tour_booking.updated_at', [now()->startOfWeek(), now()->endOfWeek()]);
            } else if ($filter === 3) {
                $tourPackageBooking->whereYear('tour_booking.updated_at', now()->year)
                    ->whereMonth('tour_booking.updated_at', now()->month);
            } else if ($filter === 4) {
                $tourPackageBooking->whereYear('tour_booking.updated_at', now()->year);
            }
        }

        if ($booking_status) {
            if ($booking_status === 1) {
                $tourPackageBooking->where('status', '<=', 2);
            } else if ($booking_status === 2) {
                $tourPackageBooking->where('tour_booking.status', 5);
            } else if ($booking_status === 3) {
                $tourPackageBooking->where('tour_booking.status', 4);
            }
        }

        if ($search) {
            $tourPackageBooking->where('tour_booking.fullname', 'LIKE', "%$search%")
                ->orwhere('tour_package.package_name', 'LIKE', "%$search%")
                ->orwhere('tour_package.address', 'LIKE', "%$search%")
                ->orwhere('tour_package_plan.type_plan', 'LIKE', "%$search%")
                ->orwhere('tour_package_plan.total_day', 'LIKE', "%$search%")
                ->orwhere('tour_booking.start_date', 'LIKE', "%$search%");
        }

        $tourPackageBooking = $tourPackageBooking->select([
            'tour_booking.id_tour_booking',
            'tour_booking.fullname',
            'tour_package.package_name',
            'tour_package.address',
            'tour_package_plan.type_plan',
            'tour_package_plan.total_day',
            'tour_booking.start_date',
            'tour_booking.status',
            'tour_booking.payment_intent',
            'tour_booking.created_at'
        ])->orderBy('tour_booking.id_tour_booking', 'desc')
            ->paginate($show_per_page);

        return ResultHelpers::success($tourPackageBooking, 200, true);
    }
}
