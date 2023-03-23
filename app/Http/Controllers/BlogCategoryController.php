<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;

use App\Models\BlogCategory;

class BlogCategoryController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/blog-category/store",
     *      operationId="storeBlogCategory",
     *      tags={"Blog Category"},
     *      summary="Store new or update blog category",
     *      description="Returns blog category data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_blog_category object for create new data Blog Category <b>or</b>
                    <br> - Fill in the id_blog_category object for update data Blog Category
                    <br> - Empty object if you don't want to change data
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_blog_category", type="int", example="1"),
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
            'id_blog_category',
            'name',
            'soft_delete',
        ]);

        $id_blog_category = $requestData['id_blog_category'] ?? null;
        $name = $requestData['name'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_blog_category != null){
            $data = BlogCategory::find($id_blog_category);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            $data = BlogCategory::where('name', $name)
                ->first();
            
            if (!$data) $data = new BlogCategory();
            $data->soft_delete = 0;
        }

        $name && $data->name = $name;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/blog-category/show",
     *      operationId="showBlogCategory",
     *      tags={"Blog Category"},
     *      summary="Show blog category",
     *      description="Returns blog category data",
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
        $data = BlogCategory::where('soft_delete', 0)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
