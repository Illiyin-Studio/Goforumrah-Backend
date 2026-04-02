<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;

use App\Models\AirlinePartners;
use App\Models\CarBrands;
use App\Models\Blog;
use App\Models\FeaturedCity;
use App\Models\Hotel;
use App\Models\HotelPhoto;
use App\Models\HotelLayout;
use App\Models\PriceCalculation;

class HomepageController extends Controller
{
  /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
  /**
   * @OA\Get(
   *      path="/homepage/airline-partners",
   *      operationId="showHomepageAirlinePartners",
   *      tags={"Homepage"},
   *      summary="Show homepage airline partners",
   *      description="Returns homepage airline partners data",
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
  public function airlinePartners(Request $request)
  {
    $data = AirlinePartners::where('soft_delete', 0)
      ->select([
        'id_airline_partners',
        'name_partner',
        'icon',
      ])
      ->get();

    foreach ($data as $key => $value) {
      $url_photo = Storage::disk('public')->url($value->icon);
      $value['icon'] = $url_photo;
    }

    return ResultHelpers::success($data, 200, true);
  }


  /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
  /**
   * @OA\Get(
   *      path="/homepage/car-brands",
   *      operationId="showHomepageCarBrands",
   *      tags={"Homepage"},
   *      summary="Show homepage car brands",
   *      description="Returns homepage car brands data",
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
  public function carBrands(Request $request)
  {
    $data = CarBrands::where('soft_delete', 0)
      ->select([
        'id_car_brands',
        'name_brand',
        'icon',
      ])
      ->get();

    foreach ($data as $key => $value) {
      $url_photo = Storage::disk('public')->url($value->icon);
      $value['icon'] = $url_photo;
    }

    return ResultHelpers::success($data, 200, true);
  }


  /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
  /**
   * @OA\Get(
   *      path="/homepage/blogs",
   *      operationId="showHomepageBlogs",
   *      tags={"Homepage"},
   *      summary="Show homepage blogs",
   *      description="Returns homepage blogs data",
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
  public function blogs(Request $request)
  {
    $data = Blog::where('featured', 1)
      ->where('soft_delete', 0)
      ->inRandomOrder()
      ->limit(3)
      ->get();

    foreach ($data as $key => $value) {
      if ($value->title_icon) {
        $url_photo = Storage::disk('public')->url($value->title_icon);
        $value['title_icon'] = $url_photo;
      }
    }

    return ResultHelpers::success($data, 200, true);
  }


  /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
  /**
   * @OA\Get(
   *      path="/homepage/perfect-trip",
   *      operationId="showHomepagePerfectTrip",
   *      tags={"Homepage"},
   *      summary="Show homepage perfect trip",
   *      description="Returns homepage perfect trip data",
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
  public function perfectTrip(Request $request)
  {
    $data = FeaturedCity::where('soft_delete', 0)
      ->select([
        'city',
        'icon',
      ])
      ->limit(6)
      ->get();

    foreach ($data as $key => $value) {
      $accommodations = Hotel::where('soft_delete', 0)
        ->where('city', 'LIKE', '%' . $value->city . '%')
        ->count();

      $value['accommodations'] = $accommodations;

      if ($value->icon) {
        $value['icon'] = strpos($value->icon, 'http') === 0
          ? $value->icon
          : Storage::disk('public')->url($value->icon);
      }
    }

    return ResultHelpers::success($data, 200, true);
  }


  /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
  /**
   * @OA\Get(
   *      path="/homepage/featured-hotels",
   *      operationId="showHomepageFeaturedHotels",
   *      tags={"Homepage"},
   *      summary="Show homepage featured hotels",
   *      description="Returns homepage featured hotels data",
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
  public function featuredHotels(Request $request)
  {
    $data = FeaturedCity::where('soft_delete', 0)
      ->select([
        'city',
      ])
      ->limit(6)
      ->get();

    foreach ($data as $key => $value) {
      $hotels = Hotel::where('city', $value->city)
        ->where('soft_delete', 0)
        ->select([
          'id_hotel',
          'property_name',
          'star_rating',
          'street_address',
          'street_address2',
          'profile_icon',
        ])
        ->get();

      foreach ($hotels as $key_hotels => $value_hotels) {
        $hotel_layout = HotelLayout::where('id_hotel', $value_hotels->id_hotel)
          ->where('soft_delete', 0)
          ->orderBy('price', 'ASC')
          ->select('price')
          ->first();

        if ($hotel_layout) {
          $priceCalculation = PriceCalculation::where('soft_delete', 0)->first();
          $wholesaleCost = $hotel_layout->price ?? null;
          if ($wholesaleCost && $priceCalculation) {
            $commissionRate = $priceCalculation->commission_rate ?? null;
            $processingFeeRate = $priceCalculation->processing_fee_rate ?? null;
            $salesAndMarketingCostRate = $priceCalculation->sales_marketing_cost_rate ?? null;
            $profitMarginRate = $priceCalculation->profit_margin_rate ?? null;

            $commission = $wholesaleCost * ($commissionRate / 100);
            $processingFees = $wholesaleCost * ($processingFeeRate / 100);
            $salesAndMarketingCost = $wholesaleCost * ($salesAndMarketingCostRate / 100);
            $profitMargin = $wholesaleCost * ($profitMarginRate / 100);

            $totalPrice = $wholesaleCost + $commission + $processingFees + $salesAndMarketingCost + $profitMargin;
            $value_hotels['price_per_night'] = round($totalPrice, 2);
          } else {
            $value_hotels['price_per_night'] = $hotel_layout->price;
          }
        } else $value_hotels['price_per_night'] = 0;

        // Cek profile_icon dari tabel hotel dulu (support http URL & storage path)
        if ($value_hotels->profile_icon) {
          $value_hotels['hotel_photo'] = strpos($value_hotels->profile_icon, 'http') === 0
            ? $value_hotels->profile_icon
            : Storage::disk('public')->url($value_hotels->profile_icon);
        } else {
          // Fallback ke tabel hotel_photos jika profile_icon kosong
          $hotel_photo = HotelPhoto::where('id_hotel', $value_hotels->id_hotel)
            ->where('soft_delete', 0)
            ->select('photo')
            ->first();
          $value_hotels['hotel_photo'] = $hotel_photo
            ? (strpos($hotel_photo->photo, 'http') === 0
                ? $hotel_photo->photo
                : Storage::disk('public')->url($hotel_photo->photo))
            : null;
        }
        unset($value_hotels['profile_icon']);
      }

      $value['hotels'] = $hotels;
    }

    return ResultHelpers::success($data, 200, true);
  }
}