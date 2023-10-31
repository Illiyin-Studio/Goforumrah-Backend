<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

use App\Models\BlogCategory;
use App\Models\Blog;
use App\Models\Newsletter;

class BlogController extends Controller
{


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/blog/show-all",
     *      operationId="showAllBlog",
     *      tags={"Blog"},
     *      summary="Show All blog",
     *      description="Returns All blog data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                <br> - status (0 = drafted blog), (1 = scheduled blog), (2 = published blog)
                <br> - remove or empty status parameter to show all blog",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="int", example="0"),
     *          )
     *      ),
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
    public function showAll(Request $request)
    {
        $requestData = $request->only(['status']);

        $status = $requestData['status'] ?? null;
        if (!$status) {
            $blog = Blog::get();
        } else {
            $blog = Blog::where('status', $status)->get();
        }

        return ResultHelpers::success($blog, 200, false);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/blog/store",
     *      operationId="storeBlog",
     *      tags={"Blog"},
     *      summary="Store new or update blog",
     *      description="Returns blog data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_blog object for create new data Blog <b>or</b>
                    <br> - Fill in the id_blog object for update data Blog
                    <br> - Empty object if you don't want to change data
                    <br> - id_blog_category is get from Blog Category <b>(required for new data)</b>
                    <br> - title_icon must be base64 string
                    <br> - status (0 = drafted blog), (1 = scheduled blog), (2 = published blog) <b>(required for new data)</b>
                    <br> - featured (0 = normal blog, 1 = featured blog)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_blog", type="int", example="1"),
     *              @OA\Property(property="id_blog_category", type="int", example="1"),
     *              @OA\Property(property="title", type="string", example="Three Festivals to Experience in Saudi Arabia"),
     *              @OA\Property(property="title_icon", type="string", example="base_64string"),
     *              @OA\Property(property="datetime", type="string", example="2023-03-10 13:52"),
     *              @OA\Property(property="status", type="int", example="2"),
     *              @OA\Property(property="content", type="string", example="With a long history that goes back thousands of years, the Kingdom of Saudi Arabia is home to a number of cultural festivals that date back centuries. Many visitors will want to plan a visit around one of these event. Here are three that stand out."),
     *              @OA\Property(property="featured", type="int", example="1"),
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
            'id_blog',
            'id_blog_category',
            'title',
            'title_icon',
            'datetime',
            'status',
            'content',
            'featured',
            'soft_delete',
        ]);

        $id_blog = $requestData['id_blog'] ?? null;
        $id_blog_category = $requestData['id_blog_category'] ?? null;
        $title = $requestData['title'] ?? null;
        $title_icon = $requestData['title_icon'] ?? null;
        $datetime = $requestData['datetime'] ?? null;
        $status = $requestData['status'] ?? null;
        $content = $requestData['content'] ?? null;
        $featured = $requestData['featured'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_blog != null) {
            $data = Blog::find($id_blog);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            if (!$title) return ResultHelpers::errors('Title is required.', 400, false);
            if (!$id_blog_category) return ResultHelpers::errors('Title is required.', 400, false);

            $data = Blog::where('title', $title)
                ->where('id_blog_category', $id_blog_category)
                ->first();

            if (!$data) $data = new Blog();
            $data->soft_delete = 0;
        }

        if ($id_blog_category != null) {
            $blog_category = BlogCategory::find($id_blog_category);
            if (!$blog_category) return ResultHelpers::errors('Data Blog Category not found.', 400, false);

            $data->id_blog_category = $id_blog_category;
        }

        if ($datetime) $datetime = Carbon::parse($datetime)->format('Y-m-d h:i');
        else $datetime = Carbon::now()->format('Y-m-d h:i');

        $title && $data->title = $title;
        $datetime && $data->datetime = $datetime;
        $content && $data->content = $content;
        $featured && $data->featured = $featured;
        $status && $data->status = $status;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        if ($title_icon != null) {
            try {
                if ($data->title_icon) Storage::disk('public')->delete($data->title_icon);
                $image_64 = $title_icon; //your base64 encoded data

                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                // find substring fro replace here eg: data:image/png;base64,

                $image = str_replace($replace, '', $image_64);

                $image = str_replace(' ', '+', $image);

                $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                $image_path = 'blog/' . $image_name;

                Storage::disk('public')->put($image_path, base64_decode($image));
                $data->title_icon = $image_path;
            } catch (\Throwable $th) {
                // throw $th;
            }
        }

        $data->save();

        $newsletter = Newsletter::where('id_blog', $data->id_blog)
            ->first();

        if ($newsletter == null) {
            $newsletter = new Newsletter();
            $newsletter->id_blog = $data->id_blog;
            $newsletter->save();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/blog/show",
     *      operationId="showBlog",
     *      tags={"Blog"},
     *      summary="Show blog",
     *      description="Returns blog data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used
                <br> - id_blog for only retrieve 1 data blog
                <br> - id_blog_category for retrieve by category blog
                <br> - search for retrieve by search
                <br> - featured (1 = featured blog)
                <br> - limit is for set limit retrive data (fill with -1 for unlimit retrieve)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_blog", type="int", example="null"),
     *              @OA\Property(property="id_blog_category", type="int", example="1"),
     *              @OA\Property(property="search", type="string", example="a"),
     *              @OA\Property(property="featured", type="int", example="1"),
     *              @OA\Property(property="limit", type="int", example="8"),
     *          )
     *      ),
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
        $requestData = $request->only([
            'id_blog',
            'id_blog_category',
            'search',
            'featured',
            'limit',
        ]);

        $id_blog = $requestData['id_blog'] ?? null;
        $id_blog_category = $requestData['id_blog_category'] ?? null;
        $search = $requestData['search'] ?? null;
        $featured = $requestData['featured'] ?? null;
        $limit = $requestData['limit'] ?? null;

        if ($id_blog) {
            $data = Blog::find($id_blog);
            if ($data->title_icon) {
                $url_photo = Storage::disk('public')->url($data->title_icon);
                $data['title_icon'] = $url_photo;
            }
        } else {
            if ($id_blog_category) {
                $blog_category = BlogCategory::find($id_blog_category);
                if (!$blog_category) return ResultHelpers::errors('Data Blog Category not found.', 400, false);
            }

            $data = Blog::where(function ($query) use ($id_blog_category, $featured) {
                $id_blog_category && $query->where('id_blog_category', $id_blog_category);
                $featured != null && $query->where('featured', $featured);
            })
                ->where(function ($query) use ($search) {
                    $search && $query->where('title', 'LIKE', '%' . $search . '%');
                })
                ->where('soft_delete', 0)
                ->limit($limit)
                ->get();

            foreach ($data as $key => $value) {
                if ($value->title_icon) {
                    $url_photo = Storage::disk('public')->url($value->title_icon);
                    $value['title_icon'] = $url_photo;
                }
            }
        }

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/blog/schedule",
     *      operationId="scheduleBlog",
     *      tags={"Blog"},
     *      summary="Schedule blog",
     *      description="Returns status",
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

    public function schedule(Request $request)
    {

        $token = $request->header('token') ?? null;

        if ($token !== 'EByfJwWyFgN3WzeA' && $token === null) {
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenNotFound";
            $res['detail'] = "Authorization Token not found";

            return response($res, 401);
        }

        if ($token == 'EByfJwWyFgN3WzeA') {
            $blog = Blog::where('status', 1)->get();
            if (count($blog) == 0) return;

            if ($blog) {
                foreach ($blog as $item) {
                    $datetime = Carbon::parse($item->datetime);
                    $currentTime = Carbon::now();

                    if (
                        $datetime->format('Y-m-d H:i') <= $currentTime->format('Y-m-d H:i')
                    ) {
                        $item->status = 2;
                        $item->save();
                    }
                }
            }


            return response()->json([
                'status_code' => 200,
                'success' => true,
                'message' => 'success get and update blog data schedule'
            ]);
        }
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\post(
     *      path="/blog/update-status",
     *      operationId="updateStatusBlog",
     *      tags={"Blog"},
     *      summary="update status for blog",
     *      description="Returns data blog",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_blog</b> required
               <br> - status (0 = drafted blog), (1 = scheduled blog), <br>
               (2 = published blog) <b>(required for update status)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_blog", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="2"),
     *          )
     *      ),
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
    public function updateStatus(Request $request)
    {
        $requestData = $request->only([
            'id_blog',
            'status'
        ]);

        $id_blog = $requestData['id_blog'] ?? null;
        $status = $requestData['status'] ?? null;

        if (!$id_blog) return ResultHelpers::errors('id_blog required', 400, false);
        if ($status === null) return ResultHelpers::errors('status is required', 400, false);

        if ($status > 2) return ResultHelpers::errors('status parameter must be 0/1/2', 400, false);

        $blog = Blog::find($id_blog);
        if (!$blog) return ResultHelpers::errors('blog not found', 400, false);
        $blog->status = $status;

        $blog->save();

        return ResultHelpers::success($blog, 200, true);
    }
}
