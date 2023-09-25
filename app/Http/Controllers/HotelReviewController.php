<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\Hotel;
use App\Models\HotelReview;

class HotelReviewController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-review/overall",
     *      operationId="overallHotelReview",
     *      tags={"Hotel Review"},
     *      summary="Store new or update hotel policies",
     *      description="Returns hotel policies data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.",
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
    public function overall(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;

        $hotel = Hotel::find($id_hotel);
        if (!$hotel) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $total_review = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->count();

        $average_star = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('star');

        $average_staff = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('staff');

        $average_facilities = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('facilities');

        $average_clean = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('clean');

        $average_comfortable = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('comfortable');

        $average_money = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('money');

        $average_location = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->avg('location');

        $total_5_star = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_review.star', 5)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->count();
        $total_4_star = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_review.star', 4)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->count();
        $total_3_star = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_review.star', 3)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->count();
        $total_2_star = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_review.star', 2)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->count();
        $total_1_star = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_review.star', 1)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->count();
        
        $percentage_5_star = round(($total_5_star / $total_review) * 100);
        $percentage_4_star = round(($total_4_star / $total_review) * 100);
        $percentage_3_star = round(($total_3_star / $total_review) * 100);
        $percentage_2_star = round(($total_2_star / $total_review) * 100);
        $percentage_1_star = round(($total_1_star / $total_review) * 100);

        $data['total_review'] = $total_review;
        $data['average_star'] = $average_star;
        $data['average_staff'] = $average_staff;
        $data['average_facilities'] = $average_facilities;
        $data['average_clean'] = $average_clean;
        $data['average_comfortable'] = $average_comfortable;
        $data['average_money'] = $average_money;
        $data['average_location'] = $average_location;
        $data['percentage_5_star'] = $percentage_5_star;
        $data['percentage_4_star'] = $percentage_4_star;
        $data['percentage_3_star'] = $percentage_3_star;
        $data['percentage_2_star'] = $percentage_2_star;
        $data['percentage_1_star'] = $percentage_1_star;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-review/show",
     *      operationId="showHotelReview",
     *      tags={"Hotel Review"},
     *      summary="Store new or update hotel policies",
     *      description="Returns hotel policies data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.
                    <br> - filter (1 = all review, 2 = with comment, 3 = no reply) default = 1.
                    <br> - sort (DESC = newest to oldest, ASC = oldest to newest) default = DESC.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="sort", type="string", example="DESC"),
     *              @OA\Property(
     *                  property="star",
     *                  type="array",
     *                  example={"4","5"},
     *                  @OA\Items(type="int"),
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'star',
            'filter',
            'sort',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $star = $requestData['star'] ?? null;
        $filter = $requestData['filter'] ?? 1;
        $sort = $requestData['sort'] ?? 'DESC';

        $hotel = Hotel::find($id_hotel);
        if (!$hotel) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $data = HotelReview::leftJoin('hotel_booking', 'hotel_booking.id_hotel_booking', '=', 'hotel_review.id_hotel_booking')
            ->leftJoin('customer_personal', 'customer_personal.id_customer', '=', 'hotel_booking.id_customer')
            ->where('hotel_review.soft_delete', 0)
            ->where('hotel_booking.id_hotel', $id_hotel)
            ->where(function($q) use ($star){
                $star && $q->whereIn('hotel_review.star', $star);
            })
            ->where(function($q) use ($filter){
                if($filter == 2) $q->where('hotel_review.description', '!=', null);
                else if ($filter == 3) $q->where('hotel_review.description', null);
            })
            ->select([
                'hotel_review.id_hotel_review',
                'hotel_review.id_hotel_booking',
                'hotel_review.star',
                'hotel_review.staff',
                'hotel_review.facilities',
                'hotel_review.clean',
                'hotel_review.comfortable',
                'hotel_review.money',
                'hotel_review.location',
                'hotel_review.description',
                'hotel_review.created_at',
                'customer_personal.fullname',
            ])
            ->orderBy('hotel_review.id_hotel_review', $sort)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
