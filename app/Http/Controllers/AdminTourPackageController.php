<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AdminTourPackageController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-tour-package/show-all",
     *      operationId="adminTourPackageShowAll",
     *      tags={"Admin Tour Package"},
     *      summary="Tour Package show all tour package booking with filter",
     *          description="<b>Note:</b><br>
                 - filter :  (1 = unread (inbox), 2 = readed (Delivered), 3 = draft, 4 = sent) <br>
                 - status : <br>
                 ",
     *          required=true,
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="filter", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
     *              @OA\Property(property="search", type="string", example="Package"),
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
}
