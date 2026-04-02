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

        // Simpan email dan username jika ada inputnya
        if ($email) $data->email = $email;
        if ($username) $data->username = $username;

        // Proses password: Hanya di-hash jika ada password baru yang diinput
        if ($password) {
            $data->password = Hash::make($password);
        }

        // Simpan status soft_delete jika tidak null
        if ($soft_delete !== null) {
            $data->soft_delete = $soft_delete;
        }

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
    $emailInput = $request->input('email');
    $password = $request->input('password');

    $data = Admin::where(function($query) use ($emailInput) {
            $query->where('email', $emailInput)
                  ->orWhere('username', $emailInput);
        })
        ->where('soft_delete', 0) 
        ->select([
            'id_admin as id',
            'username',
            'email',
            'password',
        ])
        ->first();

    if (!$data) {
        return ResultHelpers::errors('Akun tidak ditemukan atau tidak aktif.', 404, false);
    }

    if (!Hash::check($password, $data->password)) {
        return ResultHelpers::errors('Password yang Anda masukkan salah.', 401, false);
    }

    $str_token = Str::random(100);
    $expired = Carbon::now()->endOfDay();

    $auth_token = new AuthenticationToken();
    $auth_token->user_auth = "admin-" . $data->id;
    $auth_token->token = $str_token;
    $auth_token->expired = $expired;
    
    $auth_token->useragent_info = $request->input('useragent_info');
    $auth_token->device_info = $request->input('device_info');
    $auth_token->location_info = $request->input('location_info');
    
    $auth_token->online = 1;
    $auth_token->save();

    $result = $data->toArray();
    $result['token'] = $str_token;
    unset($result['password']); 

    AuthenticationToken::where('user_auth', "admin-" . $data->id)
        ->where('expired', '<', Carbon::now())
        ->delete();

    return ResultHelpers::success($result, 200, true);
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
        public function sendEmail(Request $request)
    {
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);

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

            // ✅ ambil email dari request
            $email = $request->input('email');
            if (!$email) {
                return ResultHelpers::errors('Email is required.', 400, false);
            }

            // ✅ pastikan admin ada
            $admin = Admin::where('email', $email)->first();
            if (!$admin) {
                return ResultHelpers::errors('Admin not found.', 404, false);
            }

            $mail->addAddress($email);
            $mail->addCC($email);
            $mail->addBCC($email);
        
            $mail->isHTML(true);               
            $mail->Subject = 'GoforUmrah Mailer';

            // ✅ generate verification code
            $code_verification = Str::random(40);

            // ✅ SIMPAN KE DATABASE (INI YANG HILANG)
            $admin->verification_code = $code_verification;
            $admin->email_verified_at = null;
            $admin->save();

            // ✅ URL verify (PASTIKAN KE API, BUKAN PAGE FE)
            $appUrl = env("APP_URL");

            $emailTemplate = EmailTemplateHelpers::EmailVerify(
                "$appUrl/api/admin/verify?email=$email&code=$code_verification",
                'Activate your account',
                'Before you sign in, need to verify your identity. Click the button below.',
                'verify'
            );

            $mail->Body = $emailTemplate;
        
            if (!$mail->send()) {
                return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            }

            return ResultHelpers::success('Email has been sent.', 200, true);
        
        } catch (Exception $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }

    public function verifyAdmin(Request $request)
    {
        $email = $request->query('email');
        $code  = $request->query('code');

        if (!$email || !$code) {
            return ResultHelpers::errors('Invalid verification data.', 400, false);
        }

        $admin = Admin::where('email', $email)
            ->where('verification_code', $code)
            ->first();

        if (!$admin) {
            return ResultHelpers::errors('Verification link invalid or expired.', 400, false);
        }

        $admin->email_verified_at = now();
        $admin->verification_code = null;
        $admin->save();

        return ResultHelpers::success('Admin account verified.', 200, true);
    }
}
