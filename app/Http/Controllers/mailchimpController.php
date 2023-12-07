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
     *      path="/mailchimp/create-audience",
     *      operationId="mailchimpCreateAudience",
     *      tags={"Mailchimp"},
     *      summary="Mailchimp create audience",
     *      description="return status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> 
                - delete the field if not needed <br>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="int", example="riyadh"),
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

    public function createAudience(Request $request)
    {

        $mailchimp = new \MailchimpMarketing\ApiClient();

        $mailchimp->setConfig([
            'apiKey' => 'c725edfaf7ddb6eff9f991be115f3c89-us21',
            'server' => 'us21'
        ]);

        try {
            $response = $mailchimp->lists->createList([
                "name" => "PHP Developers Meetup",
                "permission_reminder" => "permission_reminder",
                "email_type_option" => false,
                "contact" => [
                    "company" => "Mailchimp",
                    "address1" => "675 Ponce de Leon Ave NE",
                    "city" => "Atlanta",
                    "state" => "GA",
                    "zip" => "30308",
                    "country" => "US",
                ],
                "campaign_defaults" => [
                    "from_name" => "Gettin' Together",
                    "from_email" => "gettingtogether@example.com",
                    "subject" => "PHP Developer's Meetup",
                    "language" => "EN_US",
                ],
            ]);
            return ResultHelpers::success($response, 200, true);
        } catch (\MailchimpMarketing\ApiException $e) {
            return $e->getMessage();
        }
    }
}
