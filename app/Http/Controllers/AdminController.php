<?php

namespace App\Http\Controllers;

use App\Helpers\EmailTemplateHelpers;
use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

use PHPMailer\PHPMailer\PHPMailer;  
use PHPMailer\PHPMailer\Exception;

use App\Models\Admin;
use App\Models\AuthenticationToken;

class AdminController extends Controller
{
    
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin/store",
     *      operationId="storeAdmin",
     *      tags={"Administrator"},
     *      summary="Store new or update admin",
     *      description="Returns admin data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_admin object for create new data Administrator <b>or</b>
                    <br> - Fill in the id_admin object for update data Administrator
                    <br> - Empty object if you don't want to change data
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_admin", type="int", example="1"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="username", type="string", example="solikin"),
     *              @OA\Property(property="password", type="string", example="solikin"),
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
            'id_admin',
            'email',
            'username',
            'password',
            'soft_delete',
        ]);

        $id_admin = $requestData['id_admin'] ?? null;
        $email = $requestData['email'] ?? null;
        $username = $requestData['username'] ?? null;
        $password = $requestData['password'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_admin != null){
            $data = Admin::find($id_admin);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);
            if (!$username) return ResultHelpers::errors('Username must filled for new data.', 400, false);
            if (!$password) return ResultHelpers::errors('Password must filled for new data', 400, false);

            $usedData = Admin::where('email', $email)
                ->where('username', $username)
                ->first();

            if ($usedData) return ResultHelpers::errors('Email or Username is already in use.', 400, false);
            
            $data = new Admin();
        }

        $email && $data->email = $email;
        $username && $data->username = $username;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin/login",
     *      operationId="loginAdmin",
     *      tags={"Administrator"},
     *      summary="Store new or update admin",
     *      description="Returns admin data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email or username",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="useragent_info", type="string", example="UA123-iOS"),
     *              @OA\Property(property="device_info", type="string", example="iPhone XR"),
     *              @OA\Property(property="location_info", type="string", example="East Java, Indonesia"),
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
    public function login(Request $request)
    {
        $requestData = $request->only([
            'email',
            'password',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $email = $requestData['email'] ?? null;
        $password = $requestData['password'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        $data = Admin::where('email', $email)
            ->orWhere('username', $email)
            ->select([
                'id_admin as id',
                'username',
                'email',
                'password',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "admin-".$data->id;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $useragent_info && $auth_token->useragent_info = $useragent_info;
        $device_info && $auth_token->device_info = $device_info;
        $location_info && $auth_token->location_info = $location_info;
        $auth_token->online = 1;
        $auth_token->save();

        $data['token'] = $str_token;
        unset($data['password']);

        AuthenticationToken::where('user_auth', 'api')
            ->where('expired', '<=', $expired->copy()->subDays(3))
            ->forceDelete();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin/send-email",
     *      operationId="sendEmailAdmin",
     *      tags={"Administrator"},
     *      summary="Send Email admin",
     *      description="Returns admin data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email or username",
     *          required=false,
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
    public function sendEmail(Request $request) {
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions
 
        try {
            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host = env('MAIL_HOST');             
            $mail->SMTPAuth = true;
            $mail->Username = env('MAIL_USERNAME');   
            $mail->Password = env('MAIL_PASSWORD');       
            $mail->SMTPSecure = env('MAIL_ENCRYPTION');                  
            $mail->Port = env('MAIL_PORT');                          
 
            $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            $mail->addAddress('solikinikilos1@gmail.com');
            $mail->addCC('solikinikilos1@gmail.com');
            $mail->addBCC('solikinikilos1@gmail.com');
 
            $mail->isHTML(true);               
 
            $mail->Subject = 'GoforUmrah Mailer';

            
            $customerUrl =  env("CUSTOMER_URL");
            $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=admin&email=$email&code=$code_verification", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'verify');
            $mail->Body = "$emailTemplate";
 
            // $mail->AltBody = plain text version of email body;
 
            if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            else  return ResultHelpers::success('Email has been sent.', 200, true);
 
        } catch (Exception $e) {
            return ResultHelpers::errors($e, 400, false);
            return ResultHelpers::errors('Message could not be sent.', 400, false);
        }
    }
}
