<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\Models\Hotel;
use App\Models\HotelBusiness;
use App\Models\AuthenticationToken;

class AdminHotelBusinessController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-hotel-business/hotel-partner",
     *      operationId="hotelPartnerAdminHotelBusiness",
     *      tags={"Admin Hotel Business"},
     *      summary="Show list of hotel partner",
     *      description="Returns hotel partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = Need review, 1 = Getting Access, 2 = Getting Online (Approved), 3 = Rejected).
                    <br> - limit is for set limit retrive data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="int", example=null),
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
    public function hotelPartner(Request $request)
    {
        $requestData = $request->only([
            'status',
            'show_per_page',
        ]);

        $status = $requestData['status'] ?? null;
        $show_per_page = $requestData['show_per_page'] ?? 10;

        $now = Carbon::now();
        $listed_partner = Hotel::where('soft_delete', 0)
            ->count();
        $listed_partner_before = Hotel::where('soft_delete', 0)
            ->whereDate('created_at', '<=', $now->copy()->subMonths(1)->format('Y-m-d'))
            ->count();
        $listed_partner_percentage = round(($listed_partner_before / $listed_partner) * 100);

        $new_partner = Hotel::where('soft_delete', 0)
            ->whereDate('created_at', '>=', $now->copy()->firstOfMonth()->format('Y-m-d'))
            ->count();
        $new_partner_percentage = round(($new_partner / $listed_partner) * 100);

        $active_partner = Hotel::where('soft_delete', 0)
            ->whereDate('status', 3)
            ->count();
        $active_partner_percentage = round(($active_partner / $listed_partner) * 100);

        $partner = Hotel::where(function($q) use($status){
                $status && $q->where('hotel.status', $status);
            })
            ->where('hotel.soft_delete', 0)
            ->rightJoin('hotel_layout', function($join) {
                $join->on('hotel_layout.id_hotel', '=', 'hotel.id_hotel')
                    ->orderBy('hotel_layout.price', 'ASC');
            })
            ->leftJoin('hotel_facilities', function($join) {
                $join->on('hotel_facilities.id_hotel', '=', 'hotel.id_hotel');
            })
            ->leftJoin('hotel_booking', function($join) {
                $join->on('hotel_booking.id_hotel', '=', 'hotel.id_hotel');
                $join->leftJoin('hotel_review', 'hotel_review.id_hotel_booking', '=', 'hotel_booking.id_hotel_booking');
            })
            ->with(['HotelPhoto'])
            ->where('hotel.soft_delete', 0)
            ->select([
                'hotel.id_hotel',
                'hotel.property_name',
                'hotel.star_rating',
                'hotel.street_address',
                'hotel.country',
                'hotel.city',
                'hotel.postcode',
                'hotel.viewed',
                'hotel_layout.room_type',
                'hotel_layout.price',
                'hotel_facilities.breakfast',
                'hotel_facilities.facilities',
                DB::raw('AVG(hotel_review.star) AS customer_rating')
            ])
            ->groupBy('hotel.id_hotel')
            ->paginate($show_per_page);

        $data['listed_partner'] = $listed_partner;
        $data['active_partner'] = $active_partner;
        $data['new_partner'] = $new_partner;
        $data['listed_partner_percentage'] = $listed_partner_percentage;
        $data['active_partner_percentage'] = $active_partner_percentage;
        $data['new_partner_percentage'] = $new_partner_percentage;
        $data['partner'] = $partner;

        return ResultHelpers::success($data, 200, true);
    }
}
