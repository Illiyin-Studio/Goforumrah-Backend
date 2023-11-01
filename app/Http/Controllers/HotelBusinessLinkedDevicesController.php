<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\HotelBusiness;
use App\Models\AuthenticationToken;

class HotelBusinessLinkedDevicesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business/linked-devices/show",
     *      operationId="showHotelBusinessLinkedDevices",
     *      tags={"Hotel Business Linked Devices"},
     *      summary="Show linked devices of hotel business",
     *      description="Returns linked devices hotel business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_business is <b>required</b>
     *              <br> - Online (0: Offline, 1: Online)",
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_business',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        if (!$id_hotel_business) return ResultHelpers::errors('ID Hotel Business is required.', 400, false);
        $hotel_business = HotelBusiness::find($id_hotel_business);
        if (!$hotel_business) return ResultHelpers::errors('Hotel Business not found.', 400, false);

        // $duplicateIds = AuthenticationToken::where('user_auth', 'hotelbusiness-'.$id_hotel_business)
        //     ->where('useragent_info', '!=', null)
        //     ->groupBy('useragent_info')
        //     ->distinct('useragent_info')
        //     ->orderBy('id_authentication_token', 'DESC')
        //     ->pluck("id_authentication_token");

        // AuthenticationToken::where('user_auth', 'hotelbusiness-'.$id_hotel_business)
        //     ->whereNotIn('id_authentication_token', $duplicateIds)
        //     ->forceDelete();

        $data = AuthenticationToken::where('authentication_token.user_auth', 'hotelbusiness-'.$id_hotel_business)
            ->select([
                'authentication_token.id_authentication_token',
                'authentication_token.useragent_info',
                'authentication_token.device_info',
                'authentication_token.location_info',
                'authentication_token.online',
                'authentication_token.updated_at as datetime',
            ])
            ->orderBy('authentication_token.id_authentication_token', 'DESC')
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business/linked-devices/status-online",
     *      operationId="statusOnlineHotelBusinessLinkedDevices",
     *      tags={"Hotel Business Linked Devices"},
     *      summary="Change status to online linked devices of hotel business",
     *      description="Returns status linked devices hotel business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - useragent_info & id_hotel_business is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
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
    public function statusOnline(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_business',
            'useragent_info',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;

        $auth_token = AuthenticationToken::where('user_auth', 'hotelbusiness-'.$id_hotel_business)
            ->where('useragent_info', $useragent_info)
            ->first();

        if (!$auth_token) return ResultHelpers::errors('The device is not linked to this account.', 400, false);
        $auth_token->online = 1;
        $auth_token->save();

        return ResultHelpers::success('The device status successfully changed to online.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business/linked-devices/status-offline",
     *      operationId="statusOfflineHotelBusinessLinkedDevices",
     *      tags={"Hotel Business Linked Devices"},
     *      summary="Change status to offline linked devices of hotel business",
     *      description="Returns status linked devices hotel business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - useragent_info & id_hotel_business is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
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
    public function statusOffline(Request $request)
    {
        $requestData = $request->only([
            'id_hotel_business',
            'useragent_info',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;

        $auth_token = AuthenticationToken::where('user_auth', 'hotelbusiness-'.$id_hotel_business)
            ->where('useragent_info', $useragent_info)
            ->first();

        if (!$auth_token) return ResultHelpers::errors('The device is not linked to this account.', 400, false);
        $auth_token->online = 0;
        $auth_token->save();

        return ResultHelpers::success('The device status successfully changed to offline.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business/linked-devices/logout",
     *      operationId="logoutHotelBusinessLinkedDevices",
     *      tags={"Hotel Business Linked Devices"},
     *      summary="Logout linked devices of hotel business",
     *      description="Returns linked devices hotel business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_authentication_token is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_authentication_token", type="int", example="1"),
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
    public function logout(Request $request)
    {
        $requestData = $request->only([
            'id_authentication_token',
        ]);

        $id_authentication_token = $requestData['id_authentication_token'] ?? null;

        if (!$id_authentication_token) return ResultHelpers::errors('ID Authentication Token is required.', 400, false);
        AuthenticationToken::find($id_authentication_token)
            ->forceDelete();

        return ResultHelpers::success('The device is successfully logged out.', 200, true);
    }
}
