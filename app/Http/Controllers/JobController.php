<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\JobCategoriesModel;
use App\Models\JobDescriptionsModel;
use App\Models\JobModel;
use Illuminate\Http\Request;

class JobController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/job/show-all",
     *      operationId="showAllJob",
     *      tags={"Job"},
     *      summary="Show All Job data",
     *      description="Returns Job Data",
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
        $job = JobModel::with('category', 'descriptions')->get();
        return ResultHelpers::success($job, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/job/show",
     *      operationId="showJob",
     *      tags={"Job"},
     *      summary="show job",
     *      description="Returns job data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_job", type="int", example="1")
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
            'id_job'
        ]);

        $id_job = $request['id_job'] ?? null;
        if (!$id_job) return ResultHelpers::errors('please fill the id_job', 400, false);

        $job = JobModel::find($id_job);
        if (!$job) return ResultHelpers::errors('Job Not Found', 400, false);
        $job = $job::with('category', 'descriptions')->first();
        return ResultHelpers::success($job, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/job/store",
     *      operationId="storeJob",
     *      tags={"Job"},
     *      summary="Store new or update Job",
     *      description="Returns Job data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_job object for creating new Job data <b>or</b><br> - Fill in the id_job object for updating Job data<br> - Empty object if you don't want to change data<br> - id_job_category is obtained from Job Category <b>(required for new data)</b><br> - column (1 = one column description, 2 = two column description)<br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_job", type="int", example="1"),
     *              @OA\Property(property="name", type="string", example="example name job"),
     *              @OA\Property(property="id_job_category", type="int", example="1"),
     *              @OA\Property(property="location", type="string", example="example location"),
     *              @OA\Property(
     *                  property="description",
     *                  type="array",
     *                  example={
     *                      {"title": "title1", "description": "desc1", "column" : "2"},
     *                      {"title": "title2", "description": "desc2", "column" : "2"},
     *                  },
     *                  @OA\Items(
     *                      @OA\Property(property="title", type="int", example="example title"),
     *                      @OA\Property(property="description", type="string", example="example description")
     *                  )
     *              ),
     *              @OA\Property(property="soft_delete", type="int", example="0")
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized"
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
            'id_job',
            'name',
            'location',
            'column',
            'description',
            'id_job_category',
            'soft_delete',
        ]);

        $id_job = $requestData['id_job'] ?? null;
        $name = $requestData['name'] ?? null;
        $location = $requestData['location'] ?? null;
        $id_job_category = $requestData['id_job_category'] ?? null;
        $description = $requestData['description'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_job != null) {
            $data = JobModel::find($id_job);
            if (!$data) return ResultHelpers::errors('Job Not found', 400, false);
        } else {
            if (count($description) == 0) return ResultHelpers::errors('description is required', 400, false);
            if (!$name) return ResultHelpers::errors('name is required.', 400, false);
            if (!$id_job_category) return ResultHelpers::errors('job category is required.', 400, false);

            $data = new JobModel();
            $data->soft_delete = 0;
        }

        if ($id_job_category != null) {
            $job_category = JobCategoriesModel::find($id_job_category);
            if (!$job_category) return ResultHelpers::errors('category not found', 400, false);

            $data->id_job_category = $job_category->id_category;
        }

        $name && $data->name = $name;
        $location && $data->location = $location;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        JobDescriptionsModel::where('id_job', $data->id_job)->forceDelete();
        foreach ($description as $item) {
            $jobDescription = new JobDescriptionsModel();
            $jobDescription->title = $item['title'];
            $jobDescription->description = $item['description'];
            $jobDescription->column = $item['column'];
            $jobDescription->id_job = $data->id_job;
            $jobDescription->save();
        }
        $data = $data::where('id_job', $data->id_job)->with('category', 'descriptions')->first();
        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/job/search",
     *      operationId="searchJob",
     *      tags={"Job"},
     *      summary="Search job",
     *      description="Returns job data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - name is required ",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="name", type="string", example="hello")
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

    public function search(Request $request)
    {
        $requestData = $request->only([
            'name'
        ]);

        $name = $requestData['name'] ?? null;
        if (!$name) return ResultHelpers::errors('field name required', 400, false);
        $jobs = JobModel::where('name', 'LIKE', '%' . $name . '%')
            ->with('category')
            ->get();

        if (!$jobs) return ResultHelpers::errors('Job Not Found', 400, false);
        return ResultHelpers::success($jobs, 200, true);
    }
}
