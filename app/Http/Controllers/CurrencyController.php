<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\Currencies;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/multicurrency-ping",
     *      operationId="multiCurrencyPing",
     *      tags={"Multicurrency"},
     *      summary="show multicurrency api ",
     *      description="Returns response from exchangerate",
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
        // set API Endpoint and API key
        $endpoint = 'latest';
        $access_key = 'bc80238b505534b7c03d13497aa88111';

        // Initialize CURL:
        $ch = curl_init('http://api.exchangeratesapi.io/v1/' . $endpoint . '?access_key=' . $access_key . '');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // Store the data:
        $json = curl_exec($ch);
        curl_close($ch);

        // Decode JSON response:
        $exchangeRates = json_decode($json, true);

        // Access the exchange rate values, e.g. GBP:
        $rates =  $exchangeRates['rates'];

        foreach ($rates as $countryCode => $rate) {
            $newCurrency = Currencies::where('country_code', $countryCode)->first();
            if (!$newCurrency) {
                $newCurrency = new Currencies();
            }

            $newCurrency->country_code = $countryCode;
            $newCurrency->rate = $rate;
            $newCurrency->save();
        }

        return $rates;
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/multicurrency-show",
     *      operationId="multiCurrencyshow",
     *      tags={"Multicurrency"},
     *      summary="show multicurrency api ",
     *      description="Returns response from goforumrah database",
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

    public function show()
    {
        $currencies = Currencies::get();
        return ResultHelpers::success($currencies, 200, true);
    }
}
