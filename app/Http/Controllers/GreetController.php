<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class GreetController extends Controller
{
    /**
     * @OA\Post(
     *      path="/greet",
     *      operationId="greet",
     *      tags={"Greet"},
     *      summary="Store new project",
     *      description="Returns project data",
     *      @OA\RequestBody(
     *          description= "Provide auth credentials",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", format="string", format="int64"),
     *              @OA\Property(property="password", type="string")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Successful operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthenticated",
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden"
     *      )
     * )
     */
    public function greet(Request $request)
    {
        $requestData = $request->only([
            'email',
            'password',
        ]);
        return 'Hello '.$requestData['email'];
        // $project = Project::create($request->all());

        // return (new ProjectResource($project))
        //     ->response()
        //     ->setStatusCode(Response::HTTP_CREATED);
    }

}
