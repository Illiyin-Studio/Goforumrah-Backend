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
     *      description="Returns response from rapid api",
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
        $curl = curl_init();

        // rates
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://currency-converter-pro1.p.rapidapi.com/latest-rates?base=USD",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => [
                "X-RapidAPI-Host: currency-converter-pro1.p.rapidapi.com",
                "X-RapidAPI-Key: 184e30a317msh7d0c89abfc5a1dap14030ejsn19885d2e736a"
            ],
        ]);

        $rates = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            return "cURL Error #:" . $err;
        }

        $rates = json_decode($rates, true);
        $rates =  $rates['result'];

        foreach ($rates as $countryCode => $rate) {
            $newCurrency = Currencies::where('country_code', $countryCode)->first();
            if (!$newCurrency) {
                $newCurrency = new Currencies();
            }

            $newCurrency->country_code = $countryCode;
            $newCurrency->rate = $rate;
            $newCurrency->save();
        }

        //currencies 
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://currency-converter-pro1.p.rapidapi.com/currencies",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => [
                "X-RapidAPI-Host: currency-converter-pro1.p.rapidapi.com",
                "X-RapidAPI-Key: 184e30a317msh7d0c89abfc5a1dap14030ejsn19885d2e736a"
            ],
        ]);

        $currencies = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            echo "cURL Error #:" . $err;
        }

        $currencies = json_decode($currencies, true);
        $currencies =  $currencies['result'];

        foreach ($currencies as $countryCode => $country) {
            $newCurrency = Currencies::where('country_code', $countryCode)->first();
            if ($newCurrency) {
                $newCurrency->country = $country;
                $newCurrency->save();
            }
        }

        return ResultHelpers::success(Currencies::where('soft_delete', 0)->get(), 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/multicurrency-check-currencies",
     *      operationId="multiCurrencyCheckCurrencies",
     *      tags={"Multicurrency"},
     *      summary="show multicurrency api ",
     *      description="Returns response from rapidapi",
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

    public function checkCurrencies()
    {
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://currency-converter-pro1.p.rapidapi.com/currencies",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => [
                "X-RapidAPI-Host: currency-converter-pro1.p.rapidapi.com",
                "X-RapidAPI-Key: 184e30a317msh7d0c89abfc5a1dap14030ejsn19885d2e736a"
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            echo "cURL Error #:" . $err;
        }

        $response = json_decode($response, true);
        $currencies =  $response['result'];

        return ResultHelpers::success($currencies, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/multicurrency-show-all",
     *      operationId="multiCurrencyshowAll",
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

    public function showAll()
    {
        $currencies = Currencies::get();
        return ResultHelpers::success($currencies, 200, true);
    }
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/multicurrency-show",
     *      operationId="multiCurrencyshow",
     *      tags={"Multicurrency"},
     *      summary="show multicurrency api ",
     *      description="Returns response from goforumrah database",
     *      @OA\RequestBody(
     *          description="<b>Note:</b>
                    <br> - get by id_currency or country code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_currency", type="int", example=1),
     *              @OA\Property(property="country_code", type="string", example="IDR"),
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
        $requestData = $request->only(['id_currency', 'country_code']);
        $id_currency = $requestData['id_currency'] ?? null;
        $country_code = $requestData['country_code'] ?? null;

        $currency = Currencies::where('soft_delete', 0)
            ->where(function ($query) use ($id_currency, $country_code) {
                $id_currency && $query->where('id_currency', $id_currency);
                $country_code && $query->where('country_code', $country_code);
            })->first();

        if (!$currency) return ResultHelpers::errors('currency not found', 400, false);

        return ResultHelpers::success($currency, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/multicurrency-convert",
     *      operationId="multiCurrencyConvert",
     *      tags={"Multicurrency"},
     *      summary="convert currency",
     *      description="Returns response  converted currency",
     *      @OA\RequestBody(
     *          description="<b>Note:</b>
                    <br> - check currency code before converting
                    <br> - amount default = 100",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="from", type="string", example="USD"),
     *              @OA\Property(property="to", type="string", example="IDR"),
     *              @OA\Property(property="amount", type="string", example="100"),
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

    public function convert(Request $request)
    {
        $requestData = $request->only([
            'to',
            'from',
            'amount'
        ]);

        $to = $requestData['to'] ?? null;
        $from = $requestData['from'] ?? null;
        $amount = $requestData['amount'] ?? 100;

        if (!$to || !$from) {
            return ResultHelpers::errors('to and from is required', 400, false);
        }

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://currency-converter-pro1.p.rapidapi.com/convert?from=$from&to=$to&amount=$amount",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => [
                "X-RapidAPI-Host: currency-converter-pro1.p.rapidapi.com",
                "X-RapidAPI-Key: 184e30a317msh7d0c89abfc5a1dap14030ejsn19885d2e736a"
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            return "cURL Error #:" . $err;
        } else {
            $response = json_decode($response, true);
            return $response;
        }
    }
}
