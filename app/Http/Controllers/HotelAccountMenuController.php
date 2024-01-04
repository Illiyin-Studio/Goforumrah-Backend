<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Models\Hotel;
use App\Models\HotelBusiness;
use App\Models\HotelPhoto;

class HotelAccountMenuController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/account-setting/show",
     *      operationId="showAccountSettingHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Show hotel account setting",
     *      description="Returns hotel account setting data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_business is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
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
    public function showAccountSetting(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_business',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        $data = HotelBusiness::select(
            'id_hotel_business',
            'firstname',
            'lastname',
            'username',
            'phone',
            'email'
        )->find($id_hotel_business);
        if (!$data) return ResultHelpers::errors('Data account not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/account-setting/update",
     *      operationId="updateAccountSettingHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Update hotel account setting",
     *      description="Returns hotel account setting data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_business is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="firstname", type="string", example="solikin"),
     *              @OA\Property(property="lastname", type="string", example="solikin"),
     *              @OA\Property(property="username", type="string", example="solikin"),
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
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
    public function updateAccountSetting(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_business',
            'firstname',
            'lastname',
            'username',
            'phone',
            'email',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        $username = $requestData['username'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $email = $requestData['email'] ?? null;

        $data = HotelBusiness::select(
            'id_hotel_business',
            'firstname',
            'lastname',
            'username',
            'phone',
            'email'
        )->find($id_hotel_business);
        if (!$data) return ResultHelpers::errors('Data account not found.', 400, false);

        $firstname && $data->firstname = $firstname;
        $lastname && $data->lastname = $lastname;

        if ($username) {
            $usedUsername = HotelBusiness::where('username', $username)
                ->where('id_hotel_business', '!=', $id_hotel_business)
                ->first();

            if ($usedUsername) return ResultHelpers::errors('Username is already used.', 400, false);
            $data->username = $username;
        }
        if ($email) {
            $usedEmail = HotelBusiness::where('email', $email)
                ->where('id_hotel_business', '!=', $id_hotel_business)
                ->first();

            if ($usedEmail) return ResultHelpers::errors('Email is already used.', 400, false);
            $data->email = $email;
        }
        if ($phone) {
            $usedPhone = HotelBusiness::where('phone', $phone)
                ->where('id_hotel_business', '!=', $id_hotel_business)
                ->first();

            if ($usedPhone) return ResultHelpers::errors('Phone is already used.', 400, false);
            $data->phone = $phone;
        }
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/business-setting-property/show",
     *      operationId="showBusinessSettingPropertyHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Show hotel business setting property",
     *      description="Returns hotel business setting property data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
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
    public function showBusinessSettingProperty(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business'
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        $data = Hotel::select(
            'id_hotel',
            'property_name',
            'star_rating',
            'description',
            'profile_icon',
        )->where(function ($query) use ($id_hotel, $id_hotel_business) {
            $id_hotel && $query->where('id_hotel', $id_hotel);
            $id_hotel_business && $query->where('id_hotel_business', $id_hotel_business);
        })->first();

        $hotel_photos = HotelPhoto::where('soft_delete', 0)->where('id_hotel', $data->id_hotel)->select('photo')->get();
        $data['hotel_photos'] = $hotel_photos;

        foreach($hotel_photos as $photo){
          $photo = $photo && strpos($photo, 'http') === 0
                ? $photo
                : ($photo !== null ? Storage::disk('public')->url($photo) : null);
        }
        if (!$data) return ResultHelpers::errors('Data hotel not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/business-setting-property/update",
     *      operationId="updateBusinessSettingPropertyHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Update hotel business setting property",
     *      description="Returns hotel business setting property data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel or id_hotel_business <b>required</b>.
                    <br> - profile_icon is <b>base64 string datatype</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="property_name", type="string", example="Sheraton Makkah Jabal Al Kaaba Hotel"),
     *              @OA\Property(property="star_rating", type="number", example="5"),
     *              @OA\Property(property="description", type="string", example="Ideally located in the prime touristic area of Ajyad, ZamZam Pullman Makkah Hotel promises a relaxing and wonderful visit. Featuring a complete list of amenities, guests will find their stay at the property a comfortable one."),
     *              @OA\Property(property="profile_icon", type="string", example="base64_string"),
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
    public function updateBusinessSettingProperty(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business',
            'property_name',
            'star_rating',
            'description',
            'profile_icon',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $property_name = $requestData['property_name'] ?? null;
        $star_rating = $requestData['star_rating'] ?? null;
        $description = $requestData['description'] ?? null;
        $profile_icon = $requestData['profile_icon'] ?? null;

        $data = Hotel::select(
            'id_hotel',
            'property_name',
            'star_rating',
            'description',
            'profile_icon',
        )->where(function ($query) use ($id_hotel, $id_hotel_business) {
            $id_hotel && $query->where('id_hotel', $id_hotel);
            $id_hotel_business && $query->where('id_hotel_business', $id_hotel_business);
        })->first();

        if (!$data) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $property_name && $data->property_name = $property_name;
        $star_rating && $data->star_rating = $star_rating;
        $description && $data->description = $description;

        if ($profile_icon) {
            try {
                $image_64 = $profile_icon; //your base64 encoded data

                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                // find substring fro replace here eg: data:image/png;base64,

                $image = str_replace($replace, '', $image_64);

                $image = str_replace(' ', '+', $image);
                $image = str_replace('svg+xml', 'svg', $image);

                $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                $image_path = 'hotel_profile_icon/' . $image_name;
                $image_path = str_replace('svg+xml', 'svg', $image_path);

                Storage::disk('public')->put($image_path, base64_decode($image));
                if ($data->profile_icon) Storage::disk('public')->delete($data->profile_icon);
                $data->profile_icon = $image_path;
                $data->save();
            } catch (\Throwable $th) {
                // throw $th;
            }
        }

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/business-setting-contact/show",
     *      operationId="showBusinessSettingContactHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Show hotel business setting contact",
     *      description="Returns hotel business setting contact data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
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
    public function showBusinessSettingContact(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business'
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        $data = Hotel::select(
            'id_hotel',
            'contact_name',
            'phone',
            'alternative_phone',
            'multiple_hotel',
        )->where(function ($query) use ($id_hotel, $id_hotel_business) {
            $id_hotel && $query->where('id_hotel', $id_hotel);
            $id_hotel_business && $query->where('id_hotel_business', $id_hotel_business);
        })->first();

        if (!$data) return ResultHelpers::errors('Data hotel not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/business-setting-contact/update",
     *      operationId="updateBusinessSettingContactHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Update hotel business setting contact",
     *      description="Returns hotel business setting contact data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.
                    <br> - multiple_hotel (1 = yes, 0 = no) default = 0.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="contact_name", type="string", example="Tiffany Watt Smith"),
     *              @OA\Property(property="phone", type="string", example="+123456789"),
     *              @OA\Property(property="alternative_phone", type="string", example="+123456789"),
     *              @OA\Property(property="multiple_hotel", type="number", example="0"),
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
    public function updateBusinessSettingContact(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business',
            'contact_name',
            'phone',
            'alternative_phone',
            'multiple_hotel',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $contact_name = $requestData['contact_name'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $alternative_phone = $requestData['alternative_phone'] ?? null;
        $multiple_hotel = $requestData['multiple_hotel'] ?? null;

        $data = Hotel::select(
            'id_hotel',
            'contact_name',
            'phone',
            'alternative_phone',
            'multiple_hotel',
        )->where(function ($query) use ($id_hotel, $id_hotel_business) {
            $id_hotel && $query->where('id_hotel', $id_hotel);
            $id_hotel_business && $query->where('id_hotel_business', $id_hotel_business);
        })->first();

        if (!$data) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $contact_name && $data->contact_name = $contact_name;
        $phone && $data->phone = $phone;
        $alternative_phone && $data->alternative_phone = $alternative_phone;
        $multiple_hotel !== null && $data->multiple_hotel = $multiple_hotel;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/business-setting-location/show",
     *      operationId="showBusinessSettingLocationHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Show hotel business setting location",
     *      description="Returns hotel business setting location data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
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
    public function showBusinessSettingLocation(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        $data = Hotel::select(
            'id_hotel',
            'street_address',
            'street_address2',
            'country',
            'city',
            'postcode',
        )->where(function ($query) use ($id_hotel, $id_hotel_business) {
            $id_hotel && $query->where('id_hotel', $id_hotel);
            $id_hotel_business && $query->where('id_hotel_business', $id_hotel_business);
        })->first();

        if (!$data) return ResultHelpers::errors('Data hotel not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-account-menu/business-setting-location/update",
     *      operationId="updateBusinessSettingLocationHotelAccountMenu",
     *      tags={"Hotel Account Menu"},
     *      summary="Update hotel business setting location",
     *      description="Returns hotel business setting location data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel is <b>required</b>.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel", type="int", example="1"),
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="street_address", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Mecca, Saudi Arabia"),
     *              @OA\Property(property="street_address2", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Mecca, Saudi Arabia"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="city", type="string", example="Al-Hawiyah"),
     *              @OA\Property(property="postcode", type="string", example="15121"),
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
    public function updateBusinessSettingLocation(Request $request)
    {
        $requestData = $request->only([
            'id_hotel',
            'id_hotel_business',
            'street_address',
            'street_address2',
            'country',
            'city',
            'postcode',
        ]);

        $id_hotel = $requestData['id_hotel'] ?? null;
        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $street_address = $requestData['street_address'] ?? null;
        $street_address2 = $requestData['street_address2'] ?? null;
        $country = $requestData['country'] ?? null;
        $city = $requestData['city'] ?? null;
        $postcode = $requestData['postcode'] ?? null;

        $data = Hotel::select(
            'id_hotel',
            'street_address',
            'street_address2',
            'country',
            'city',
            'postcode',
        )->where(function ($query) use ($id_hotel, $id_hotel_business) {
            $id_hotel && $query->where('id_hotel', $id_hotel);
            $id_hotel_business && $query->where('id_hotel_business', $id_hotel_business);
        })->first();

        if (!$data) return ResultHelpers::errors('Data hotel not found.', 400, false);

        $street_address && $data->street_address = $street_address;
        $street_address2 && $data->street_address2 = $street_address2;
        $country && $data->country = $country;
        $city && $data->city = $city;
        $postcode && $data->postcode = $postcode;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }
}
