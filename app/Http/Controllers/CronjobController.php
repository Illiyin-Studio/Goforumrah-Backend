<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use PHPMailer\PHPMailer\PHPMailer;  
use PHPMailer\PHPMailer\Exception;

use App\Models\Blog;
use App\Models\Newsletter;
use App\Models\EmailSubscriptions;

class CronjobController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/cronjob/newsletter",
     *      operationId="newsletterCronjob",
     *      tags={"Cronjob"},
     *      summary="Menjalankan tugas mengirim broadcast blog baru kepada pengguna yang berlangganan newsletter response",
     *      description="Menjalankan tugas mengirim broadcast blog baru kepada pengguna yang berlangganan newsletter response",
     *      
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
    public function newsletter(Request $request){
        $token = $request->header('Authorization') ?? null;
        if($token != "@h3M9r9th@48vx^Q6WG"){
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenInvalid";
            $res['detail'] = "Token is Invalid";

            // return ResultHelpers::success($data, 200, true);
            return response($res, 401);
        }

        $newsletter = Newsletter::where('soft_delete', 0)
            ->where('broadcasted', 0)
            ->get();

        foreach ($newsletter as $key => $n) {
            $blog = Blog::find($n->id_blog);
            if($blog){
                $subscription = EmailSubscriptions::where('soft_delete', 0)
                    ->select('email')
                    ->distinct()
                    ->get();

                foreach ($subscription as $key_subs => $subs) {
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
            
                        $mail->setFrom(env('MAIL_FROM_ADDRESS'), 'Goforumrah.com news');
                        $mail->addAddress($subs->email);
                        $mail->addCC($subs->email);
                        $mail->addBCC($subs->email);
            
                        $mail->isHTML(true);               
            
                        $mail->Subject = $blog->title;
                        $mail->Body = '  
                            <body>
                            <p>'. $blog->content .'</p>
                            </body>
                        ';
            
                        // $mail->AltBody = plain text version of email body;
                        $mail->send();
            
                    } catch (Exception $e) {
                        // return ResultHelpers::errors($e, 400, false);
                        // return ResultHelpers::errors('Message could not be sent.', 400, false);
                    }
                }

                $n->broadcasted = 1;
                $n->save();
                return ResultHelpers::success('Newsletter broadcasted successful.', 200, true);
            }
        }
    }
}
