<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\Customer;
use App\Models\TourBooking;
use App\Models\TourBookingPayment;
use App\Models\TourPackage;
use App\Models\TourPackageFacilities;
use App\Models\TourPackageInformation;
use App\Models\TourPackagePhotos;
use App\Models\TourPackagePlan;
use App\Models\TourPackagePlanLocation;
use App\Models\TourReview;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class tourPackageController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/tour-package/perfect-trip",
     *      operationId="tourPackagePerfectTrip",
     *      tags={"Tour Package"},
     *      summary="Tour Package perfect trip",
     *      description="Returns city are recomended",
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

    public function perfectTrip()
    {
        $tourPackages = TourPackage::where('tour_package.soft_delete', 0)
            ->rightJoin('tour_booking', 'tour_package.id_tour_package', '=', 'tour_booking.id_tour_package')
            ->rightJoin('tour_review', 'tour_booking.id_tour_booking', '=', 'tour_review.id_tour_booking')
            ->leftJoin('tour_package_photos', 'tour_package.id_tour_package', '=', 'tour_package_photos.id_tour_package')
            ->select([
                'tour_package.city',
                'tour_package_photos.photo',
                DB::raw('COUNT(DISTINCT tour_package.id_tour_package) as tour_package_count')
            ])
            ->groupBy(['tour_package.city'])
            ->get();

        foreach ($tourPackages as $tourPackage) {
            if ($tourPackage->photo) {
                $tourPackage->photo = Storage::disk('public')->url($tourPackage->photo);
            }
        }

        return ResultHelpers::success($tourPackages, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/show-all",
     *      operationId="tourPackageShowAll",
     *      tags={"Tour Package"},
     *      summary="Tour Package Show All and filter",
     *      description="Returns show all tour package",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                - delete the field if not needed <br>
                - remove all field to show all the tour package <br>
                - 1 is true <br>
                - price = (1 = lowest price, 2 = hightest price) <br>
                - rating = (1 = lowest rate, 2 = hightest rate)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="int", example="riyadh"),
     *              @OA\Property(property="destination", type="string", example="Riyadh"),
     *              @OA\Property(property="recomended", type="int", example="1"),
     *              @OA\Property(property="price", type="int", example="1"),
     *              @OA\Property(property="rating", type="int", example="1"),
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
            'destination',
            'search',
            'recomended',
            'price',
            'rating',
        ]);

        $destination = $requestData['destination'] ?? null;
        $search = $requestData['search'] ?? null;
        $recomended = $requestData['recomended'] ?? null;
        $price = $requestData['price'] ?? null;
        $rating = $requestData['rating'] ?? null;

        $tourPackages = TourPackage::where('tour_package.soft_delete', 0)
            ->where(function ($query) use ($destination) {
                $destination && $query->where('tour_package.city', $destination);
            })
            ->leftJoin('tour_booking', 'tour_package.id_tour_package', '=', 'tour_booking.id_tour_package')
            ->rightJoin('tour_package_plan', 'tour_package.id_tour_package', '=', 'tour_package_plan.id_tour_package')
            ->leftJoin('tour_review', 'tour_booking.id_tour_booking', '=', 'tour_review.id_tour_booking');

        if ($search) {
            $tourPackages->where(function ($query) use ($search) {
                $query->where('tour_package.package_name', 'like', "%$search%")
                    ->orWhere('tour_package.address', 'like', "%$search%")
                    ->orWhere('tour_package.description', 'like', "%$search%");
            });
        }

        if ($rating) {
            $rating == 1  && $ratingStatus = 'asc';
            $rating == 2  && $ratingStatus = 'desc';
            $tourPackages->orderBy('rating', $ratingStatus);
        }

        if ($price) {
            $price == 1 && $priceStatus = 'asc';
            $price == 2 && $priceStatus = 'desc';
            $tourPackages->orderBy('tour_package_plan.price', $priceStatus);
        }

        $tourPackages = $tourPackages->select([
            'tour_package.id_tour_package',
            'tour_package.package_name',
            'tour_package.address',
            'tour_package.description',
            'tour_package_plan.total_day',
            'tour_package.created_at',
            DB::raw('tour_package_plan.price as price'),
            DB::raw('AVG(tour_review.star) as rating')
        ])
            ->groupBy('tour_package.id_tour_package')
            ->get();

        foreach ($tourPackages as $tour) {
            $tour->tour_photos = $tour->tourPhotos->isEmpty() ? null : $tour->tourPhotos->first()->photo;
            unset($tour->tourPhotos);
        }

        return ResultHelpers::success($tourPackages, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/information-store",
     *      operationId="tourPackageMoreInformationStore",
     *      tags={"Tour Package"},
     *      summary="Tour Package More Information Store ",
     *      description="Returns More Information stored data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_tour_package required",
     *          required=true,
     *      @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(
     *                  property="information",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *              @OA\Property(property="id_tour_information"),
     *              @OA\Property(property="title", type="string"),
     *              @OA\Property(property="description", type="string"),
     *              @OA\Property(property="soft_delete", type="int")
     *                  ),
     *                  example={
     *                      {
     *                       "id_tour_information" : 1 ,
     *                       "title" : "hello from title" ,
     *                       "description" : "hello from description" ,
     *                       "soft_delete": 0
     *                      },
     *                      {
     *                       "id_tour_information" : 2,
     *                       "title" : "hello from title" ,
     *                       "description" : "hello from description" ,
     *                       "soft_delete": 0
     *                      },
     *                  }
     * 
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

    public function informationStore(Request $request)
    {
        $requestData = $request->only(
            [
                'id_tour_package',
                'information'
            ]
        );

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $information = $requestData['information'] ?? null;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package is required', 400, false);

        foreach ($information as $info) {
            $id_tour_information = $info['id_tour_information'];
            $title = $info['title'] ?? null;
            $description = $info['description'] ?? null;
            $soft_delete = $info['soft_delete'] ?? null;


            if ($id_tour_information) {
                $tourInformation = TourPackageInformation::where('id_tour_package', $id_tour_package)->find($id_tour_information);
                if (!$tourInformation) return ResultHelpers::errors('tour information not found', 400, false);
            } else {
                $tourInformation = new TourPackageInformation();
            }

            $title && $tourInformation->title = $title;
            $description && $tourInformation->description = $description;
            $soft_delete !== null && $tourInformation->soft_delete = $soft_delete;
            $tourInformation->save();
        };

        return ResultHelpers::success('successfully added/updated information', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/more-information-show-all",
     *      operationId="tourPackageMoreInformationShowAll",
     *      tags={"Tour Package"},
     *      summary="Tour Package More Information Show ALl ",
     *      description="Returns More Information",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_tour_package required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example=1)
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

    public function moreInformationShowAll(Request $request)
    {
        $requestData = $request->only(['id_tour_package']);

        $id_tour_package = $requestData['id_tour_package'] ?? null;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package is required', 400, false);
        $moreInformation = TourPackageInformation::where('id_tour_package', $id_tour_package)->where('soft_delete', 0)->get();

        if (!$moreInformation) return ResultHelpers::errors('tour package information not found', 400, false);

        return ResultHelpers::success($moreInformation, 200, true);
    }


    /**
     * @OA\Post(
     *      path="/tour-package/store",
     *      operationId="tourPackageStore",
     *      tags={"Tour Package"},
     *      summary="Tour Package Store",
     *      description="<b>Note:</b><br> <br>
                    - remove id_tour_package and id_tour_information to add new dataf",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(property="package_name", type="string", example="Saudi Arabia Explore Riyadh, Al Ula and Jeddah"),
     *              @OA\Property(property="address", type="string", example="Riyadh, Saudi Arabia"),
     *              @OA\Property(property="city", type="string", example="Riyadh"),
     *              @OA\Property(property="description", type="string", example="8 Days 7 Nights Riyadh, Edge of the world, Al Ula, Madain Saleh & Jeddah."),
     *              @OA\Property(property="soft_delete", type="int", example=1),
     *              @OA\Property(
     *                  property="more_information",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="id_tour_information", type="string"),
     *                      @OA\Property(property="title", type="string"),
     *                      @OA\Property(property="description", type="string"),
     *                  ),
     *                  example={
     *                      {"id_tour_information" : 1 , "title": "more information title 1", "description": "more information description 1"},
     *                      {"id_tour_information" : 2 , "title": "more information title 2", "description": "more information description 2"}
     *                  }
     * 
     *              ),
     *          )
     *      ),
     *       @OA\Response(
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
            'id_tour_package',
            'package_name',
            'address',
            'city',
            'description',
            'more_information',
            'soft_delete'
        ]);

        $package_name = $requestData['package_name'] ?? null;
        $address =  $requestData['address'] ?? null;
        $city =  $requestData['city'] ?? null;
        $description =  $requestData['description'] ?? null;
        $more_information =  $requestData['more_information'] ?? null;
        $id_tour_package =  $requestData['id_tour_package'] ?? null;
        $soft_delete =  $requestData['soft_delete'] ?? null;

        if ($id_tour_package) {
            $tourPackage = TourPackage::find($id_tour_package);
            if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);
        } else {
            $tourPackage = new TourPackage();
        }

        $package_name && $tourPackage->package_name = $package_name;
        $address && $tourPackage->address = $address;
        $city && $tourPackage->city = $city;
        $description && $tourPackage->description = $description;
        $soft_delete !== null && $tourPackage->soft_delete = $soft_delete;
        $tourPackage->save();

        if ($more_information) {
            foreach ($more_information as $info) {
                if (isset($info['id_tour_information'])) {
                    $moreInformation = TourPackageInformation::find($info['id_tour_information']);
                    if (!$moreInformation) ResultHelpers::errors('tour package information not found', 400, false);
                } else {
                    $moreInformation = new TourPackageInformation();
                }
                $moreInformation->id_tour_package = $tourPackage->id_tour_package;
                $moreInformation->title = $info['title'];
                $moreInformation->description = $info['description'];
                $moreInformation->save();
            }
        }

        return ResultHelpers::success($tourPackage, 200, true);
    }

    /**
     * @OA\Post(
     *      path="/tour-package/plan-store",
     *      operationId="tourPackagePlanStore",
     *      tags={"Tour Package"},
     *      summary="Tour Package Plan Store",
     *      description="<b>Note:</b><br> <br>
                - remove id_tour_plan to add new data <br>
                - plan_location just add data, remove if you updating tour_plan data ",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  type="object",
     *                  @OA\Property(property="id_tour_plan", type="int" ),
     *                  @OA\Property(property="id_tour_package", type="int" ),
     *                  @OA\Property(property="type_plan", type="string"),
     *                  @OA\Property(property="plan_name", type="string"),
     *                  @OA\Property(property="price", type="string"),
     *                  @OA\Property(property="total_day", type="int"),
     *                  @OA\Property(
     *                      property="plan_location",
     *                      type="array",
     *                      @OA\Items(
     *                          type="object",
     *                          @OA\Property(property="id_tour_plan_location", type="int"),
     *                          @OA\Property(property="city", type="string"),
     *                          @OA\Property(property="location", type="string"),
     *                          @OA\Property(property="location_activity", type="string"),
     *                          @OA\Property(property="order_day", type="int"),
     *                      ),
     *                  ),
     *              ),
     *              example = {
     *                  {
     *                      "id_tour_plan" : 1,
     *                      "id_tour_package" : 2,
     *                      "type_plan" : "A",
     *                      "plan_name" : "Ultimate Luxury",
     *                      "price" : "305.00",
     *                      "total_day" : 3,
     *                      "plan_location" : {
     *                          {
     *                           "id_tour_plan_location" :1 ,
     *                           "city" : "Riyadh" ,
     *                           "location": "Arrival to Riyadh",
     *                           "location_activity": "Your tour leader/driver will be waiting you. They will be holding a sign of SaudiArabiaTours.",
     *                           "order_day": 1
     *                          },
     *                          {
     *                           "id_tour_plan_location" :2,
     *                           "city" : "Riyadh" ,
     *                           "location": "Arrival to Riyadh",
     *                           "location_activity": "Your tour leader/driver will be waiting you. They will be holding a sign of SaudiArabiaTours.",
     *                           "order_day": 2
     *                          },
     *                        }
     *                   },
     *                  {
     *                      "id_tour_plan" : 2,
     *                      "id_tour_package" : 3,
     *                      "type_plan" : "A",
     *                      "plan_name" : "Ultimate Luxury",
     *                      "price" : "305.00",
     *                      "total_day" : 3,
     *                      "plan_location" : {
     *                          {"city" : "Riyadh" ,
     *                           "location": "Arrival to Riyadh",
     *                           "location_activity": "Your tour leader/driver will be waiting you. They will be holding a sign of SaudiArabiaTours.",
     *                           "order_day": 1
     *                          },
     *                          {"city" : "Riyadh" ,
     *                           "location": "Arrival to Riyadh",
     *                           "location_activity": "Your tour leader/driver will be waiting you. They will be holding a sign of SaudiArabiaTours.",
     *                           "order_day": 2
     *                          },
     *                        }
     *                   },
     *                 }
     *          )
     *      ),
     *       @OA\Response(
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


    public function planStore(Request $request)
    {
        $requestData = $request->json()->all();
        foreach ($requestData as $row) {

            $id_tour_plan =  $row['id_tour_plan'] ?? null;
            $id_tour_package = $row['id_tour_package'] ?? null;
            $type_plan = $row['type_plan'] ?? null;
            $plan_name = $row['plan_name'] ?? null;
            $price = $row['price'] ?? null;
            $total_day = $row['total_day'] ?? null;
            $plan_location = $row['plan_location'] ?? null;

            $tourPackage = TourPackage::find($id_tour_package);
            if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);

            if ($id_tour_plan) {
                $tourPlan = TourPackagePlan::find($id_tour_plan);
                if (!$tourPlan) return ResultHelpers::errors('tour plan not found', 400, false);
                $message = 'tour plan successfully updated';
            } else {
                $tourPlan = new TourPackagePlan();
                $message = 'tour plan successfully addedd';
            }

            $tourPlan->id_tour_package = $id_tour_package;
            $tourPlan->type_plan = $type_plan;
            $tourPlan->plan_name = $plan_name;
            $tourPlan->price = $price;
            $tourPlan->total_day = $total_day;
            $tourPlan->save();

            if ($plan_location) {
                foreach ($plan_location as $location) {
                    if (isset($location['id_tour_plan_location'])) {
                        $newPlanLocation = TourPackagePlanLocation::where('id_tour_plan', $id_tour_plan)->find($location['id_tour_plan_location']);
                        if (!$newPlanLocation) {
                            return ResultHelpers::errors('tour plan location not found with the id', 400, false);
                        }
                    } else {
                        $newPlanLocation = new TourPackagePlanLocation();
                    }
                    $newPlanLocation->id_tour_plan = $tourPlan->id_tour_plan;
                    $newPlanLocation->city = $location['city'];
                    $newPlanLocation->location = $location['location'];
                    $newPlanLocation->location_activity = $location['location_activity'];
                    $newPlanLocation->order_day = $location['order_day'];
                    $newPlanLocation->save();
                }
            }
        }

        return ResultHelpers::success($message, 200, true);
    }

    /**
     * @OA\Post(
     *      path="/tour-package/photos-store",
     *      operationId="tourPackagePhotosStore",
     *      tags={"Tour Package"},
     *      summary="Tour Package Photos Store",
     *      description="<b>Note:</b><br> <br>
                    - remove id_tour_photo to add new data <br>",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example=1),
     *              @OA\Property(
     *                  property="photos",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="id_tour_photo", type="int"),
     *                      @OA\Property(property="soft_delete", type="int"),
     *                      @OA\Property(property="photo", type="string"),
     *                  ),
     *                  example={
     *                      {"id_tour_photo" : 1 ,
     *                       "soft_delete": 0,
     *                       "photo": "base_64string",
     *                      },
     *                      {"id_tour_photo" : 2 ,
     *                       "soft_delete": 0,
     *                       "photo": "base_64string",
     *                      },
     *                  }
     * 
     *              ),
     *          )
     *      ),
     *       @OA\Response(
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

    public function photosStore(Request $request)
    {
        $requestData = $request->only([
            'id_tour_package',
            'photos',
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $photos = $requestData['photos'] ?? null;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package required', 400, false);

        $tourPackage = TourPackage::find($id_tour_package);

        if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);

        if ($photos) {
            foreach ($photos as $photo) {
                if (isset($photo['id_tour_photo'])) {
                    $newTourPhoto = TourPackagePhotos::where('id_tour_package', $id_tour_package)->find($photo['id_tour_photo']);
                    if (!$newTourPhoto) ResultHelpers::errors('tour package photo not found', 400, false);
                } else {
                    $newTourPhoto = new TourPackagePhotos();
                }

                if (isset($photo['photo']) && is_string($photo['photo']) && preg_match('/^data:image\/\w+;base64,/', $photo['photo'])) {
                    $image_64 = $photo['photo']; //your base64 encoded data
                    $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf
                    $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                    // find substring fro replace here eg: data:image/png;base64,

                    $image = str_replace($replace, '', $image_64);

                    $image = str_replace(' ', '+', $image);

                    $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                    $image_path = 'tour_package_photos/' . $image_name;

                    Storage::disk('public')->put($image_path, base64_decode($image));
                    $newTourPhoto->photo = $image_path;
                }

                $id_tour_package && $newTourPhoto->id_tour_package = $id_tour_package;
                $photo['soft_delete'] !== null && $newTourPhoto->soft_delete = $photo['soft_delete'];
                $newTourPhoto->save();
            }
        }

        return ResultHelpers::success('tour package photos successfully added/updated', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/show-photo",
     *      operationId="tourPackageShowPhotos",
     *      tags={"Tour Package"},
     *      summary="Tour Package show photos",
     *      description="Returns booked tour photos",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - show by id_tour_package or id_tour_photo",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example=1),
     *              @OA\Property(property="id_tour_photo", type="int", example=1)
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

    public function showPhoto(Request $request)
    {
        $requestData = $request->only([
            'id_tour_package',
            'id_tour_photo'
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $id_tour_photo = $requestData['id_tour_photo'] ?? null;

        if ($id_tour_package) {
            $tourPhotos = TourPackagePhotos::where('id_tour_package', $id_tour_package)->get();
            if (!$tourPhotos) return ResultHelpers::errors('tour phtoo not found', 400, false);
        }
        if ($id_tour_photo) {
            $tourPhotos = TourPackagePhotos::find($id_tour_photo);

            if (!$tourPhotos) return ResultHelpers::errors('tour phtoo not found', 400, false);
        }

        return ResultHelpers::success($tourPhotos, 200, true);
    }

    /**
     * @OA\Post(
     *      path="/tour-package/facilities-store",
     *      operationId="tourPackageFacilitiesStore",
     *      tags={"Tour Package"},
     *      summary="Tour Package Facilities Store",
     *      description="<b>Note:</b><br> <br>
                    - remove id_tour_facility to add new data <br>
                    - include_status ( 1 = include, 2 not include )",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(
     *                  property="facilities",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="id_tour_facility", type="int"),
     *                      @OA\Property(property="facility_name", type="string"),
     *                      @OA\Property(property="include_status", type="int"),
     *                  ),
     *                  example={
     *                      {"id_tour_facility" : 1 ,
     *                       "facility_name": "International Flights.",
     *                       "include_status" : 1
     *                      },
     *                      {"id_tour_facility" : 2 ,
     *                       "facility_name": "Domestic flights",
     *                       "include_status" : 2
     *                      },
     *                  }
     * 
     *              ),
     *          )
     *      ),
     *       @OA\Response(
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

    public function facilitiesStore(Request $request)
    {
        $requestData = $request->only([
            'id_tour_package',
            'facilities'
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $facilities =  $requestData['facilities'] ?? null;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package required', 400, false);

        if ($facilities) {
            foreach ($facilities as $facility) {
                if (isset($facility['id_tour_facility'])) {
                    $newFacility = TourPackageFacilities::find($facility['id_tour_facility']);
                    if (!$newFacility) return ResultHelpers::errors('tour facilities not found', 400, false);
                } else {
                    $newFacility = new TourPackageFacilities();
                }
                $newFacility->id_tour_package = $id_tour_package;
                $newFacility->facility_name = $facility['facility_name'];
                $newFacility->include_status = $facility['include_status'];
                $newFacility->save();
            }
        }

        return ResultHelpers::success('tour facilities successfully added', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/booking",
     *      operationId="tourPackageBooking",
     *      tags={"Tour Package"},
     *      summary="Tour Package booking",
     *      description="Returns booked tour booking",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled, 5 = completed)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(property="id_tour_booking", type="int", example="1"),
     *              @OA\Property(property="id_tour_plan", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="fullname", type="string", example="rifal ganteng"),
     *              @OA\Property(property="firstname", type="string", example="rifal"),
     *              @OA\Property(property="lastname", type="string", example="ganteng"),
     *              @OA\Property(property="phone_number", type="int", example="12345678"),
     *              @OA\Property(property="email_address", type="string", example="rifalganteng@gmail.com"),
     *              @OA\Property(property="region", type="string", example="Arab"),
     *              @OA\Property(property="special_requirement", type="string", example="don't stop on the road"),
     *              @OA\Property(property="start_date", type="string", example="2023-03-01 09:00"),
     *              @OA\Property(property="number_of_tickets", type="int", example="2"),
     *              @OA\Property(property="soft_delete", type="int", example="1"),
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

    public function booking(Request $request)
    {
        $requestData = $request->only([
            'id_tour_package',
            'id_tour_plan',
            'id_tour_booking',
            'id_customer',
            'fullname',
            'firstname',
            'lastname',
            'phone_number',
            'email_address',
            'region',
            'special_requirement',
            'start_date',
            'number_of_tickets',
            'soft_delete'
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $id_tour_plan = $requestData['id_tour_plan'] ?? null;
        $id_tour_booking = $requestData['id_tour_booking'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $fullname = $requestData['fullname'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        $phone_number = $requestData['phone_number'] ?? null;
        $email_address = $requestData['email_address'] ?? null;
        $region = $requestData['region'] ?? null;
        $special_requirement = $requestData['special_requirement'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $number_of_tickets = $requestData['number_of_tickets'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_tour_package) {
            $tourPackage = TourPackage::find($id_tour_package);
            if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);
        }

        if ($id_tour_plan) {
            $tourPlan = TourPackagePlan::where('id_tour_package', $id_tour_package)->find($id_tour_plan);
            if (!$tourPlan) return ResultHelpers::errors('tour plan not found', 400, false);
        }

        if($id_customer){
            $customer = Customer::find($id_customer);
            if (!$customer) return ResultHelpers::errors('customer not found', 400, false);
        }

        if (!$id_tour_booking) {
            $tourBooking = new TourBooking();
        } else {
            $tourBooking = TourBooking::find($id_tour_booking);
        }
        $id_tour_package && $tourBooking->id_tour_package = $id_tour_package;
        $id_tour_plan && $tourBooking->id_tour_plan = $id_tour_plan;
        $id_customer && $tourBooking->id_customer = $id_customer;
        $fullname && $tourBooking->fullname = $fullname;
        $firstname && $tourBooking->firstname = $firstname;
        $lastname && $tourBooking->lastname = $lastname;
        $phone_number && $tourBooking->phone_number = $phone_number;
        $email_address && $tourBooking->email_address = $email_address;
        $region && $tourBooking->region = $region;
        $special_requirement && $special_requirement && $tourBooking->special_requirement = $special_requirement;
        $number_of_tickets && $tourBooking->number_of_tickets = $number_of_tickets;
        $tourBooking->status = 0;
        $start_date && $tourBooking->start_date = $start_date;
        $id_tour_plan && $tourBooking->end_date = Carbon::parse($start_date)->addDays($tourPlan->total_day)->format('Y-m-d H:i:s');
        $number_of_tickets && $tourBooking->total_price = $tourPlan->price * $number_of_tickets;
        $soft_delete !== null && $tourBooking->soft_delete = $soft_delete;
        $tourBooking->save();

        return ResultHelpers::success(TourBooking::find($tourBooking->id_tour_booking), 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/show-booking",
     *      operationId="tourPackageShowBooking",
     *      tags={"Tour Package"},
     *      summary="Tour Package show booking",
     *      description="Returns booked tour booking",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled, 5 = completed)
            <br> get from id_customer or id_tour_booking",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_booking", type="int", example=1),
     *              @OA\Property(property="id_customer", type="int", example=1),
     *              @OA\Property(property="sort", type="string", example="DESC"),
     *              @OA\Property(property="payment_intent", type="string", example="666"),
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

    public function showBooking(Request $request)
    {
        $requestData = $request->only([
            'id_tour_booking',
            'id_customer',
            'sort',
            'payment_intent'
        ]);

        $id_tour_booking = $requestData['id_tour_booking'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $payment_intent = $requestData['payment_intent'] ?? null;

        $tourBooking = TourBooking::where(function ($query) use ($id_customer, $id_tour_booking, $payment_intent) {
            $id_customer && $query->where('id_customer', $id_customer);
            $id_tour_booking && $query->where('id_tour_booking', $id_tour_booking);
            $payment_intent  && $query->where('payment_intent', $payment_intent);
        })->orderBy('id_tour_booking', $sort);
        $tourBooking =   $tourBooking->with(['tourPackage', 'Information', 'Photos', 'Facilities', 'tourPlan', 'tourPlanLocation', 'customer', 'tourReview'])->get();
        if (!$tourBooking) return ResultHelpers::errors('Tour Booking not found', 400, false);
        return ResultHelpers::success($tourBooking, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/update-status-booking",
     *      operationId="tourPackageUpdateStatusBooking",
     *      tags={"Tour Package"},
     *      summary="Tour Package update status booking",
     *      description="Returns booked tour booking",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled, 5 = completed)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_booking", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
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

    public function updateStatusBooking(Request $request)
    {

        $requestData = $request->only([
            'id_tour_booking',
            'status'
        ]);

        $id_tour_booking = $requestData['id_tour_booking'] ?? null;
        $status = $requestData['status'] ?? null;

        if (!$id_tour_booking) return ResultHelpers::errors('id_tour_booking', 400, false);

        $tourBooking = TourBooking::find($id_tour_booking);

        if (!$tourBooking) return ResultHelpers::errors('tour booking not found', 400, false);

        $tourBooking->status = $status;
        $tourBooking->save();

        return ResultHelpers::success('booking status successfully updated', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/tour-details",
     *      operationId="tourPackageDetails",
     *      tags={"Tour Package"},
     *      summary="Tour Package Details",
     *      description="Returns booked tour detials",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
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

    public function tourDetails(Request $request)
    {
        $requestData = $request->only([
            'id_tour_package'
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package is required', 400, false);

        $data = TourPackage::select(['id_tour_package', 'package_name', 'address', 'city', 'description'])->find($id_tour_package);
        if (!$data) return ResultHelpers::errors('tour package not found', 400, false);

        $tourRating = TourReview::rightJoin('tour_booking', 'tour_review.id_tour_booking', '=', 'tour_booking.id_tour_booking')
            ->where('tour_booking.id_tour_package', $id_tour_package)
            ->avg('star');

        if ($tourRating <= 2) {
            $rateStatus = 'very_poor';
        } else if ($tourRating <= 3) {
            $rateStatus = 'poor';
        } else if ($tourRating <= 4) {
            $rateStatus = 'good';
        } else if ($tourRating <= 4.9) {
            $rateStatus = 'very_good';
        } else if ($tourRating = 5) {
            $rateStatus = 'excellent';
        }

        $data['rating'] = round($tourRating, 2);
        $data['rating_status'] = $rateStatus;

        $tourPackagePhotos = TourPackagePhotos::where('soft_delete', 0)
            ->where('id_tour_package', $id_tour_package)
            ->select([
                'id_tour_photo',
                'photo'
            ])
            ->get();
        $data['tour_photos'] = $tourPackagePhotos;

        $tourPlans = TourPackagePlan::where('soft_delete', 0)
            ->where('id_tour_package', $id_tour_package)
            ->select([
                'id_tour_plan',
                'id_tour_package',
                'type_plan',
                'plan_name',
                'price',
                'total_day'
            ])
            ->with('PlanLocation', function ($query) {
                $query->select([
                    'id_tour_plan_location',
                    'id_tour_plan',
                    'city',
                    'location',
                    'location_activity',
                    'order_day',
                ]);
            })
            ->get();

        $data['tour_plans'] = $tourPlans;

        $tourFacilities = TourPackageFacilities::where('soft_delete', 0)
            ->where('id_tour_package', $id_tour_package)
            ->select([
                'id_tour_facility',
                'id_tour_package',
                'facility_name',
                'include_status',
            ])
            ->get();

        $data['tour_facilities'] = $tourFacilities;

        $tourReview = TourReview::where('tour_review.soft_delete', 0)
            ->rightJoin('tour_booking', 'tour_review.id_tour_booking', '=', 'tour_booking.id_tour_booking')
            ->rightJoin('customer_personal', 'tour_review.id_customer', '=', 'customer_personal.id_customer')
            ->where('tour_booking.id_tour_package', $id_tour_package)
            ->select([
                'customer_personal.fullname',
                'customer_personal.email',
                'customer_personal.country',
                'customer_personal.city',
                'customer_personal.profile_photo',
                'tour_review.star',
                'tour_review.description',
            ])
            ->get();

        foreach ($tourReview as $review) {
            if ($review->profile_photo) {
                $url_photo = Storage::disk('public')->url($review->profile_photo);
                $review->profile_photo = $url_photo;
            }
            $review->address = $review->country . ', ' . $review->city;
            unset($review->country, $review->city);
        }

        $data['tour_review'] = $tourReview;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/customer-review",
     *      operationId="tourPackageCustomerReview",
     *      tags={"Tour Package"},
     *      summary="Tour Package Customer Review",
     *      description="Returns booked tour Review",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer required <br> - id_booking required ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_booking", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="star", type="string", example="5.0"),
     *              @OA\Property(property="description", type="string", example="Lorem ipsum dolor sit amet, consectetur adipiscing elit"),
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

    public function customerReview(Request $request)
    {

        $requestData = $request->only([
            'id_customer',
            'id_tour_booking',
            'star',
            'description'
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $id_tour_booking = $requestData['id_tour_booking'] ?? null;
        $star = $requestData['star'] ?? null;
        $description = $requestData['description'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('id_customer required', 400, false);
        if (!$id_tour_booking) return ResultHelpers::errors('id_tour_booking required', 400, false);

        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('customer not found', 400, false);

        $tourBooking = TourBooking::find($id_tour_booking);
        if (!$tourBooking) return ResultHelpers::errors('tour booking not found', 400, false);

        $tourReview = new TourReview();
        $tourReview->id_customer = $id_customer;
        $tourReview->id_tour_booking = $id_tour_booking;
        $star && $tourReview->star = $star;
        $description && $tourReview->description = $description;
        $tourReview->save();

        return ResultHelpers::success($tourReview, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/payment",
     *      operationId="tourPackagePayment",
     *      tags={"Tour Package"},
     *      summary="Tour Package Customer payment",
     *      description="Returns payment status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_tour_booking required ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_booking", type="int", example="1"),
     *              @OA\Property(property="card_name", type="string", example="example card name"),
     *              @OA\Property(property="card_number", type="int", example="12345"),
     *              @OA\Property(property="card_type", type="string", example="credit card"),
     *              @OA\Property(property="cvv", type="int", example="666"),
     *              @OA\Property(property="payment_intent", type="string", example="666"),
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
        $requestData  = $request->only([
            'id_tour_booking',
            'card_name',
            'card_number',
            'card_type',
            'cvv',
            'payment_intent'
        ]);

        $id_tour_booking = $requestData['id_tour_booking'] ?? null;
        $card_name = $requestData['card_name'] ?? null;
        $card_number = $requestData['card_number'] ?? null;
        $card_type = $requestData['card_type'] ?? null;
        $cvv = $requestData['cvv'] ?? null;
        $payment_intent = $requestData['payment_intent'] ?? null;

        if (!$id_tour_booking) return ResultHelpers::errors('id_tour_booking required', 400, false);
        $tourBooking = TourBooking::find($id_tour_booking);
        if (!$tourBooking) return ResultHelpers::errors('tour booking not found', 400, false);

        $tourPayment = new TourBookingPayment();
        $tourPayment->id_tour_booking = $id_tour_booking;
        $card_name && $tourPayment->card_name = $card_name;
        $card_number && $tourPayment->card_number = $card_number;
        $card_type && $tourPayment->card_type = $card_type;
        $cvv && $tourPayment->cvv = $cvv;
        $tourPayment->save();

        $payment_intent && $tourBooking->payment_intent = $payment_intent;
        $tourBooking->status = 2;
        $tourBooking->save();

        $data  = TourPackage::with(['tourPhotos' => function ($query) {
            $query->select(['id_tour_package', 'photo']);
        }])
            ->rightJoin('tour_booking', 'tour_package.id_tour_package', '=', 'tour_booking.id_tour_package')
            ->rightJoin('tour_package_plan', 'tour_package.id_tour_package', '=', 'tour_package_plan.id_tour_package')
            ->rightJoin('tour_review', 'tour_booking.id_tour_booking', '=', 'tour_review.id_tour_booking')
            ->select([
                'tour_package.id_tour_package',
                'tour_package.package_name',
                'tour_package.address',
                'tour_booking.fullname',
                'tour_booking.start_date',
                'tour_booking.number_of_tickets',
                'tour_booking.payment_intent',
                DB::raw('AVG(tour_review.star) as rating')
            ])
            ->find($tourBooking->id_tour_package);

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/mark-as-completed",
     *      operationId="tourPackageMarkAsCompleted",
     *      tags={"Tour Package"},
     *      summary="Tour Package mark as completed",
     *      description="Returns booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_tour_booking required ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_booking", type="int", example="1"),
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


    public function markAsCompleted(Request $request)
    {
        $requestData = $request->only(['id_tour_booking']);

        $id_tour_booking = $requestData['id_tour_booking'] ?? null;

        if (!$id_tour_booking) return ResultHelpers::errors('id_tour_booking is required', 400, false);

        $tourBooking = TourBooking::find($id_tour_booking);

        if (!$tourBooking) return ResultHelpers::errors('tour booking not found', 400, false);

        $tourBooking->status = 5;
        $tourBooking->save();

        return ResultHelpers::success($tourBooking, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/tour-package/show-review",
     *      operationId="tourPackageShowReview",
     *      tags={"Tour Package"},
     *      summary="Tour Package show review",
     *      description="Returns booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - get review by id_tour_package ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example=1),
     *              @OA\Property(property="sort", type="string", example="desc"),
     *              @OA\Property(property="show_per_page", type="int", example=10),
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

    public function showReview(Request $request)
    {
        $requestData = $request->only(['id_tour_package', 'sort', 'show_per_page']);
        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $sort = $requestData['sort'] ?? 'asc';
        $show_per_page = $requestData['show_per_page'] ?? 10;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package required', 400, false);

        $tourReview = TourReview::where('tour_review.soft_delete', 0)
            ->rightJoin('tour_booking', 'tour_booking.id_tour_booking', '=', 'tour_review.id_tour_review')
            ->where('tour_booking.id_tour_package', $id_tour_package)
            ->with(['Customer.CustomerPersonal'])
            ->orderBy('tour_review.created_at', $sort)
            ->select([
                'tour_review.id_tour_review',
                'tour_review.id_tour_booking',
                'tour_review.id_customer',
                'tour_review.star',
                'tour_review.description',
                'tour_review.soft_delete',
            ])
            ->paginate($show_per_page);

        $tourReviewAvarage = TourReview::where('tour_review.soft_delete', 0)
            ->rightJoin('tour_booking', 'tour_booking.id_tour_booking', '=', 'tour_review.id_tour_booking')
            ->where('tour_booking.id_tour_package', $id_tour_package)
            ->orderBy('tour_review.created_at', $sort)
            ->avg('tour_review.star');

        $data['tour_review_avarage'] = $tourReviewAvarage;
        $data['tour_review'] = $tourReview;
        return ResultHelpers::success($data, 200, true);
    }
}
