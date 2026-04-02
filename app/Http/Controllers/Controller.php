<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 * version="1.0.0",
 * title="Laravel OpenApi Documentation",
 * description="L5 Swagger OpenApi description",
 * @OA\Contact(
 * email="hello@illiyin.studio"
 * ),
 * )
 *
 * @OA\Server(
 * url=L5_SWAGGER_CONST_HOST,
 * description="API Server"
 * )
 * * -- TAMBAHKAN KODE DI BAWAH INI --
 * @OA\SecurityScheme(
 * type="http",
 * description="Gunakan token hasil login admin di sini",
 * name="Token Based Backup",
 * in="header",
 * scheme="bearer",
 * bearerFormat="JWT",
 * securityScheme="bearerAuth",
 * )
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}
