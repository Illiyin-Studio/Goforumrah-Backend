<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use Illuminate\Http\Request;

class mailchimpController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/mailchimp/ping",
     *      operationId="mailchimpPing",
     *      tags={"Mailchimp"},
     *      summary="mailchimpi ping to server",
     *      description="return the status server",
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
    public function ping()
    {
        $mailchimp = new \MailchimpMarketing\ApiClient();

        $mailchimp->setConfig([
            'apiKey' => 'c725edfaf7ddb6eff9f991be115f3c89-us21',
            'server' => 'us21'
        ]);

        $response = $mailchimp->ping->get();
        return ResultHelpers::success($response, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/mailchimp/create-contact",
     *      operationId="mailchimpCreateContact",
     *      tags={"Mailchimp"},
     *      summary="Mailchimp create Contact",
     *      description="return status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                - please use the correct email address<br>
                - all field are required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="mrifaldi.test@gmail.com"),
     *              @OA\Property(property="firstname", type="string", example="rifal"),
     *              @OA\Property(property="lastname", type="string", example="ganteng"),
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

    public function createContact(Request $request)
    {
        $requestData = $request->only([
            'email',
            'firstname',
            'lastname',
        ]);

        $email = $requestData['email'] ?? null;
        $firstname = $requestData['firstname'] ?? null;
        $lastname = $requestData['lastname'] ?? null;
        if (!$email) return ResultHelpers::errors('email field required', 400, false);
        if (!$firstname) return ResultHelpers::errors('firstname field required', 400, false);
        if (!$lastname) return ResultHelpers::errors('lastname field required', 400, false);

        $mailchimp = new \MailchimpMarketing\ApiClient();
        $mailchimp->setConfig([
            'apiKey' => '628d29b17089d716ef6e3b16288a70d3-us21',
            'server' => 'us21'
        ]);

        $list_id = "93f3644cfa";

        $subscriber_hash = md5(strtolower($email));

        try {
            $response = $mailchimp->lists->getListMember($list_id, $subscriber_hash);
            return ResultHelpers::errors('email already subscribed', 400, false);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $response = $e->getResponse();
            $statusCode = $response->getStatusCode();

            if ($statusCode === 404) {
            } else {
                return ResultHelpers::errors('Unexpected client error occurred', $statusCode, false);
            }
        } catch (\MailchimpMarketing\ApiException $e) {
            return ResultHelpers::errors($e->getMessage(), $e->getCode(), false);
        }

        try {
            $response = $mailchimp->lists->addListMember($list_id, [
                "email_address" => $email,
                "status" => "subscribed",
                "merge_fields" => [
                    "FNAME" => $firstname,
                    "LNAME" => $lastname
                ]
            ]);

            return ResultHelpers::success($response, 200, true);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $response = $e->getResponse();
            $statusCode = $response->getStatusCode();
            return ResultHelpers::errors('Unexpected client error occurred Or Email was permanent deleted', $statusCode, false);
        } catch (\MailchimpMarketing\ApiException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }
}
