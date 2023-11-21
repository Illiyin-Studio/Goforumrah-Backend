<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\AdminNotifications;
use App\Models\Email;
use App\Models\EmailPhotos;
use App\Models\EmailReply;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class AdminEmailController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/contact-us",
     *      operationId="adminEmailContactUs",
     *      tags={"Admin Email"},
     *      summary="Email Contact us",
     *      description="Returns email contact us ",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="firstname", type="string", example="John"),
     *              @OA\Property(property="lastname", type="string", example="Doe"),
     *              @OA\Property(property="email_address", type="string", example="johndoe@mail.com"),
     *              @OA\Property(property="subject", type="string", example="Goforumrah Contact Us"),
     *              @OA\Property(property="email_body", type="string", example="hello iam john doe"),
     *              @OA\Property(
     *                  property="photos",
     *                  type="array",
     *                  example={"base_64string", "base_64string"},
     *                  @OA\Items(type="string"),
     *              ),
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

    public function contactUs(Request $request)
    {
        $requestData = $request->only([
            'firstname',
            'lastname',
            'email_address',
            'subject',
            'email_body',
            'photos',
        ]);

        $firstName = $requestData['firstname'] ?? null;
        $lastName = $requestData['lastname'] ?? null;
        $email_address = $requestData['email_address'] ?? null;
        $subject = $requestData['subject'] ?? null;
        $email_body = $requestData['email_body'] ?? null;
        $photos = $requestData['photos'] ?? null;

        $data = new Email();
        $data->firstname = $firstName;
        $data->lastname = $lastName;
        $data->email_address = $email_address;
        $data->subject = $subject;
        $data->email_body = $email_body;
        $data->status = 1;
        $data->email_type = 1;
        $data->save();

        if ($photos) {
            foreach ($photos as $key => $value) {
                if (is_string($value) && preg_match('/^data:image\/\w+;base64,/', $value)) {
                    try {
                        $photo = new EmailPhotos();
                        $photo->id_email = $data->id_email;

                        $image_64 = $value; //your base64 encoded data

                        $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                        $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                        // find substring fro replace here eg: data:image/png;base64,

                        $image = str_replace($replace, '', $image_64);

                        $image = str_replace(' ', '+', $image);

                        $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                        $image_path = 'email_photos/' . $image_name;

                        Storage::disk('public')->put($image_path, base64_decode($image));
                        $photo->photo = $image_path;
                        $photo->save();
                    } catch (\Throwable $th) {
                        // throw $th;
                    }
                }
            }
        }

        $adminNotif = new AdminNotifications();
        $adminNotif->id_email = $data->id_email;
        $adminNotif->save();

        return ResultHelpers::success('Email sent.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/create-email",
     *      operationId="adminEmailCreateEmail",
     *      tags={"Admin Email"},
     *      summary="admin Email create email",
     *      description="Returns admin email",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email_address", type="string", example="johndoe@mail.com"),
     *              @OA\Property(property="subject", type="string", example="Goforumrah Contact Us"),
     *              @OA\Property(property="email_body", type="string", example="hello iam john doe"),
     *              @OA\Property(
     *                  property="photos",
     *                  type="array",
     *                  example={"base_64string", "base_64string"},
     *                  @OA\Items(type="string"),
     *              ),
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

    public function createEmail(Request $request)
    {
        $requestData = $request->only([
            'email_address',
            'subject',
            'email_body',
            'photos',
        ]);

        $email_address = $requestData['email_address'] ?? null;
        $subject = $requestData['subject'] ?? null;
        $email_body = $requestData['email_body'] ?? null;
        $photos = $requestData['photos'] ?? null;

        $data = new Email();
        $data->email_address = $email_address;
        $data->subject = $subject;
        $data->email_body = $email_body;
        $data->status = 4;
        $data->email_type = 2;
        $data->save();

        if ($photos) {
            foreach ($photos as $key => $value) {
                if (is_string($value) && preg_match('/^data:image\/\w+;base64,/', $value)) {
                    try {
                        $photo = new EmailPhotos();
                        $photo->id_email = $data->id_email;
                        $image_64 = $value; //your base64 encoded data

                        $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                        $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                        // find substring fro replace here eg: data:image/png;base64,

                        $image = str_replace($replace, '', $image_64);

                        $image = str_replace(' ', '+', $image);

                        $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                        $image_path = 'email_photos/' . $image_name;

                        Storage::disk('public')->put($image_path, base64_decode($image));
                        $photo->photo = $image_path;
                        $photo->save();
                    } catch (\Throwable $th) {
                        // throw $th;
                    }
                }
            }
        }

        require base_path("vendor/autoload.php");

        $mail = new PHPMailer(true); // Passing `true` enables exceptions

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
            $mail->addAddress($email_address);
            $mail->addCC('solikinikilos1@gmail.com');
            $mail->addBCC('solikinikilos1@gmail.com');

            $photoHtml = ''; // Initialize an empty string to store HTML for embedded images
            if ($photos) {
                foreach ($photos as $key => $value) {
                    if (is_string($value) && preg_match('/^data:image\/\w+;base64,/', $value)) {
                        $image_64 = $value;
                        $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];
                        $replace = substr($image_64, 0, strpos($image_64, ',') + 1);
                        $image = str_replace($replace, '', $image_64);
                        $image = str_replace(' ', '+', $image);
                        $image_name = 'photo' . $key . '.' . $extension;

                        // Add the image as an attachment
                        $mail->addStringAttachment(base64_decode($image), $image_name, 'base64', 'image/' . $extension);

                        // Add the image to the email body (optional)
                        $cid = $mail->addStringEmbeddedImage(base64_decode($image), 'photo' . $key, $image_name);
                        $photoHtml .= '<img src="cid:' . $cid . '" alt="Photo ' . $key . '" style="max-width: 100%; height: auto;"><br>'; // Add the image to the HTML
                    }
                }
            }

            $html_body = '<!DOCTYPE html>
            <html lang="en">
            
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Email Template</title>
              <style>
                body {
                  font-family: \'Arial\', sans-serif;
                  margin: 0;
                  padding: 0;
                  background-color: #f4f4f4;
                }
            
                .container {
                  margin: 0 auto;
                  padding: 20px;
                  background-color: #ffffff;
                  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
                }
            
                header {
                  background-color: #1CB78D;
                  padding: 15px;
                  color: #ffffff;
                  text-align: center;
                  display: flex;
                  align-items: center;
                  justify-content: center;
                  width: 100%;
            
                }
            
                h1 {
                  color: #fff;
                }
            
                img {
                  max-width: 100%;
                  height: auto;
                }
            
                .cta-button {
                  display: inline-block;
                  padding: 10px 20px;
                  background-color: #1CB78D;
                  color: #ffffff;
                  text-decoration: none;
                  border-radius: 5px;
                }
            
                footer {
                  margin-top: 20px;
                  text-align: center;
                  color: #888888;
                }
              </style>
            </head>
            
            <body>
            
              <div class="container">
            
                <!-- Header Section -->
                <header>
                  <h1>Goforumrah</h1>
                </header>
            
                <!-- Text Section -->
                <section>
                  <h2>' . $subject . '</h2>
                  <p>
                    Hello ' . $email_address . ',
                    ' . $email_body . '.
                  </p>
                </section>
                <footer>
                  &copy; ' . date("Y") . env("MAIL_FROM_NAME") . '. All rights reserved.
                </footer>
            
              </div>
            
            </body>
            
            </html>';

            // Set HTML email content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html_body;

            if (!$mail->send()) {
                return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            } else {
                return ResultHelpers::success('Email has been sent.', 200, true);
            }
        } catch (Exception $e) {
            return ResultHelpers::errors($e, 400, false);
            // return ResultHelpers::errors('Message could not be sent.', 400, false);
        }

        return ResultHelpers::success('Email sent.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/show-all",
     *      operationId="adminEmailShowAll",
     *      tags={"Admin Email"},
     *      summary="Email Show All",
     *      description="Returns all email ",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - email_type : (1 = from customer, 2 sent to customer) <br>
                 - status :  (1 = unread (inbox), 2 = readed (Delivered), 3 = draft, 4 = sent)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email_type", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="1"),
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

    public function showAll(Request $request)
    {
        $requestData = $request->only([
            'email_type',
            'status'
        ]);

        $email_type = $requestData['email_type'] ?? null;
        $status = $requestData['status'] ?? null;

        $email = Email::where('soft_delete', 0)->with('Photos', function ($q) {
            $q->select(['id_email', 'photo']);
        });
        $email_type && $email->where('email_type', $email_type);
        $status && $email->where('status', $status);

        $email = $email->get();

        return ResultHelpers::success($email, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/show",
     *      operationId="adminEmailShow",
     *      tags={"Admin Email"},
     *      summary="Email Show",
     *      description="Returns email ",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_email : required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_email", type="int", example="1"),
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
        $requestData = $request->only(['id_email']);

        $id_email = $requestData['id_email'] ?? null;
        if (!$id_email) return ResultHelpers::errors('id_email is required', 400, false);

        $email = Email::where('soft_delete', 0)
            ->with('Photos')
            ->find($id_email);
        if (!$email) return ResultHelpers::errors('email not found', 400, false);

        $emailReply = EmailReply::where('email_reply.soft_delete', 0)
            ->rightJoin('admin', 'email_reply.id_admin', '=', 'admin.id_admin')
            ->where('id_email', $email->id_email)
            ->select([
                'admin.email',
                'admin.username',
                'email_reply.email_body',
            ])
            ->first();

        $email->email_reply = $emailReply;


        return ResultHelpers::success($email, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/update-status",
     *      operationId="adminEmailUpdateStatus",
     *      tags={"Admin Email"},
     *      summary="Email Update Status",
     *      description="Returns email Updated Status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_email : required <br>
                 - status :  (1 = unread (inbox), 2 = readed (Delivered), 3 = draft, 4 = sent)
                 - status is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_email", type="int", example="1"),
     *              @OA\Property(property="status", type="int", example="2"),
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

    public function updateStatus(Request $request)
    {
        $requestData = $request->only([
            'id_email',
            'status'
        ]);

        $id_email = $requestData['id_email'] ?? null;
        $status = $requestData['status'] ?? null;
        if (!$id_email) return ResultHelpers::errors('id_email is required', 400, false);
        if (!$status) return ResultHelpers::errors('status is required', 400, false);

        $email = Email::where('soft_delete', 0)
            ->find($id_email);

        if (!$email) {
            return ResultHelpers::errors('email not found', 400, false);
        }
        $email->status = $status;
        $email->save();

        return ResultHelpers::success($email, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/reply-email",
     *      operationId="adminReplyEmail",
     *      tags={"Admin Email"},
     *      summary="admin Reply Email",
     *      description="Returns admin email replied",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_email : required <br>
                 - id_admin : required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_admin", type="int", example="1"),
     *              @OA\Property(property="id_email", type="int", example="1"),
     *              @OA\Property(property="email_body", type="string", example="Lorem Ipsum is simply dummy text of the unchanged"),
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

    public function replyEmail(Request $request)
    {
        $requestData = $request->only([
            'id_admin',
            'id_email',
            'email_body'
        ]);

        $id_admin = $requestData['id_admin'] ?? null;
        $id_email = $requestData['id_email'] ?? null;
        $email_body = $requestData['email_body'] ?? null;

        if (!$id_admin) return ResultHelpers::errors('id_admin required', 400, false);
        if (!$id_email) return ResultHelpers::errors('id_email required', 400, false);


        $customerEmail = Email::find($id_email);
        if (!$customerEmail) return ResultHelpers::errors('email not found', 400, false);

        $customerName = $customerEmail->firstname ? $customerEmail->firstname : $customerEmail->email_address;

        $emailReply = new EmailReply();
        $emailReply->id_email = $id_email;
        $emailReply->id_admin = $id_admin;
        $emailReply->email_body = $email_body;
        $emailReply->save();

        require base_path("vendor/autoload.php");

        $mail = new PHPMailer(true); // Passing `true` enables exceptions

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
            $mail->addAddress($customerEmail->email_address);
            $mail->addCC('solikinikilos1@gmail.com');
            $mail->addBCC('solikinikilos1@gmail.com');

            $html_body = '<!DOCTYPE html>
            <html lang="en">
            
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Email Template</title>
              <style>
                body {
                  font-family: \'Arial\', sans-serif;
                  margin: 0;
                  padding: 0;
                  background-color: #f4f4f4;
                }
            
                .container {
                  margin: 0 auto;
                  padding: 20px;
                  background-color: #ffffff;
                  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
                }
            
                header {
                  background-color: #1CB78D;
                  padding: 15px;
                  color: #ffffff;
                  text-align: center;
                  display: flex;
                  align-items: center;
                  justify-content: center;
                  width: 100%;
            
                }
            
                h1 {
                  color: #fff;
                }
            
                img {
                  max-width: 100%;
                  height: auto;
                }
            
                .cta-button {
                  display: inline-block;
                  padding: 10px 20px;
                  background-color: #1CB78D;
                  color: #ffffff;
                  text-decoration: none;
                  border-radius: 5px;
                }
            
                footer {
                  margin-top: 20px;
                  text-align: center;
                  color: #888888;
                }
              </style>
            </head>
            
            <body>
            
              <div class="container">
            
                <!-- Header Section -->
                <header>
                  <h1>Goforumrah</h1>
                </header>
            
                <!-- Text Section -->
                <section>
                  <h2>' . $customerEmail->subject . '</h2>
                  <p>
                    Hello ' . $customerName  . ',
                    ' . $email_body . '.
                  </p>
                </section>
                <footer>
                  &copy; ' . date("Y") . env("MAIL_FROM_NAME") . '. All rights reserved.
                </footer>
            
              </div>
            
            </body>
            
            </html>';

            // Set HTML email content
            $mail->isHTML(true);
            $mail->Subject = "Thank You for Your Contact Form Submission : $customerEmail->subject";
            $mail->Body = $html_body;

            if (!$mail->send()) {
                return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            } else {
                return ResultHelpers::success('Email has been sent.', 200, true);
            }
        } catch (Exception $e) {
            return ResultHelpers::errors($e, 400, false);
        }

        return ResultHelpers::success('email replied', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-email/delete-email",
     *      operationId="adminEmailDelete",
     *      tags={"Admin Email"},
     *      summary="admin email",
     *      description="Returns status action",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br>
                 - id_email is required <br>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_email", type="int", example="1"),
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

    public function deleteEmail(Request $request)
    {

        $requestData = $request->only(['id_email']);

        $id_email = $requestData['id_email'] ?? null;

        if (!$id_email) return ResultHelpers::errors('id_email required', 400, false);

        $email = Email::find($id_email);
        if (!$email)  return ResultHelpers::errors('email not found', 400, false);

        $emailPhoto = EmailPhotos::where('id_email', $email->id_email)->get();

        foreach ($emailPhoto as $photo) {
            $pathAfterStorage = parse_url($photo->photo, PHP_URL_PATH);
            $pathAfterStorage = Str::after($pathAfterStorage, 'storage/');
            Storage::disk('public')->delete($pathAfterStorage);
            $photo->delete();
        }
        $emailReply = EmailReply::where('id_email', $email->id_email)->delete();
        $email->delete();

        return ResultHelpers::success('email has been deleted', 200, true);
    }
}
