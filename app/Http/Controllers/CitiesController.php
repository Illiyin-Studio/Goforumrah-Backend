<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Helpers\ResultHelpers;

class CitiesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/cities/autocomplete",
     *      operationId="autocompleteCities",
     *      tags={"Cities"},
     *      summary="Show cities autocomplete",
     *      description="Returns cities autocomplete data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - search is <b>required</b>
                    <br> - default limit is 5",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="string", example="Denpasar"),
     *              @OA\Property(property="limit", type="int", example="3"),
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
    public function autocomplete(Request $request) {
        $requestData = $request->only([
            'search',
            'limit',
        ]);

        $search = $requestData['search'] ?? null;
        $limit = $requestData['limit'] ?? 5;

        $response = Http::withHeaders([
            'X-Api-Key' => 'bfI4cUS5rhY0spf2wpSY1g==Eqzn3PODD6I4qwb5',
        ])->get('https://api.api-ninjas.com/v1/city', [
            'name' => $search,
            'limit' => $limit,
        ]);

        $data = json_decode($response);

        return ResultHelpers::success($data, 200, true);
    } 
}
