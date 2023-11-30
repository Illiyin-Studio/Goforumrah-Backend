<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\AdminNotifications;
use Illuminate\Http\Request;

class adminNotificationsController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-notifications/show-all",
     *      operationId="adminNotificationsShowAll",
     *      tags={"Admin Notifications"},
     *      summary="Show admin notifications data",
     *       description="<b>Note:</b><br>
                - status :  (1 = unread, 2 = readed )",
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

    public function showAll()
    {
        $notif = AdminNotifications::where('admin_notifications.soft_delete', 0)
            ->leftJoin('email', 'admin_notifications.id_email', '=', 'email.id_email')
            ->select([
                'admin_notifications.id_admin_notifications',
                'admin_notifications.created_at',
                'admin_notifications.status',
                'email.id_email',
                'email.email_address',
            ])->get();

        return ResultHelpers::success($notif, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-notifications/mark-as-read",
     *      operationId="adminNotificationsMarkRead",
     *      tags={"Admin Notifications"},
     *      summary="admin Notifications mark as read",
     *      description="Returns status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_admin_notifications",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_admin_notifications", type="int", example="1"),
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

    public function markAsRead(Request $request)
    {

        $requestData = $request->only([
            'id_admin_notifications'
        ]);

        $id_admin_notifications = $requestData['id_admin_notifications'] ?? null;

        if (!$id_admin_notifications) return ResultHelpers::errors('id_admin_notificatinos is required', 400, false);

        $adminNotif = AdminNotifications::find($id_admin_notifications);
        if (!$adminNotif)  return ResultHelpers::errors('admin notifications not found', 400, false);

        $adminNotif->status = 2;
        $adminNotif->save();

        return ResultHelpers::success($adminNotif, 200, true);
    }
}
