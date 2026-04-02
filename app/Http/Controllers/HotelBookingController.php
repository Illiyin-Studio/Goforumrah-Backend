<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

use App\Models\Customer;
use App\Models\Hotel;
use App\Models\HotelAvailability;
use App\Models\HotelLayout;
use App\Models\HotelBooking;
use App\Models\HotelFacilities;
use App\Models\HotelAmenities;
use App\Models\HotelBookingPayment;
use App\Models\HotelBookingSpecialRequest;
use App\Models\HotelTermsPayment;
use App\Models\PriceCalculation;
use Illuminate\Support\Facades\Log;

class HotelBookingController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/store",
     *      operationId="storeHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Store or update hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel object for create new data Hotel <b>or</b>
                    <br> - id_customer is get from Customer Account <b>(required for new data)</b>
                    <br> - id_hotel is get from Hotel <b>(required for new data)</b>
                    <br> - id_hotel_layout is get from Hotel Layout <b>(required for new data)</b>
                    <br> - special_request is <b>array datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_layout", type="int", example="1"),
     *              @OA\Property(property="checkin", type="string", example="2023-11-01 20:09:53"),
     *              @OA\Property(property="checkout", type="string", example="2023-11-03 20:09:53"),
     *              @OA\Property(property="title", type="string", example="Solikin Title"),
     *              @OA\Property(property="fullname", type="string", example="Solikin Al Nasr"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="phone", type="string", example="+123456789"),
     *              @OA\Property(property="email", type="string", example="solikin@mail.co"),
     *              @OA\Property(property="guest_title", type="string", example="Solikin Title"),
     *              @OA\Property(property="guest_fullname", type="string", example="Solikin Al Nasr"),
     *              @OA\Property(property="adult_count", type="int", example="2"),
     *              @OA\Property(property="children_count", type="int", example="1"),
     *              @OA\Property(property="special_request", type="object",
     *                  type="array", example={"Non-Smoking","'I'd like a large bed","I'd like a room on high floor"},
     *                  @OA\Items(
     *                      @OA\Property(type="string"),
     *                  ),
     *              ),
     *              @OA\Property(property="note", type="string", example="This for note field."),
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
            'id_hotel_booking',
            'id_customer',
            'id_hotel',
            'id_hotel_layout',
            'checkin',
            'checkout',
            'title',
            'fullname',
            'country',
            'phone',
            'email',
            'guest_title',
            'guest_fullname',
            'adult_count',
            'children_count',
            'special_request',
            'note',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_layout = $requestData['id_hotel_layout'] ?? null;
        $checkin = $requestData['checkin'] ?? null;
        $checkout = $requestData['checkout'] ?? null;
        $title = $requestData['title'] ?? null;
        $fullname = $requestData['fullname'] ?? null;
        $country = $requestData['country'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $email = $requestData['email'] ?? null;
        $guest_title = $requestData['guest_title'] ?? null;
        $guest_fullname = $requestData['guest_fullname'] ?? null;
        $adult_count = $requestData['adult_count'] ?? null;
        $children_count = $requestData['children_count'] ?? null;
        $special_request = $requestData['special_request'] ?? null;
        $note = $requestData['note'] ?? null;

        // Validate checkin & checkout — reject if contains 'undefined' or invalid date format
        if ($checkin && (str_contains($checkin, 'undefined') || !strtotime($checkin))) {
            return ResultHelpers::errors(
                'checkin date is invalid. Received: "' . $checkin . '". Expected format: "YYYY-MM-DD" or "YYYY-MM-DD HH:MM:SS". Please ensure the time value is not undefined before sending.',
                400,
                false
            );
        }

        if ($checkout && (str_contains($checkout, 'undefined') || !strtotime($checkout))) {
            return ResultHelpers::errors(
                'checkout date is invalid. Received: "' . $checkout . '". Expected format: "YYYY-MM-DD" or "YYYY-MM-DD HH:MM:SS". Please ensure the time value is not undefined before sending.',
                400,
                false
            );
        }

        if ($id_hotel_booking != null) {
            $data = HotelBooking::find($id_hotel_booking);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
            $new_booking = false;
        } else {
            $data = new HotelBooking();
            if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
            if (!$id_hotel) return ResultHelpers::errors('ID Hotel is required.', 400, false);
            if (!$id_hotel_layout) return ResultHelpers::errors('ID Hotel Layout is required.', 400, false);
            if (!$checkin) return ResultHelpers::errors('Checkin is required.', 400, false);
            if (!$checkout) return ResultHelpers::errors('Checkout is required.', 400, false);
            $new_booking = true;
        }

        $hotel = Hotel::find($id_hotel);
        $hotel_layout = HotelLayout::find($id_hotel_layout);

        if (!$hotel) return ResultHelpers::errors('Hotel not found.', 400, false);
        if (!$hotel_layout) return ResultHelpers::errors('Hotel Layout not found.', 400, false);

        $booked_room = HotelBooking::where('id_hotel', $id_hotel)
            ->where('id_hotel_layout', $id_hotel_layout)
            ->whereDate('checkin', '<=', $checkin)
            ->whereDate('checkout', '>=', $checkin)
            ->where('soft_delete', 0)
            ->where('status', '<=', 2)
            ->count();

        $available_room = (int)$hotel_layout->number_of_room - (int)$booked_room;
        if ($available_room < 1) return ResultHelpers::errors('Hotel Layout not available because it has been fully booked.', 400, false);

        $id_customer && $data->id_customer = $id_customer;
        $id_hotel && $data->id_hotel = $id_hotel;
        $id_hotel_layout && $data->id_hotel_layout = $id_hotel_layout;
        $checkin && $data->checkin = $checkin;
        $checkout && $data->checkout = $checkout;
        $title && $data->title = $title;
        $fullname && $data->fullname = $fullname;
        $country && $data->country = $country;
        $phone && $data->phone = $phone;
        $email && $data->email = $email;
        $guest_title && $data->guest_title = $guest_title;
        $adult_count && $data->adult_count = $adult_count;
        $children_count && $data->children_count = $children_count;
        $guest_fullname && $data->guest_fullname = $guest_fullname;
        $note && $data->note = $note;

        if ($checkin && $checkout) {
            $checkin_date = Carbon::parse($checkin)->startOfDay();
            $checkout_date = Carbon::parse($checkout)->startOfDay();
            $booking_days = $checkout_date->diffInDays($checkin_date);

            $booked_room_count = HotelBooking::whereDate('checkout', $checkin_date->format('Y-m-d'))
                ->where('id_hotel_layout', $hotel_layout->id_hotel_layout)
                ->where('status', '<=', 2)
                ->where('soft_delete', 0)
                ->count();

            if ($hotel_layout->number_of_room <= $booked_room_count && $new_booking) {
                return ResultHelpers::errors('This hotel layout was not available on that day', 400, false);
            }

            $wholesaleCost = $hotel_layout->price;
            $bookingComPrice = null;

            $priceCalculation = PriceCalculation::where('soft_delete', 0)->first();

            if ($hotel->hotel_id_bdc) {
                try {
                    $response = Http::withHeaders([
                        'X-RapidAPI-Host' => env('RAPID_API_HOST'),
                        'X-RapidAPI-Key' => env('RAPID_API_KEY'),
                    ])->get('https://booking-com.p.rapidapi.com/v1/hotels/room-list?units=imperial&adults_number_by_rooms=' . $adult_count . '&currency=USD&checkin_date=' . $checkin_date->copy()->toDateString() . '&hotel_id=' . $hotel->hotel_id_bdc . '&locale=en-gb&checkout_date=' . $checkout_date->copy()->toDateString());

                    $result = json_decode($response->getBody());

                    if (isset($result[0]->block) && count($result[0]->block)) {
                        foreach ($result[0]->block as $key_bdc => $value_bdc) {
                            if ($value_bdc->name_without_policy == $hotel_layout->room_type && $value_bdc->price_breakdown->all_inclusive_price > 0) {
                                $bookingComPrice = round($value_bdc->price_breakdown->all_inclusive_price, 2);
                                break;
                            }
                        }
                    }
                } catch (\Throwable $th) {
                    Log::warning('Booking.com API call failed for hotel booking', [
                        'hotel_id' => $hotel->id_hotel,
                        'hotel_id_bdc' => $hotel->hotel_id_bdc,
                        'error' => $th->getMessage()
                    ]);
                }
            }

            $commissionRate = $priceCalculation->commission_rate ?? 15;
            $processingFeeRate = $priceCalculation->processing_fee_rate ?? 2.5;
            $salesAndMarketingCostRate = $priceCalculation->sales_marketing_cost_rate ?? 15;
            $profitMarginRate = $priceCalculation->profit_margin_rate ?? 40;
            $sellingRateDiscount = $priceCalculation->selling_rate_discount ?? 30;

            $commission = $wholesaleCost * ($commissionRate / 100);
            $processingFees = $wholesaleCost * ($processingFeeRate / 100);
            $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
            $profitMargin = $wholesaleCost * ($profitMarginRate / 100);

            $finalPricePerDay = 0;
            if ($bookingComPrice && $bookingComPrice > 0) {
                $otaSellingPrice = $bookingComPrice - ($sellingRateDiscount / 100 * $bookingComPrice);
                $finalPricePerDay = $otaSellingPrice;
            } else {
                $finalPricePerDay = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;
            }

            if ($finalPricePerDay <= 0) {
                $finalPricePerDay = $wholesaleCost * 1.5;
            }

            $hotel_price = $booking_days * round($finalPricePerDay, 2);

            if ($hotel_price <= 0) {
                $data = [
                    'hotel_id' => $hotel->id_hotel,
                    'hotel_layout_id' => $hotel_layout->id_hotel_layout,
                    'booking_days' => $booking_days,
                    'wholesale_cost' => $wholesaleCost,
                    'booking_com_price' => $bookingComPrice,
                    'final_price_per_day' => $finalPricePerDay,
                    'calculated_price' => $hotel_price
                ];
                return ResultHelpers::errors($data, 400, false);
            }

            $data->price_amount = $hotel_price;
            $data->save();

            $carbon_start = Carbon::parse($checkin);
            $carbon_end = Carbon::parse($checkout);
            $diff_date = $carbon_start->diff($carbon_end)->days;
            $date_now = $carbon_start->copy();
            if ($diff_date == 0) $diff_date = 1;
            for ($i = 0; $i < $diff_date; $i++) {
                $hotel_availability = HotelAvailability::where('id_hotel_layout', $id_hotel_layout)
                    ->whereDate('date', $date_now->copy()->toDateString())
                    ->first();

                if ($hotel_availability == null) {
                    $hotel_availability = new HotelAvailability();
                    $hotel_availability->status_available = 1;
                }
                $hotel_availability->id_hotel_layout = $id_hotel_layout;
                $hotel_availability->total_room = $hotel_layout->number_of_room;

                $booked_room = HotelBooking::where('id_hotel', $hotel_layout->id_hotel)
                    ->where('id_hotel_layout', $id_hotel_layout)
                    ->whereDate('checkin', '<=', $date_now->copy()->toDateString())
                    ->whereDate('checkout', '>=', $date_now->copy()->toDateString())
                    ->where('soft_delete', 0)
                    ->where('status', '<=', 2)
                    ->count();

                $hotel_availability->booked = $booked_room;
                $hotel_availability->price = $hotel_layout->price;

                $hotel_availability->date = $date_now->copy()->toDateString();
                $hotel_availability->save();
                $date_now->addDays(1);
            }
        }

        if ($special_request) {
            HotelBookingSpecialRequest::where('id_hotel_booking', $data->id_hotel_booking)
                ->forceDelete();

            foreach ($special_request as $key => $value) {
                $data_special_request = new HotelBookingSpecialRequest();
                $data_special_request->id_hotel_booking = $data->id_hotel_booking;
                $data_special_request->name = $value;
                $data_special_request->save();
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/payment",
     *      operationId="paymentHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Add payment hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - expired_date (e.g: 10/25) format MM/YY",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="card_name", type="string", example="Solikin"),
     *              @OA\Property(property="card_number", type="string", example="8823994311925543"),
     *              @OA\Property(property="card_type", type="string", example="Visa"),
     *              @OA\Property(property="expired_date", type="string", example="10/25"),
     *              @OA\Property(property="cvv", type="string", example="122"),
     *              @OA\Property(property="payment_intent", type="string", example="1"),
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

    public function payment(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'card_name',
            'card_number',
            'card_type',
            'expired_date',
            'cvv',
            'payment_intent'
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $card_name = $requestData['card_name'] ?? null;
        $card_number = $requestData['card_number'] ?? null;
        $card_type = $requestData['card_type'] ?? null;
        $expired_date = $requestData['expired_date'] ?? null;
        $cvv = $requestData['cvv'] ?? null;
        $payment_intent = $requestData['payment_intent'] ?? null;

        if ($id_hotel_booking != null) {
            $hotel_booking = HotelBooking::find($id_hotel_booking);
            if (!$hotel_booking) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            return ResultHelpers::errors('ID Hotel Booking is required.', 400, false);
        }

        $data = HotelBookingPayment::where('id_hotel_booking', $id_hotel_booking)
            ->first();

        if (!$data) $data = new HotelBookingPayment();

        $id_hotel_booking && $data->id_hotel_booking = $id_hotel_booking;
        $card_name && $data->card_name = $card_name;
        $card_number && $data->card_number = $card_number;
        $card_type && $data->card_type = $card_type;
        $expired_date && $data->expired_date = $expired_date;
        $cvv && $data->cvv = $cvv;
        $data->save();

        if ($hotel_booking) {
            $hotel_booking->payment_intent = $payment_intent;

            if ($hotel_booking->status < 1) {
                $hotel_booking->status = 1;
            }

            $hotel_booking->save();
        }
        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/show",
     *      operationId="showHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Show hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Fill id_customer to retrieve based on id_customer
                <br> - Remove id_customer to retrieve all booking hotels
                <br> - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)
                <br> - Sort (1 = Newest, 2 = Oldest) default: 1
                <br> - reservation_status (0 = Need confirmation, 1 = Checked In, 2 = Checked Out, 3 = Rejected)
                <br> - checkout ( 1 = already checkout ) or deleted if not needed",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="sort", type="int", example="1"),
     *              @OA\Property(property="checkout", type="int", example="1"),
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
            'id_customer',
            'sort',
            'checkout'
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $checkout = $requestData['checkout'] ?? null;
        $sort = $requestData['sort'] ?? 1;
        $sort == 1 ? $sort = "DESC" : $sort = "ASC";

        if ($id_customer) {
            $customer = Customer::find($id_customer);
            if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);
        }

        $data = HotelBooking::where(function ($q) use ($id_customer) {
            $id_customer && $q->where('id_customer', $id_customer);
        });

        if ($id_customer || $id_customer !== 0) {
            $data->with('HotelReview');
        }

        if ($checkout === 1) {
            $data->whereDate('checkout', '<=', now());
        }

        $data = $data->where('soft_delete', 0)
            ->with(['Hotel.HotelPhoto', 'HotelLayout'])
            ->orderBy('id_hotel_booking', $sort)
            ->select([
                'id_hotel_booking',
                'id_customer',
                'id_hotel',
                'id_hotel_layout',
                'checkin',
                'checkout',
                'title',
                'fullname',
                'country',
                'phone',
                'email',
                'guest_title',
                'guest_fullname',
                'price_amount',
                'status',
                'reservation_status',
                'note',
                'created_at'
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/detail",
     *      operationId="detailHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Show hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                - id_hotel_booking is get from Hotel Booking <br>
                - Status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="payment_intent", type="string", example="1"),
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
    public function detail(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'payment_intent'
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $payment_intent = $requestData['payment_intent'] ?? null;

        $data = HotelBooking::with('Hotel.HotelPhoto', 'HotelLayout')
            ->where(function ($q) use ($id_hotel_booking, $payment_intent) {
                $id_hotel_booking && $q->where('id_hotel_booking', $id_hotel_booking);
                $payment_intent && $q->where('payment_intent', $payment_intent);
            })->first();

        if (!$data) return ResultHelpers::errors('Hotel Booking data not found.', 400, false);

        $hotel_special_request = HotelBookingSpecialRequest::where('id_hotel_booking', $id_hotel_booking)
            ->where('soft_delete', 0)
            ->select([
                'id_hotel_booking_special_request',
                'name',
            ])
            ->get();

        $hotel_payment = HotelBookingPayment::where('id_hotel_booking', $id_hotel_booking)
            ->where('soft_delete', 0)
            ->select([
                'id_hotel_booking_payment',
                'card_name',
                'card_number',
                'card_type',
                'expired_date',
                'cvv',
            ])
            ->first();

        $hotel_amenities = HotelAmenities::where('id_hotel', $data->id_hotel)
            ->where('soft_delete', 0)
            ->distinct()
            ->get([
                'amenities_name'
            ]);

        $hotel_facilities = HotelFacilities::where('id_hotel', $data->id_hotel)
            ->where('soft_delete', 0)
            ->select([
                'parking',
                'breakfast',
                'breakfast_price',
                'languages',
                'facilities',
            ])
            ->first();

        $data['hotel_amenities'] = $hotel_amenities;
        $data['hotel_facilities'] = $hotel_facilities;
        $data['special_request'] = $hotel_special_request;
        $data['payment'] = $hotel_payment;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/confirm",
     *      operationId="confirmHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Update status to confirmed hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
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
    public function confirm(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;

        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        $data->status = 2;
        $data->save();

        return ResultHelpers::success('Data booking hotel was confirmed', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/cancel",
     *      operationId="cancelHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Update status to canceled hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="note", type="string", example="Wrong date"),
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
    public function cancel(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'note',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $note = $requestData['note'] ?? null;

        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        $data->status = 4;
        $data->note = $note;
        $data->save();

        return ResultHelpers::success('Data booking hotel was canceled', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-booking/reject",
     *      operationId="rejectHotelBooking",
     *      tags={"Hotel Booking"},
     *      summary="Update status to rejected hotel booking",
     *      description="Returns hotel booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>note</b> is <b>the reason</b> why the booking was <b>rejected</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_booking", type="int", example="1"),
     *              @OA\Property(property="note", type="string", example="Credit card not valid"),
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
    public function reject(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_booking',
            'note',
        ]);

        $id_hotel_booking = $requestData['id_hotel_booking'] ?? null;
        $note = $requestData['note'] ?? null;

        $data = HotelBooking::find($id_hotel_booking);
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        $data->status = 3;
        $data->note = $note;
        $data->save();

        return ResultHelpers::success('Data booking hotel was rejected', 200, true);
    }
}