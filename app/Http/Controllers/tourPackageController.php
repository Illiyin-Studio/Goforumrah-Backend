<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\TourBooking;
use App\Models\TourPackage;
use App\Models\TourPackageFacilities;
use App\Models\TourPackageInformation;
use App\Models\TourPackagePhotos;
use App\Models\TourPackagePlan;
use App\Models\TourPackagePlanLocation;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class tourPackageController extends Controller
{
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
     *              @OA\Property(property="description", type="string", example="8 Days 7 Nights Riyadh, Edge of the world, Al Ula, Madain Saleh & Jeddah."),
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
            'description',
            'more_information'
        ]);

        $package_name = $requestData['package_name'] ?? null;
        $address =  $requestData['address'] ?? null;
        $description =  $requestData['description'] ?? null;
        $more_information =  $requestData['more_information'] ?? null;
        $id_tour_package =  $requestData['id_tour_package'] ?? null;

        if ($id_tour_package) {
            $tourPackage = TourPackage::find($id_tour_package);
            if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);
            $message = 'tour package successfully update';
        } else {
            $tourPackage = new TourPackage();
            $message = 'tour package successfully added';
        }

        $tourPackage->package_name = $package_name;
        $tourPackage->address = $address;
        $tourPackage->description = $description;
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

        return ResultHelpers::success($message, 200, true);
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
     *              type="object",
     *              @OA\Property(property="id_tour_plan", type="int", example="1"),
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(property="type_plan", type="string", example="A"),
     *              @OA\Property(property="plan_name", type="string", example="Ultimate Luxury"),
     *              @OA\Property(property="price", type="string", example="305.00"),
     *              @OA\Property(property="total_day", type="int", example="3"),
     *              @OA\Property(
     *                  property="plan_location",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="city", type="string"),
     *                      @OA\Property(property="location", type="string"),
     *                      @OA\Property(property="location_activity", type="string"),
     *                      @OA\Property(property="order_day", type="int"),
     *                  ),
     *                  example={
     *                      {"city" : "Riyadh" ,
     *                       "location": "Arrival to Riyadh",
     *                       "location_activity": "Your tour leader/driver will be waiting you. They will be holding a sign of SaudiArabiaTours.",
     *                       "order_day": 1
     *                      },
     *                      {"city" : "Riyadh" ,
     *                       "location": "Arrival to Riyadh",
     *                       "location_activity": "Your tour leader/driver will be waiting you. They will be holding a sign of SaudiArabiaTours.",
     *                       "order_day": 2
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

    public function planStore(Request $request)
    {

        $requestData = $request->only([
            'id_tour_package',
            'type_plan',
            'plan_name',
            'price',
            'total_day',
            'plan_location',
            'id_tour_plan'
        ]);

        $id_tour_plan =  $requestData['id_tour_plan'] ?? null;
        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $type_plan = $requestData['type_plan'] ?? null;
        $plan_name = $requestData['plan_name'] ?? null;
        $price = $requestData['price'] ?? null;
        $total_day = $requestData['total_day'] ?? null;
        $plan_location = $requestData['plan_location'] ?? null;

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
                $newPlanLocation = new TourPackagePlanLocation();
                $newPlanLocation->id_tour_plan = $tourPlan->id_tour_plan;
                $newPlanLocation->city = $location['city'];
                $newPlanLocation->location = $location['location'];
                $newPlanLocation->location_activity = $location['location_activity'];
                $newPlanLocation->order_day = $location['order_day'];
                $newPlanLocation->save();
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
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(
     *                  property="photos",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="id_tour_photo", type="int"),
     *                      @OA\Property(property="photo", type="string"),
     *                  ),
     *                  example={
     *                      {"id_tour_photo" : 1 ,
     *                       "photo": "base_64string",
     *                      },
     *                      {"id_tour_photo" : 2 ,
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
            'photos'
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $photos = $requestData['photos'];

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package required', 400, false);

        $tourPackage = TourPackage::find($id_tour_package);

        if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);

        if ($photos) {
            foreach ($photos as $photo) {
                if (isset($photo['id_tour_photo'])) {
                    $newTourPhoto = TourPackagePhotos::find($photo['id_tour_photo']);
                    if (!$newTourPhoto) ResultHelpers::errors('tour package not found', 400, false);
                } else {
                    $newTourPhoto = new TourPackagePhotos();
                }
                if (is_string($photo['photo']) && preg_match('/^data:image\/\w+;base64,/', $photo['photo'])) {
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

                $newTourPhoto->id_tour_package = $id_tour_package;
                $newTourPhoto->save();
            }
        }

        return ResultHelpers::success('tour package photos successfully added', 200, true);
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
     *          description="<b>Note:</b><br> - status (0 = need to fill out the payment form, 1 = Waiting creditcard verification, 2 = Confirmed, 3 = Rejected, 4 = Cancelled)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_tour_package", type="int", example="1"),
     *              @OA\Property(property="id_tour_plan", type="int", example="1"),
     *              @OA\Property(property="fullname", type="string", example="rifal ganteng"),
     *              @OA\Property(property="firstname", type="string", example="rifal"),
     *              @OA\Property(property="lastname", type="string", example="ganteng"),
     *              @OA\Property(property="phone_number", type="int", example="12345678"),
     *              @OA\Property(property="email_address", type="string", example="rifalganteng@gmail.com"),
     *              @OA\Property(property="region", type="string", example="Arab"),
     *              @OA\Property(property="special_requirement", type="string", example="don't stop on the road"),
     *              @OA\Property(property="start_date", type="string", example="2023-03-01 09:00"),
     *              @OA\Property(property="number_of_tickets", type="int", example="2"),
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
            'fullname',
            'firstname',
            'lastname',
            'phone_number',
            'email_address',
            'region',
            'special_requirement',
            'start_date',
            'number_of_tickets',
        ]);

        $id_tour_package = $requestData['id_tour_package'] ?? null;
        $id_tour_plan = $requestData['id_tour_plan'] ?? null;
        $fullname = $requestData['fullname'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        $phone_number = $requestData['phone_number'] ?? null;
        $email_address = $requestData['email_address'] ?? null;
        $region = $requestData['region'] ?? null;
        $special_requirement = $requestData['special_requirement'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $number_of_tickets = $requestData['number_of_tickets'] ?? null;

        if (!$id_tour_package) return ResultHelpers::errors('id_tour_package required', 400, false);
        $tourPackage = TourPackage::find($id_tour_package);
        if (!$tourPackage) return ResultHelpers::errors('tour package not found', 400, false);

        if (!$id_tour_plan) return ResultHelpers::errors('id_tour_plan required', 400, false);
        $tourPlan = TourPackagePlan::find($id_tour_plan);
        if (!$tourPlan) return ResultHelpers::errors('tour plan not found', 400, false);

        $tourBooking = new TourBooking();
        $tourBooking->id_tour_package = $id_tour_package;
        $tourBooking->id_tour_plan = $id_tour_plan;
        $tourBooking->fullname = $fullname;
        $tourBooking->firstname = $firstname;
        $tourBooking->lastname = $lastname;
        $tourBooking->phone_number = $phone_number;
        $tourBooking->email_address = $email_address;
        $tourBooking->region = $region;
        $tourBooking->special_requirement = $special_requirement;
        $tourBooking->number_of_tickets = $number_of_tickets;
        $tourBooking->status = 0;
        $tourBooking->start_date = $start_date;
        $tourBooking->end_date = Carbon::parse($start_date)->addDays($tourPlan->total_day)->format('Y-m-d H:i:s');
        $tourBooking->total_price = $tourPlan->price * $number_of_tickets;
        $tourBooking->save();

        return ResultHelpers::success($tourBooking, 200, true);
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

        $data = TourPackage::select(['id_tour_package', 'package_name', 'address', 'description'])->find($id_tour_package);
        if (!$data) return ResultHelpers::errors('tour package not found', 400, false);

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


        return ResultHelpers::success($data, 200, true);
    }
}
