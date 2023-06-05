<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use PHPMailer\PHPMailer\PHPMailer;  
use PHPMailer\PHPMailer\Exception;

use App\Models\EmailSubscriptions;

class EmailSubscriptionsController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/email-subscriptions/store",
     *      operationId="storeEmailSubscriptions",
     *      tags={"Email Subscriptions"},
     *      summary="Store email subscriptions response",
     *      description="Returns email subscriptions data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - redirect_to is optional
                    <br> - remove object to change to default value
                    <br> - redirect_to has default value 'abubakr@goforumrah.com'",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="redirect_to", type="email", example="solikinikilos1@gmail.com"),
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
            'email',
            'redirect_to',
        ]);

        $email = $requestData['email'] ?? null;
        $redirect_to = $requestData['redirect_to'] ?? null;

        if($redirect_to == null) $redirect_to = 'abubakr@goforumrah.com';
        $now = Carbon::now();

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
            $mail->addAddress($redirect_to);
            $mail->addCC($redirect_to);
            $mail->addBCC($redirect_to);
 
            $mail->isHTML(true);               
 
            $mail->Subject = 'Messages from goforumrah.com website';
            $mail->Body = '  
                <body>
                <p>'. $email .' has been requested to subscribe newsletter.</p>
                </body>
            ';
 
            // $mail->AltBody = plain text version of email body;
 
            if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            else  {
                $data = EmailSubscriptions::where('email', $email)
                    ->first();
                if(!$data) $data = new EmailSubscriptions();

                $data->email = $email;
                $data->datetime = $now->toDateTimeString();
                $data->save();

                return ResultHelpers::success('Email has been sent.', 200, true);
            }
 
        } catch (Exception $e) {
            // return ResultHelpers::errors($e, 400, false);
            return ResultHelpers::errors('Message could not be sent.', 400, false);
        }
    }
}
