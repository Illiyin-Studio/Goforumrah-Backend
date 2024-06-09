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
use Twilio\Rest\Client;

use App\Models\Customer;
use App\Models\CustomerPersonal;
use App\Models\CustomerPayment;
use App\Models\CustomerNotification;
use App\Models\AuthenticationToken;
use Illuminate\Support\Facades\Storage;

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
     *              @OA\Property(property="agency_name", type="string", example="Solikin Agent"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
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
            'agency_name',
            'email',
            'phone',
            'password',
            'status',
            'soft_delete',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $type_login = $requestData['type_login'] ?? null;
        $social_ids = $requestData['social_ids'] ?? null;
        $agency_name = $requestData['agency_name'] ?? null;
        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $status = $requestData['status'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_customer != null) {
            $data = Customer::find($id_customer);
            if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);
        } else {
            if (!$type_login) return ResultHelpers::errors('Type login must filled for new data.', 400, false);

            $data = new Customer();
            if ($type_login == 1) {
                if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);

                $usedData = Customer::where('email', $email)
                    ->first();
                if ($usedData) return ResultHelpers::errors('Email is already in use.', 400, false);
            } else if ($type_login == 2 || $type_login == 3) {
                if (!$social_ids) return ResultHelpers::errors('Social IDS must filled for new data.', 400, false);

                $usedData = Customer::where(function ($query) use ($social_ids) {
                    $query->where('gsocial_ids', $social_ids);
                    $query->orwhere('fsocial_ids', $social_ids);
                })
                    ->where('type_customer', 1)
                    ->first();

                if ($usedData) $data = $usedData;
                else {
                    if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);
                }
                $data->status = $status;
            } else {
                if (!$phone) return ResultHelpers::errors('Social IDS must filled for new data.', 400, false);

                $usedData = Customer::where('phone', $phone)
                    ->where('type_customer', 1)
                    ->first();

                if ($usedData) $data = $usedData;
            }
        }

        $type_login && $data->type_login = $type_login;
        if ($social_ids) {
            if ($type_login == 2) $social_ids && $data->gsocial_ids = $social_ids;
            else if ($type_login == 3) $social_ids && $data->fsocial_ids = $social_ids;
        }
        $agency_name && $data->agency_name = $agency_name;
        $email && $data->email = $email;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $phone && $data->phone = $phone;
        $status && $data->status = $status;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->type_customer = 1;
        $data->save();

        if ($data->status == 0 && $type_login == 1) {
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
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=customer&email=$email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'verify account');
                $mail->Body = "$emailTemplate";

                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  return ResultHelpers::success('Email has been sent.', 200, true);
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        } else if ($data->status == 0 && $type_login == 4) {
            $phone_code = strtoupper(Str::random(6));
            $data->phone_code = $phone_code;
            $data->save();

            $receiverNumber = $data->phone;
            $message = "This is testing Code: " . $phone_code . ", from CodeSolikin.com";

            try {
                $account_sid = env("TWILIO_SID");
                $auth_token = env("TWILIO_TOKEN");
                $twilio_number = env("TWILIO_FROM");

                $client = new Client($account_sid, $auth_token);
                $client->messages->create($receiverNumber, [
                    'from' => $twilio_number,
                    'body' => $message
                ]);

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
     *      path="/customer/personal/show",
     *      operationId="personalShowCustomer",
     *      tags={"Customer"},
     *      summary="Show personal data of customer",
     *      description="Returns personal customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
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
    public function personalShow(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = CustomerPersonal::where('id_customer', $id_customer)
            ->first();

        if (!$data) {
            $data = new CustomerPersonal();
            $data->id_customer = $id_customer;
            $data->email = $customer->email;
            $data->phone = $customer->phone;
            $data->save();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/personal/update",
     *      operationId="personalUpdateCustomer",
     *      tags={"Customer"},
     *      summary="Update personal data of customer",
     *      description="Returns personal customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="title", type="string", example="Solikin"),
     *              @OA\Property(property="fullname", type="string", example="Muhammad Solikin Al Ori"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
     *              @OA\Property(property="nationality", type="string", example=""),
     *              @OA\Property(property="birth", type="date", example="2001-01-01"),
     *              @OA\Property(property="country", type="string", example="Saudi Arabia"),
     *              @OA\Property(property="gender", type="string", example="Male"),
     *              @OA\Property(property="address", type="string", example="Abraj Al Bait Complex, King Abdel Aziz Endowment, Mecca, Saudi Arabia"),
     *              @OA\Property(property="city", type="string", example="Mecca"),
     *              @OA\Property(property="postcode", type="string", example="15121"),
     *              @OA\Property(property="profile_photo", type="string", example="base64_image"),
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
    public function personalUpdate(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'title',
            'fullname',
            'email',
            'phone',
            'nationality',
            'birth',
            'country',
            'gender',
            'address',
            'city',
            'postcode',
            'profile_photo'
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $title = $requestData['title'] ?? null;
        $fullname = $requestData['fullname'] ?? null;
        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $nationality = $requestData['nationality'] ?? null;
        $birth = $requestData['birth'] ?? null;
        $country = $requestData['country'] ?? null;
        $gender = $requestData['gender'] ?? null;
        $address = $requestData['address'] ?? null;
        $city = $requestData['city'] ?? null;
        $postcode = $requestData['postcode'] ?? null;
        $profile_photo = $requestData['profile_photo'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = CustomerPersonal::where('id_customer', $id_customer)
            ->first();

        if (!$data) $data = new CustomerPersonal();

        $id_customer && $data->id_customer = $id_customer;
        $title && $data->title = $title;
        $fullname && $data->fullname = $fullname;
        $email && $data->email = $email;
        $phone && $data->phone = $phone;
        $nationality && $data->nationality = $nationality;
        $birth && $data->birth = $birth;
        $country && $data->country = $country;
        $gender && $data->gender = $gender;
        $address && $data->address = $address;
        $city && $data->city = $city;
        $postcode && $data->postcode = $postcode;

        if ($profile_photo !== null) {
            try {
                if ($data->profile_photo) Storage::disk('public')->delete($data->profile_photo);
                $image_64 = $profile_photo; //your base64 encoded data

                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                // find substring fro replace here eg: data:image/png;base64,

                $image = str_replace($replace, '', $image_64);

                $image = str_replace(' ', '+', $image);

                $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                $image_path = 'customer_profile/' . $image_name;

                Storage::disk('public')->put($image_path, base64_decode($image));
                $data->profile_photo = $image_path;
            } catch (\Throwable $th) {
                // throw $th;
            }
        }

        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/payment/show",
     *      operationId="paymentShowCustomer",
     *      tags={"Customer"},
     *      summary="Show payment data of customer",
     *      description="Returns payment customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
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
    public function paymentShow(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = CustomerPayment::where('id_customer', $id_customer)
            ->first();

        if (!$data) {
            $data = new CustomerPayment();
            $data->id_customer = $id_customer;
            $data->save();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/payment/update",
     *      operationId="paymentUpdateCustomer",
     *      tags={"Customer"},
     *      summary="Update payment data of customer",
     *      description="Returns payment customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="card_name", type="string", example="Solikin"),
     *              @OA\Property(property="card_number", type="string", example="8823994311925543"),
     *              @OA\Property(property="card_type", type="string", example="Visa"),
     *              @OA\Property(property="expired_date", type="string", example="10/25"),
     *              @OA\Property(property="cvv", type="string", example="122"),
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
    public function paymentUpdate(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'card_name',
            'card_number',
            'card_type',
            'expired_date',
            'cvv',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $card_name = $requestData['card_name'] ?? null;
        $card_number = $requestData['card_number'] ?? null;
        $card_type = $requestData['card_type'] ?? null;
        $expired_date = $requestData['expired_date'] ?? null;
        $cvv = $requestData['cvv'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = CustomerPayment::where('id_customer', $id_customer)
            ->first();

        if (!$data) $data = new CustomerPayment();

        $id_customer && $data->id_customer = $id_customer;
        $card_name && $data->card_name = $card_name;
        $card_number && $data->card_number = $card_number;
        $card_type && $data->card_type = $card_type;
        $expired_date && $data->expired_date = $expired_date;
        $cvv && $data->cvv = $cvv;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/notification/show",
     *      operationId="notificationShowCustomer",
     *      tags={"Customer"},
     *      summary="Show notification data of customer",
     *      description="Returns notification customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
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
    public function notificationShow(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = CustomerNotification::where('id_customer', $id_customer)
            ->first();

        if (!$data) {
            $data = new CustomerNotification();
            $data->id_customer = $id_customer;
            $data->save();

            $data = CustomerNotification::where('id_customer', $id_customer)
                ->first();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/notification/update",
     *      operationId="notificationUpdateCustomer",
     *      tags={"Customer"},
     *      summary="Update notification data of customer",
     *      description="Returns notification customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>
                    <br> - 1: Checked, 2: Unchecked
                    <br> - Empty object if you don't want to change data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="pad_deal", type="number", format="integer", example="1"),
     *              @OA\Property(property="pad_reward", type="number", format="integer", example="1"),
     *              @OA\Property(property="pad_refer", type="number", format="integer", example="0"),
     *              @OA\Property(property="pad_search", type="number", format="integer", example="0"),
     *              @OA\Property(property="pad_direct", type="number", format="integer", example="1"),
     *              @OA\Property(property="pas_business", type="number", format="integer", example="1"),
     *              @OA\Property(property="pas_feedback", type="number", format="integer", example="0"),
     *              @OA\Property(property="pas_product", type="number", format="integer", example="0"),
     *              @OA\Property(property="pas_mission", type="number", format="integer", example="1"),
     *              @OA\Property(property="gt_transport", type="number", format="integer", example="0"),
     *              @OA\Property(property="gt_taxi", type="number", format="integer", example="1"),
     *              @OA\Property(property="gt_cars", type="number", format="integer", example="0"),
     *              @OA\Property(property="res_email", type="number", format="integer", example="1"),
     *              @OA\Property(property="res_upcoming", type="number", format="integer", example="1"),
     *              @OA\Property(property="res_review", type="number", format="integer", example="1"),
     *              @OA\Property(property="res_offer", type="number", format="integer", example="0"),
     *              @OA\Property(property="res_booking", type="number", format="integer", example="1"),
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
    public function notificationUpdate(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'pad_deal',
            'pad_reward',
            'pad_refer',
            'pad_search',
            'pad_direct',
            'pas_business',
            'pas_feedback',
            'pas_product',
            'pas_mission',
            'gt_transport',
            'gt_taxi',
            'gt_cars',
            'res_email',
            'res_upcoming',
            'res_review',
            'res_offer',
            'res_booking',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $pad_deal = $requestData['pad_deal'] ?? null;
        $pad_reward = $requestData['pad_reward'] ?? null;
        $pad_refer = $requestData['pad_refer'] ?? null;
        $pad_search = $requestData['pad_search'] ?? null;
        $pad_direct = $requestData['pad_direct'] ?? null;
        $pas_business = $requestData['pas_business'] ?? null;
        $pas_feedback = $requestData['pas_feedback'] ?? null;
        $pas_product = $requestData['pas_product'] ?? null;
        $pas_mission = $requestData['pas_mission'] ?? null;
        $gt_transport = $requestData['gt_transport'] ?? null;
        $gt_taxi = $requestData['gt_taxi'] ?? null;
        $gt_cars = $requestData['gt_cars'] ?? null;
        $res_email = $requestData['res_email'] ?? null;
        $res_upcoming = $requestData['res_upcoming'] ?? null;
        $res_review = $requestData['res_review'] ?? null;
        $res_offer = $requestData['res_offer'] ?? null;
        $res_booking = $requestData['res_booking'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = CustomerNotification::where('id_customer', $id_customer)
            ->first();

        if (!$data) $data = new CustomerNotification();

        $id_customer && $data->id_customer = $id_customer;
        $pad_deal != null && $data->pad_deal = $pad_deal;
        $pad_reward != null && $data->pad_reward = $pad_reward;
        $pad_refer != null && $data->pad_refer = $pad_refer;
        $pad_search != null && $data->pad_search = $pad_search;
        $pad_direct != null && $data->pad_direct = $pad_direct;
        $pas_business != null && $data->pas_business = $pas_business;
        $pas_feedback != null && $data->pas_feedback = $pas_feedback;
        $pas_product != null && $data->pas_product = $pas_product;
        $pas_mission != null && $data->pas_mission = $pas_mission;
        $gt_transport != null && $data->gt_transport = $gt_transport;
        $gt_taxi != null && $data->gt_taxi = $gt_taxi;
        $gt_cars != null && $data->gt_cars = $gt_cars;
        $res_email != null && $data->res_email = $res_email;
        $res_upcoming != null && $data->res_upcoming = $res_upcoming;
        $res_review != null && $data->res_review = $res_review;
        $res_offer != null && $data->res_offer = $res_offer;
        $res_booking != null && $data->res_booking = $res_booking;

        $data->save();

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
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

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
                    $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/verif-account?type=customer&email=$data->email&code=$email_code", 'Activate your account', 'Before you sign in, need to verify your identity. Enter the following code on the sign-in page or click the button below.', 'verify account');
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
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

        if ($data->email_code == $code && $data->status == 1) {
            return ResultHelpers::success('Account already activated', 200, true);
        }

        if ($data->email_code == $code) {
            $data->email_code = $code;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Account successfully activate.', 200, true);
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
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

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
                $emailTemplate = EmailTemplateHelpers::EmailVerify("$customerUrl/reset-password?type=customer&email=$data->email&code=$forgot_code", 'Change Password', 'To change your password, please follow the instructions below. Enter the following code on the change password page or click the button below if provided.', 'change your password');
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
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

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
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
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
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

        if ($data->status == 0) {
            if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
                $phone_code = strtoupper(Str::random(6));
                $data->phone_code = $phone_code;

                $receiverNumber = $data->phone;
                $message = "This is testing Code: " . $phone_code . ", from CodeSolikin.com";

                try {
                    $account_sid = env("TWILIO_SID");
                    $auth_token = env("TWILIO_TOKEN");
                    $twilio_number = env("TWILIO_FROM");

                    $client = new Client($account_sid, $auth_token);
                    $client->messages->create($receiverNumber, [
                        'from' => $twilio_number,
                        'body' => $message
                    ]);

                    $data->save();
                    return ResultHelpers::success('SMS Sent Successfully.', 200, true);
                } catch (Exception $e) {
                    return ResultHelpers::success('Error sent SMS.', 200, true);
                }
            } else {
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
            }
        } else {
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
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
     *              @OA\Property(property="code", type="string", example="PS0YPO"),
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
    public function phoneVerificationVerify(Request $request)
    {
        $requestData = $request->only([
            'phone',
            'code',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $phone = $requestData['phone'] ?? null;
        $code = $requestData['code'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        if (!$phone) return ResultHelpers::errors('Phone must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 1)
            ->select([
                'id_customer',
                'phone_code',
                'status',
            ])
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

        if ($data->phone_code == $code) {
            $data->phone_code = null;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "customer-" . $data->id_customer;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $useragent_info && $auth_token->useragent_info = $useragent_info;
        $device_info && $auth_token->device_info = $device_info;
        $location_info && $auth_token->location_info = $location_info;
        $auth_token->online = 1;
        $auth_token->save();

        $data['phone'] = $phone;
        $data['token'] = $str_token;
        unset($data['phone_code']);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/check-account",
     *      operationId="checkAccountCustomer",
     *      tags={"Customer"},
     *      summary="Check account of customer",
     *      description="Returns check account customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email or phone is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="phone", type="string", example="+628123123"),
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
    public function checkAccount(Request $request)
    {
        $requestData = $request->only([
            'email',
            'phone',
        ]);

        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;

        $data = Customer::where(function ($query) use ($email, $phone) {
            $email && $query->where('email', $email);
            $phone && $query->where('phone', $phone);
        })
            ->select([
                'id_customer',
                'email',
                'phone',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data customer not registered.', 400, false);
        else return ResultHelpers::success('Data customer already registered.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/login",
     *      operationId="loginCustomer",
     *      tags={"Customer"},
     *      summary="Login of customer",
     *      description="Returns customer data",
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

        $data = Customer::where('email', $email)
            ->where('type_customer', 1)
            ->select([
                'id_customer as id',
                'email',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data customer not registered.', 400, false);
        if ($data->status == 0) return ResultHelpers::errors('Account has not been verified.', 400, false);
        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "customer-" . $data->id;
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
     *      path="/customer/social-login",
     *      operationId="socialLoginCustomer",
     *      tags={"Customer"},
     *      summary="Login with social account of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email or phone is <b>required</b>
                    <br> - social_ids is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="phone", type="string", example="+62123123"),
     *              @OA\Property(property="gsocial_ids", type="string", example="jkasI223AKJSD"),
     *              @OA\Property(property="fsocial_ids", type="string", example="jkasI223AKJSD"),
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
    public function socialLogin(Request $request)
    {
        $requestData = $request->only([
            'email',
            'phone',
            'fsocial_ids',
            'gsocial_ids',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $fsocial_ids = $requestData['fsocial_ids'] ?? null;
        $gsocial_ids = $requestData['gsocial_ids'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        $data = Customer::where(function ($query2) use ($email, $phone, $fsocial_ids, $gsocial_ids) {
            $email && $query2->where('email', $email);
            $phone && $query2->orWhere('phone', $phone);
            $gsocial_ids && $query2->where('gsocial_ids', $gsocial_ids);
            $fsocial_ids && $query2->where('fsocial_ids', $fsocial_ids);
        })
            ->where('type_customer', 1)
            ->select([
                'id_customer',
                'email',
                'phone',
                'gsocial_ids',
                'fsocial_ids',
                'password',
                'status',
            ])
            ->first();

        // if (!$data) return ResultHelpers::errors('Data account not found.', 400, false);
        if (!$data) {
            $data = new Customer();
            $email = $data->email = $email;
            $phone = $data->phone = $phone;
            $data->status = 1;
            $fsocial_ids && $data->type_login = 3;
            $gsocial_ids && $data->type_login = 2;
        }
        if ($data->status == 0) return ResultHelpers::errors('Account has not been verified.', 400, false);

        if (!$data->gsocial_ids && $gsocial_ids) $data->gsocial_ids = $gsocial_ids;
        if (!$data->fsocial_ids && $fsocial_ids) $data->fsocial_ids = $fsocial_ids;
        $data->save();

        if ($gsocial_ids && $data->gsocial_ids != $gsocial_ids) return ResultHelpers::errors('Wrong google social ids.', 400, false);
        if ($fsocial_ids && $data->fsocial_ids != $fsocial_ids) return ResultHelpers::errors('Wrong facebook social ids.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "customer-" . $data->id_customer;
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
        unset($data['gsocial_ids']);
        unset($data['fsocial_ids']);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/phone-login-request",
     *      operationId="phoneLoginRequestCustomer",
     *      tags={"Customer"},
     *      summary="Login request with phone account of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - phone is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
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
    public function phoneLoginRequest(Request $request)
    {
        $requestData = $request->only([
            'phone',
        ]);

        $phone = $requestData['phone'] ?? null;

        $data = Customer::where('phone', $phone)
            ->where('type_customer', 1)
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not registered.', 400, false);

        if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
            $phone_code = strtoupper(Str::random(6));
            $data->phone_code = $phone_code;

            $receiverNumber = $data->phone;
             
            $message = "Please enter this code to complete your login: $phone_code, Goforumrah.com";

            try {

                $infobipAPI = ENV('INFOBIP_API');
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://2v8jrl.api.infobip.com/sms/3/messages',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => '{"messages":[{"sender":"Goforumrah","destinations":[{"to":"' . $receiverNumber . '"}],"content":{"text":"' . $message . '"}}]}',
                    CURLOPT_HTTPHEADER => array(
                        "Authorization: App $infobipAPI",
                        'Content-Type: application/json',
                        'Accept: application/json'
                    ),
                ));

                $response = curl_exec($curl);
                curl_close($curl);
                $data->save();
                return ResultHelpers::success('SMS Sent Successfully.' . $response, 200, true);
            } catch (Exception $e) {
                return ResultHelpers::success('Error sent SMS.', 200, true);
            }
        } else {
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
        }
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/phone-login-verify",
     *      operationId="phoneLoginVerifyCustomer",
     *      tags={"Customer"},
     *      summary="Login verify with phone account of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - phone is <b>required</b>
                    <br> - code is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
     *              @OA\Property(property="code", type="string", example="RT92F1"),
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
    public function phoneLoginVerify(Request $request)
    {
        $requestData = $request->only([
            'phone',
            'code',
            'useragent_info',
            'device_info',
            'location_info',
        ]);

        $phone = $requestData['phone'] ?? null;
        $code = $requestData['code'] ?? null;
        $useragent_info = $requestData['useragent_info'] ?? null;
        $device_info = $requestData['device_info'] ?? null;
        $location_info = $requestData['location_info'] ?? null;

        if ($code) $code = strtoupper($code);
        $data = Customer::where('phone', $phone)
            ->select([
                'id_customer',
                'phone',
                'phone_code',
            ])
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

        if ($code == $data->phone_code) {
            $str_token = Str::random(100);
            $expired = Carbon::now()->endOfDay();

            $auth_token = new AuthenticationToken();
            $auth_token->user_auth = "customer-" . $data->id_customer;
            $auth_token->token = $str_token;
            $auth_token->expired = $expired;
            $useragent_info && $auth_token->useragent_info = $useragent_info;
            $device_info && $auth_token->device_info = $device_info;
            $location_info && $auth_token->location_info = $location_info;
            $auth_token->online = 1;
            $auth_token->save();

            $data->phone_code = null;
            $data->status == 0 && $data->status = 1;
            $data->save();
            $data['token'] = $str_token;
            unset($data['phone_code']);

            return ResultHelpers::success($data, 200, true);
        } else {
            return ResultHelpers::errors('Wrong code.', 400, false);
        }
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/remove-active-session",
     *      operationId="removeActiveSessionCustomer",
     *      tags={"Customer"},
     *      summary="Remove active session of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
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
    public function removeActiveSession(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        AuthenticationToken::where('user_auth', 'customer-' . $id_customer)
            ->orderBy('id_authentication_token', 'DESC')
            ->skip(1)
            ->take(1000)
            ->get()
            ->each(function ($row) {
                $row->delete();
            });

        return ResultHelpers::success('Remove active session from all device successfully.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/permanent-delete",
     *      operationId="permanentDeleteCustomer",
     *      tags={"Customer"},
     *      summary="Permanent delete of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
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
    public function permanentDelete(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;

        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $customer->gsocial_ids = null;
        $customer->fsocial_ids = null;
        $customer->email = null;
        $customer->password = null;
        $customer->phone = null;
        $customer->email_code = null;
        $customer->phone_code = null;
        $customer->forgot_password = null;
        $customer->status = 9;
        $customer->soft_delete = 1;
        $customer->save();

        return ResultHelpers::success('Customer is permanently deleted.', 200, true);
    }
}
