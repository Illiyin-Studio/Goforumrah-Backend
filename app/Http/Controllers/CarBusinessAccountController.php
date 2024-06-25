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

use App\Models\CarBusiness;
use App\Models\AuthenticationToken;
use Illuminate\Support\Facades\Storage;

class CarBusinessAccountController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/store",
     *      operationId="storeCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Store new or update car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_car_business object for create new data Car Business <b>or</b>
                    <br> - Fill in the id_car_business object for update data Car Business
                    <br> - Empty object if you don't want to change data
                    <br> - status (0 = need verification, 1 = verified)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="firstname", type="string", example="solikin"),
     *              @OA\Property(property="lastname", type="string", example="solikin"),
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="status", type="string", example=null),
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
            'id_car_business',
            'email',
            'firstname',
            'lastname',
            'phone',
            'password',
            'status',
            'soft_delete',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $email = $requestData['email'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_car_business != null) {
            $data = CarBusiness::find($id_car_business);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);
            if (!$firstname) return ResultHelpers::errors('Firstname must filled for new data.', 400, false);
            if (!$lastname) return ResultHelpers::errors('Lastname must filled for new data.', 400, false);
            if (!$phone) return ResultHelpers::errors('Phone number must filled for new data', 400, false);
            if (!$password) return ResultHelpers::errors('Password must filled for new data', 400, false);

            $usedData = CarBusiness::where('email', $email)
                ->first();

            if ($usedData) return ResultHelpers::errors('Email or Username is already in use.', 400, false);

            $data = new CarBusiness();
        }

        $email && $data->email = $email;
        $firstname && $data->firstname = $firstname;
        $lastname && $data->lastname = $lastname;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $phone && $data->phone = $phone;
        $status && $data->status = $status;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->save();

        if ($data->status == 0) {
            $email_code = Str::random(25);
            $data->email_code = $email_code;
            $data->save();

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
                $mail->addAddress($email);
                $mail->addCC($email);
                $mail->addBCC($email);

                $mail->isHTML(true);

                $mail->Subject = 'GoforUmrah Mailer';

                $customerUrl =  env("CUSTOMER_URL");
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=car-business&email=$email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'Verify Account');
                $mail->Body = "$emailTemplate";
                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  return ResultHelpers::success('Email has been sent.', 200, true);
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/store-v2",
     *      operationId="storeCarBusinessV2",
     *      tags={"Car Business Account"},
     *      summary="Store new or update car business with profile icon",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_car_business object for create new data Car Business <b>or</b>
                    <br> - Fill in the id_car_business object for update data Car Business
                    <br> - Empty object if you don't want to change data
                    <br> - status (0 = need verification, 1 = verified)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="firstname", type="string", example="solikin"),
     *              @OA\Property(property="lastname", type="string", example="solikin"),
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="status", type="string", example=null),
     *              @OA\Property(property="soft_delete", type="int", example="0"),
     *              @OA\Property(property="profile_photo", type="string", example="photo3_base64"),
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
    public function storeV2(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'email',
            'firstname',
            'lastname',
            'phone',
            'password',
            'status',
            'profile_photo',
            'soft_delete',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $email = $requestData['email'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;
        $profile_photo = $requestData['profile_photo'] ?? null;

        if ($id_car_business != null) {
            $data = CarBusiness::find($id_car_business);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);
            if (!$firstname) return ResultHelpers::errors('Firstname must filled for new data.', 400, false);
            if (!$lastname) return ResultHelpers::errors('Lastname must filled for new data.', 400, false);
            if (!$phone) return ResultHelpers::errors('Phone number must filled for new data', 400, false);
            if (!$password) return ResultHelpers::errors('Password must filled for new data', 400, false);

            $usedData = CarBusiness::where('email', $email)
                ->first();

            if ($usedData) return ResultHelpers::errors('Email or Username is already in use.', 400, false);

            $data = new CarBusiness();
        }

        if ($profile_photo) {
            if ($data->profile_photo) Storage::disk('public')->delete($data->profile_photo);
            $image_64 = $profile_photo; //your base64 encoded data

            $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

            $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

            // find substring fro replace here eg: data:image/png;base64,

            $image = str_replace($replace, '', $image_64);

            $image = str_replace(' ', '+', $image);
            $image = str_replace('svg+xml', 'svg', $image);

            $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
            $image_path = 'car_business/account' . $image_name;
            $image_path = str_replace('svg+xml', 'svg', $image_path);

            Storage::disk('public')->put($image_path, base64_decode($image));
            $profile_photo && $data->profile_photo = $image_path;
        }

        $email && $data->email = $email;
        $firstname && $data->firstname = $firstname;
        $lastname && $data->lastname = $lastname;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $phone && $data->phone = $phone;
        $status && $data->status = $status;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->save();

        if ($data->status == 0) {
            $email_code = Str::random(25);
            $data->email_code = $email_code;
            $data->save();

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
                $mail->addAddress($email);
                $mail->addCC($email);
                $mail->addBCC($email);

                $mail->isHTML(true);

                $mail->Subject = 'GoforUmrah Mailer';

                $customerUrl =  env("CUSTOMER_URL");
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=car-business&email=$email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'Verify Account');
                $mail->Body = "$emailTemplate";
                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  return ResultHelpers::success('Email has been sent.', 200, true);
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/show",
     *      operationId="showCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Show car business with profile icon",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_car_business object for retrieve all data Car Business",
     *          required=false,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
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
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        if ($id_car_business) {
            $data = CarBusiness::select(
                'id_car_business',
                'email',
                'firstname',
                'lastname',
                'phone',
                'profile_photo',
            )->find($id_car_business);
            if (!$data) return ResultHelpers::success('Data CarBusiness not found.', 200, true);
        } else {
            $data = CarBusiness::select([
                'id_car_business',
                'email',
                'firstname',
                'lastname',
                'phone',
                'profile_photo',
            ])->where('soft_delete', 0)
                ->get();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/login",
     *      operationId="loginCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Login of car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email is <b>required</b>
                    <br> - password is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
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

        $data = CarBusiness::where('email', $email)
            ->select([
                'id_car_business as id',
                'email',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        if ($data->status == 0) return ResultHelpers::errors('Account has not been verified.', 400, false);

        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "carbusiness-" . $data->id;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $useragent_info && $auth_token->useragent_info = $useragent_info;
        $device_info && $auth_token->device_info = $device_info;
        $location_info && $auth_token->location_info = $location_info;
        $auth_token->online = 1;
        $auth_token->save();

        $data['token'] = $str_token;
        unset($data['password']);
        unset($data['status']);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/email-verification/resend",
     *      operationId="emailVerificationResendCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Resend email verification car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email or username to resend email code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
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
    public function emailVerificationResend(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = CarBusiness::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->status == 0) {
            if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
                $email_code = Str::random(25);
                $data->email_code = $email_code;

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
                    $mail->addAddress($data->email);
                    $mail->addCC($data->email);
                    $mail->addBCC($data->email);

                    $mail->isHTML(true);

                    $mail->Subject = 'GoforUmrah Mailer';

                    $customerUrl =  env("CUSTOMER_URL");
                    $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=car-business&email=$data->email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'Verify Account');
                    $mail->Body = "$emailTemplate";

                    // $mail->AltBody = plain text version of email body;

                    if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                    else {
                        $data->save();
                        return ResultHelpers::success('Email has been sent.', 200, true);
                    }
                } catch (Exception $e) {
                    return ResultHelpers::errors('Message could not be sent.', 400, false);
                }
            } else {
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
            }
        } else {
            return ResultHelpers::errors('Can\'t resend email code, because account was verified.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/email-verification/verify",
     *      operationId="emailVerificationVerifyCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Verify email verification car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> and <b>Code</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="code", type="string", example="aMsaLz31dsa)31ewq@1sdf^$kjsdnf)(#)"),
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
    public function emailVerificationVerify(Request $request)
    {
        $requestData = $request->only([
            'email',
            'code',
        ]);

        $email = $requestData['email'] ?? null;
        $code = $requestData['code'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = CarBusiness::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if($data->email_code == $code && $data->status == 1){
            return ResultHelpers::success('Account already activated', 200, true);
        }

        if ($data->email_code == $code) {
            $data->email_code = $code;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Account has been activated.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/forgot-password/request",
     *      operationId="forgotPasswordRequestCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Request email sent for forgot password car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email or username to resend forgot password code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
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
    public function forgotPasswordRequest(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = CarBusiness::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
            $forgot_code = Str::random(25);
            $data->forgot_password = $forgot_code;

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
                $mail->addAddress($data->email);
                $mail->addCC($data->email);
                $mail->addBCC($data->email);

                $mail->isHTML(true);

                $mail->Subject = 'GoforUmrah Mailer';

                $customerUrl =  env("CUSTOMER_URL");
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/reset-password?type=business-car&email=$data->email&code=$forgot_code", 'Change Password', 'To change your password, please follow the instructions below. Enter the following code on the change password page or click the button below if provided.', 'change');

                $mail->Body = "$emailTemplate";

                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else {
                    $data->save();
                    return ResultHelpers::success('Email has been sent.', 200, true);
                }
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        } else {
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend forgot password email again.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/forgot-password/submit",
     *      operationId="forgotPasswordSubmitCarBusiness",
     *      tags={"Car Business Account"},
     *      summary="Submit forgot password with code car business",
     *      description="Returns car business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b>, <b>Code</b>, and <b>Password</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="code", type="string", example="aMsaLz31dsa)31ewq@1sdf^$kjsdnf)(#)"),
     *              @OA\Property(property="new_password", type="string", example="solikin"),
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
    public function forgotPasswordSubmit(Request $request)
    {
        $requestData = $request->only([
            'email',
            'code',
            'new_password',
        ]);

        $email = $requestData['email'] ?? null;
        $code = $requestData['code'] ?? null;
        $new_password = $requestData['new_password'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);
        if (!$new_password) return ResultHelpers::errors('New Password must filled.', 400, false);

        $data = CarBusiness::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->forgot_password == $code) {
            $password = Hash::make($new_password);
            $data->forgot_password = null;
            $data->password = $password;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Password has been changed.', 200, true);
    }
}
