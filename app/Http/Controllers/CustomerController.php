<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

use PHPMailer\PHPMailer\PHPMailer;  
use PHPMailer\PHPMailer\Exception;
use Twilio\Rest\Client;

use App\Models\Customer;
use App\Models\AuthenticationToken;

class CustomerController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/store",
     *      operationId="storeCustomer",
     *      tags={"Customer"},
     *      summary="Store new or update customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_customer object for create new data Customer <b>or</b>
                    <br> - Fill in the id_customer object for update data Customer
                    <br> - Empty object if you don't want to change data
                    <br> - type_login (1 = email, 2 = google, 3 = facebook, 4 = phone)
                    <br> - social_ids (get ids by login via google or facebook) if logged in by email or phone, remove this object or set it with null value
                    <br> - status (0 = need verification, 1 = verified) if create new account, remove this object or set it with null value
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="type_login", type="int", example="1"),
     *              @OA\Property(property="social_ids", type="string", example=null),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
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
            'id_customer',
            'type_login',
            'social_ids',
            'email',
            'phone',
            'password',
            'status',
            'soft_delete',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $type_login = $requestData['type_login'] ?? null;
        $social_ids = $requestData['social_ids'] ?? null;
        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if($id_customer != null){
            $data = Customer::find($id_customer);
            if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        }else{
            if (!$type_login) return ResultHelpers::errors('Type login must filled for new data.', 400, false);

            $data = new Customer();
            if($type_login == 1) {
                if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);

                $usedData = Customer::where('email', $email)
                    ->first();
                if ($usedData) return ResultHelpers::errors('Email is already in use.', 400, false);

            }else if($type_login == 2 || $type_login == 3){
                if (!$social_ids) return ResultHelpers::errors('Social IDS must filled for new data.', 400, false);

                $usedData = Customer::where('social_ids', $social_ids)
                    ->where('type_customer', 1)
                    ->first();

                if ($usedData) $data = $usedData;
                $data->status = $status;

            }else{
                if (!$phone) return ResultHelpers::errors('Social IDS must filled for new data.', 400, false);

                $usedData = Customer::where('phone', $phone)
                    ->where('type_customer', 1)
                    ->first();

                if ($usedData) $data = $usedData;
            }
            
        }

        $type_login && $data->type_login = $type_login;
        $social_ids && $data->social_ids = $social_ids;
        $email && $data->email = $email;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $phone && $data->phone = $phone;
        $status && $data->status = $status;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->type_customer = 1;
        $data->save();

        if($data->status == 0 && $type_login == 1){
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
                $mail->Body = '  
                    <body>
                    <h1>Click link below to verif your account</h1>
                    <p>--------------------------------------------------------------</p>
                    <p>'.env("CUSTOMER_URL").'/verif-account?u='.$email.'&c='.$email_code.'</p>
                    </body>
                ';
    
                // $mail->AltBody = plain text version of email body;
    
                if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  return ResultHelpers::success('Email has been sent.', 200, true);
    
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        }else if($data->status == 0 && $type_login == 4){
            $phone_code = strtoupper(Str::random(6));
            $data->phone_code = $phone_code;
            $data->save();

            $receiverNumber = "+6289687058734";
            $message = "This is testing Code: ".$phone_code.", from CodeSolikin.com";
      
            try {
                $account_sid = env("TWILIO_SID");
                $auth_token = env("TWILIO_TOKEN");
                $twilio_number = env("TWILIO_FROM");
      
                $client = new Client($account_sid, $auth_token);
                $client->messages->create($receiverNumber, [
                    'from' => $twilio_number, 
                    'body' => $message]);
      
                return ResultHelpers::success('SMS Sent Successfully.', 200, true);
      
            } catch (Exception $e) {
                return ResultHelpers::success('Error sent SMS.', 200, true);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/email-verification/resend",
     *      operationId="emailVerificationResendCustomer",
     *      tags={"Customer"},
     *      summary="Resend email verification customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to resend email code",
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

        $data = Customer::where('email', $email)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        
        if($data->status == 0){
            if(Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5){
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
                    $mail->Body = '  
                        <body>
                        <h1>Click link below to verif your account</h1>
                        <p>--------------------------------------------------------------</p>
                        <p>'.env("CUSTOMER_URL").'/verif-account?u='.$data->email.'&c='.$email_code.'</p>
                        </body>
                    ';
        
                    // $mail->AltBody = plain text version of email body;
        
                    if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                    else  {
                        $data->save();
                        return ResultHelpers::success('Email has been sent.', 200, true);
                    }
        
                } catch (Exception $e) {
                    return ResultHelpers::errors('Message could not be sent.', 400, false);
                }

            }else{
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait '.$timeToWaiting.' minutes to resend code verification again.', 400, false);
            }
        }else{
            return ResultHelpers::errors('Can\'t resend email code, because account was verified.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/email-verification/verify",
     *      operationId="emailVerificationVerifyCustomer",
     *      tags={"Customer"},
     *      summary="Verify email verification customer",
     *      description="Returns customer data",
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

        $data = Customer::where('email', $email)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if($data->email_code == $code) {
            $data->email_code = null;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);
            
        return ResultHelpers::success('Account has been activated.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/forgot-password/request",
     *      operationId="forgotPasswordRequestCustomer",
     *      tags={"Customer"},
     *      summary="Request email sent for forgot password customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to resend forgot password code",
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

        $data = Customer::where('email', $email)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        
        if(Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5){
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
                $mail->Body = '  
                    <body>
                    <h1>Click link below to change your password account</h1>
                    <p>--------------------------------------------------------------</p>
                    <p>'.env("CUSTOMER_URL").'/forgot-password?u='.$data->email.'&c='.$forgot_code.'</p>
                    </body>
                ';
    
                // $mail->AltBody = plain text version of email body;
    
                if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  {
                    $data->save();
                    return ResultHelpers::success('Email has been sent.', 200, true);
                }
    
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }

        }else{
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait '.$timeToWaiting.' minutes to resend forgot password email again.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/forgot-password/submit",
     *      operationId="forgotPasswordSubmitCustomer",
     *      tags={"Customer"},
     *      summary="Submit forgot password with code customer",
     *      description="Returns customer data",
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

        $data = Customer::where('email', $email)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if($data->forgot_password == $code) {
            $password = Hash::make($new_password);
            $data->forgot_password = null;
            $data->password = $password;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);
            
        return ResultHelpers::success('Password has been changed.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/phone-verification/resend",
     *      operationId="phoneVerificationResendCustomer",
     *      tags={"Customer"},
     *      summary="Resend phone verification customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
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
    public function phoneVerificationResend(Request $request)
    {
        $requestData = $request->only([
            'phone',
        ]);

        $phone = $requestData['phone'] ?? null;
        if (!$phone) return ResultHelpers::errors('Phone must filled.', 400, false);

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);
        
        if($data->status == 0){
            if(Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5){
                $phone_code = strtoupper(Str::random(6));
                $data->phone_code = $phone_code;

                $receiverNumber = "+6289687058734";
                $message = "This is testing Code: ".$phone_code.", from CodeSolikin.com";

                try {
                    $account_sid = env("TWILIO_SID");
                    $auth_token = env("TWILIO_TOKEN");
                    $twilio_number = env("TWILIO_FROM");
          
                    $client = new Client($account_sid, $auth_token);
                    $client->messages->create($receiverNumber, [
                        'from' => $twilio_number, 
                        'body' => $message]);
          
                    $data->save();
                    return ResultHelpers::success('SMS Sent Successfully.', 200, true);
          
                } catch (Exception $e) {
                    return ResultHelpers::success('Error sent SMS.', 200, true);
                }

            }else{
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait '.$timeToWaiting.' minutes to resend code verification again.', 400, false);
            }
        }else{
            return ResultHelpers::errors('Can\'t resend phone code, because account was verified.', 400, false);
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/phone-verification/verify",
     *      operationId="phoneVerificationVerifyCustomer",
     *      tags={"Customer"},
     *      summary="Verify phone number customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Phone</b> and <b>Code</b> is required.<br>- Uppercase and lowercase do not matter because they are not case sensitive",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+62896875448312"),
     *              @OA\Property(property="code", type="string", example="PS0YPO"),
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
    public function phoneVerificationVerify(Request $request)
    {
        $requestData = $request->only([
            'phone',
            'code',
        ]);

        $phone = $requestData['phone'] ?? null;
        $code = $requestData['code'] ?? null;
        if (!$phone) return ResultHelpers::errors('Phone must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data not found.', 400, false);

        if($data->phone_code == $code) {
            $data->phone_code = null;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);
            
        return ResultHelpers::success('Account has been activated.', 200, true);
    }
}
