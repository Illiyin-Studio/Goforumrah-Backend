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

use App\Models\HotelBusiness;
use App\Models\AuthenticationToken;
use App\Models\Hotel;

class HotelBusinessController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business/store",
     *      operationId="storeHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Store new or update hotel business",
     *      description="Returns hotel business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_hotel_business object for create new data Hotel Business <b>or</b>
                    <br> - Fill in the id_hotel_business object for update data Hotel Business
                    <br> - Empty object if you don't want to change data
                    <br> - status (0 = need verification, 1 = verified)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="firstname", type="string", example="solikin"),
     *              @OA\Property(property="lastname", type="string", example="solikin"),
     *              @OA\Property(property="username", type="string", example="solikin"),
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
            'id_hotel_business',
            'email',
            'firstname',
            'lastname',
            'username',
            'phone',
            'password',
            'status',
            'soft_delete',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;
        $email = $requestData['email'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        $username = $requestData['username'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_hotel_business != null) {
            $data = HotelBusiness::find($id_hotel_business);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        } else {
            if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);
            if (!$username) return ResultHelpers::errors('Username must filled for new data.', 400, false);
            if (!$firstname) return ResultHelpers::errors('Firstname must filled for new data.', 400, false);
            if (!$lastname) return ResultHelpers::errors('Lastname must filled for new data.', 400, false);
            if (!$phone) return ResultHelpers::errors('Phone number must filled for new data', 400, false);
            if (!$password) return ResultHelpers::errors('Password must filled for new data', 400, false);

            $usedData = HotelBusiness::where('email', $email)
                ->orWhere('username', $username)
                ->first();

            if ($usedData) return ResultHelpers::errors('Email or Username is already in use.', 400, false);

            $data = new HotelBusiness();
        }

        $email && $data->email = $email;
        $username && $data->username = $username;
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
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=hotel-business&email=$email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'Verify Account');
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
     *      path="/hotel-business/show",
     *      operationId="showHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Show new or update hotel business",
     *      description="Returns hotel business data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_hotel_business is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_hotel_business", type="int", example="1"),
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
            'id_hotel_business',
        ]);

        $id_hotel_business = $requestData['id_hotel_business'] ?? null;

        if ($id_hotel_business != null) {
            $data = HotelBusiness::select(
                'id_hotel_business',
                'firstname',
                'lastname',
                'email',
                'username',
                'phone',
                'status',
            )
                ->find($id_hotel_business);

            $hotel = Hotel::where('id_hotel_business', $data->id_hotel_business)->first();

            $data['hotel'] = $hotel;

            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/hotel-business/login",
     *      operationId="loginHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Login of hotel business",
     *      description="Returns hotel business data",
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

        $data = HotelBusiness::where('email', $email)
            ->select([
                'id_hotel_business as id',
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
        $auth_token->user_auth = "hotelbusiness-" . $data->id;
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
     *      path="/hotel-business/email-verification/resend",
     *      operationId="emailVerificationResendHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Resend email verification hotel business",
     *      description="Returns hotel business data",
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

        $data = HotelBusiness::where('email', $email)
            ->orWhere('username', $email)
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
                    $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=hotel-business&email=$data->email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'Verify Account');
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
     *      path="/hotel-business/email-verification/verify",
     *      operationId="emailVerificationVerifyHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Verify email verification hotel business",
     *      description="Returns hotel business data",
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

        $data = HotelBusiness::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->email_code == $code && $data->status == 1) {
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
     *      path="/hotel-business/forgot-password/request",
     *      operationId="forgotPasswordRequestHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Request email sent for forgot password hotel business",
     *      description="Returns hotel business data",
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

        $data = HotelBusiness::where('email', $email)
            ->orWhere('username', $email)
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
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/reset-password?type=business-hotel&email=$data->email&code=$forgot_code", 'Change Password', 'To change your password, please follow the instructions below. Enter the following code on the change password page or click the button below if provided.', 'change');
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
     *      path="/hotel-business/forgot-password/submit",
     *      operationId="forgotPasswordSubmitHotelBusiness",
     *      tags={"Hotel Business Account"},
     *      summary="Submit forgot password with code hotel business",
     *      description="Returns hotel business data",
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

        $data = HotelBusiness::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if ($data->forgot_password == $code) {
            $check_same_password = Hash::check($new_password, $data->password);
            if ($check_same_password) return ResultHelpers::errors('Your new password must be different to previously used password.', 400, false);

            $password = Hash::make($new_password);
            $data->forgot_password = null;
            $data->password = $password;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Password has been changed.', 200, true);
    }
}
