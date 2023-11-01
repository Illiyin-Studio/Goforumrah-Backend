<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\CarBusiness;
use App\Models\AuthenticationToken;

class CarBusinessLinkedDevicesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/linked-devices/show",
     *      operationId="showCarBusinessLinkedDevices",
     *      tags={"Car Business Linked Devices"},
     *      summary="Show linked devices of car business",
     *      description="Returns linked devices car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
     *              <br> - Online (0: Offline, 1: Online)",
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID car Business is required.', 400, false);
        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('car Business not found.', 400, false);

        // $duplicateIds = AuthenticationToken::where('user_auth', 'carbusiness-'.$id_car_business)
        //     ->where('useragent_info', '!=', null)
        //     ->groupBy('useragent_info')
        //     ->distinct('useragent_info')
        //     ->orderBy('id_authentication_token', 'DESC')
        //     ->pluck("id_authentication_token");

        // AuthenticationToken::where('user_auth', 'carbusiness-'.$id_car_business)
        //     ->whereNotIn('id_authentication_token', $duplicateIds)
        //     ->forceDelete();

        $data = AuthenticationToken::where('authentication_token.user_auth', 'carbusiness-'.$id_car_business)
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
     *      path="/car-business/linked-devices/status-online",
     *      operationId="statusOnlineCarBusinessLinkedDevices",
     *      tags={"Car Business Linked Devices"},
     *      summary="Change status to online linked devices of car business",
     *      description="Returns status linked devices car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - useragent_info & id_car_business is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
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
            'id_car_business',
            'useragent_info',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;

        $auth_token = AuthenticationToken::where('user_auth', 'carbusiness-'.$id_car_business)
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
     *      path="/car-business/linked-devices/status-offline",
     *      operationId="statusOfflineCarBusinessLinkedDevices",
     *      tags={"Car Business Linked Devices"},
     *      summary="Change status to offline linked devices of car business",
     *      description="Returns status linked devices car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - useragent_info & id_car_business is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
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
            'id_car_business',
            'useragent_info',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;

        $auth_token = AuthenticationToken::where('user_auth', 'carbusiness-'.$id_car_business)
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
     *      path="/car-business/linked-devices/logout",
     *      operationId="logoutCarBusinessLinkedDevices",
     *      tags={"Car Business Linked Devices"},
     *      summary="Logout linked devices of car business",
     *      description="Returns linked devices car business data",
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
