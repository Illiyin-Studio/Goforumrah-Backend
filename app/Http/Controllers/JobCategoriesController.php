<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\JobCategoriesModel;
use Illuminate\Http\Request;

class JobCategoriesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * @OA\Get(
     *      path="/job-categories/show-all",
     *      operationId="showAllJobCategories",
     *      tags={"Job Categories"},
     *      summary="Show All Job categories data",
     *      description="Returns Job categories Data",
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
        $jobCategories = JobCategoriesModel::where('soft_delete', 0)->get();
        return ResultHelpers::success($jobCategories, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/job-categories/store",
     *      operationId="storeJobCategory",
     *      tags={"Job Categories"},
     *      summary="Store new or update job categories",
     *      description="Returns job categories data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_job object for create new data Job Category <b>or</b>
                    <br> - Fill in the id_category object for update data Job Category
                    <br> - Empty object if you don't want to change data
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_category", type="int", example="1"),
     *              @OA\Property(property="name", type="string", example="Travel Tips"),
     *              @OA\Property(property="soft_delete", type="int", example="0"),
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

    public function store(Request $request)
    {

        $requestData = $request->only([
            'id_category',
            'name',
            'soft_delete'
        ]);

        $id_category = $requestData['id_category'] ?? null;
        $name = $requestData['name'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_category != null) {
            $data = JobCategoriesModel::find($id_category);
            if (!$data) return ResultHelpers::errors('Job Category data Not found', 400, false);
        } else {
            $data = JobCategoriesModel::where('name', $name)->first();

            if (!$data) $data = new JobCategoriesModel();
            $data->soft_delete = 0;
        }

        $name && $data->name = $name;
        $soft_delete != null && $data->$soft_delete = $soft_delete;

        $data->save();
        return ResultHelpers::success($data, 200, true);
    }
}
