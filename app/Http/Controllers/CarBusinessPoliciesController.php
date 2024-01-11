<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

use App\Models\CarBusiness;
use App\Models\CarBusinessPoliciesDetails;
use App\Models\CarBusinessPoliciesInsurance;
use App\Models\CarBusinessPoliciesIndividual;
use App\Models\CarBusinessPoliciesCompany;

class CarBusinessPoliciesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/store-details",
     *      operationId="storeDetailsCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Store new or update car business policies details",
     *      description="Returns car business policies details data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>
                    <br> - <b>delete the object if don't want to update the data</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(property="policies_name", type="string", example="Policies Name"),
     *              @OA\Property(property="policies_description", type="string", example="Policies Description"),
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
    public function detailsStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'policies_name',
            'policies_description',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $policies_name = $requestData['policies_name'] ?? null;
        $policies_description = $requestData['policies_description'] ?? null;

        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);
        $car_business = CarBusiness::find($id_car_business);
        if (!$car_business) return ResultHelpers::errors('Car Business not found.', 400, false);

        $data = CarBusinessPoliciesDetails::where('id_car_business', $id_car_business)
            ->first();

        if(!$data){
            $data = new CarBusinessPoliciesDetails();
            $data->id_car_business = $id_car_business;
        }

        $policies_name && $data->policies_name = $policies_name;
        $policies_description && $data->policies_description = $policies_description;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/show-details",
     *      operationId="showDetailsCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Show new or update car business policies details",
     *      description="Returns car business policies details data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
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
    public function detailsShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        if (!$id_car_business) return ResultHelpers::errors('ID Car Business is required.', 400, false);

        $data = CarBusinessPoliciesDetails::where('id_car_business', $id_car_business)
            ->first();
        if(!$data){
            $data = new CarBusinessPoliciesDetails();
            $data->id_car_business = $id_car_business;
            $data->save();

            $data = CarBusinessPoliciesDetails::where('id_car_business', $id_car_business)
                ->first();
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/store-insurance",
     *      operationId="storeInsuranceCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Store new or update car business policies insurance",
     *      description="Returns car business policies insurance data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>(required)</b>
                    <br> - files is <b>array of base64 string datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(
     *                  property="files",
     *                  type="array",
     *                  example={"file1_base64", "file2_base64", "file3_base64"},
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
     *          description="Bad Request",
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
    public function insuranceStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'files',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $files = $requestData['files'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        if($files){
            foreach ($files as $key => $value) {
                try {
                    $data = new CarBusinessPoliciesInsurance();
                    $data->id_car_business = $id_car_business;
                    
                    $file_64 = $value; //your base64 encoded data
    
                    $extension = explode('/', explode(':', substr($file_64, 0, strpos($file_64, ';')))[1])[1];   // .jpg .png .pdf
    
                    $replace = substr($file_64, 0, strpos($file_64, ',')+1); 
    
                    // find substring fro replace here eg: data:file/png;base64,
    
                    $file = str_replace($replace, '', $file_64); 
    
                    $file = str_replace(' ', '+', $file); 
    
                    $file_name = Carbon::now()->timestamp.'-'.Str::random(10).'.'.$extension;
                    $file_path = 'car_business_policies_insurance/'.$file_name;
    
                    Storage::disk('public')->put($file_path, base64_decode($file));
                    $data->file = $file_path;
                    $data->save();

                } catch (\Throwable $th) {
                    throw $th;
                }
            }
        }

        return ResultHelpers::success('Success save policies insurance', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/show-insurance",
     *      operationId="showInsuranceCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Show business policies insurance",
     *      description="Returns business policies insurance data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
    public function insuranceShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        $data = CarBusinessPoliciesInsurance::where('id_car_business', $id_car_business)
            ->where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            if($value->file){
                $url_file = Storage::disk('public')->url($value->file);
                $value['file'] = $url_file;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/store-individual",
     *      operationId="storeIndividualCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Store new or update car business policies individual",
     *      description="Returns car business policies individual data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>(required)</b>
                    <br> - files is <b>array of base64 string datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(
     *                  property="files",
     *                  type="array",
     *                  example={"file1_base64", "file2_base64", "file3_base64"},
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
     *          description="Bad Request",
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
    public function individualStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'files',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $files = $requestData['files'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        if($files){
            foreach ($files as $key => $value) {
                try {
                    $data = new CarBusinessPoliciesIndividual();
                    $data->id_car_business = $id_car_business;
                    
                    $file_64 = $value; //your base64 encoded data
    
                    $extension = explode('/', explode(':', substr($file_64, 0, strpos($file_64, ';')))[1])[1];   // .jpg .png .pdf
    
                    $replace = substr($file_64, 0, strpos($file_64, ',')+1); 
    
                    // find substring fro replace here eg: data:file/png;base64,
    
                    $file = str_replace($replace, '', $file_64); 
    
                    $file = str_replace(' ', '+', $file); 
    
                    $file_name = Carbon::now()->timestamp.'-'.Str::random(10).'.'.$extension;
                    $file_path = 'car_business_policies_individual/'.$file_name;
    
                    Storage::disk('public')->put($file_path, base64_decode($file));
                    $data->file = $file_path;
                    $data->save();

                } catch (\Throwable $th) {
                    //throw $th;
                }
            }
        }

        return ResultHelpers::success('Success save policies individual', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/show-individual",
     *      operationId="showIndividualCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Show business policies individual",
     *      description="Returns business policies individual data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
    public function individualShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        $data = CarBusinessPoliciesIndividual::where('id_car_business', $id_car_business)
            ->where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            if($value->file){
                $url_file = Storage::disk('public')->url($value->file);
                $value['file'] = $url_file;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/store-company",
     *      operationId="storeCompanyCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Store new or update car business policies company",
     *      description="Returns car business policies company data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>(required)</b>
                    <br> - files is <b>array of base64 string datatype</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *              @OA\Property(
     *                  property="files",
     *                  type="array",
     *                  example={"file1_base64", "file2_base64", "file3_base64"},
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
     *          description="Bad Request",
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
    public function companyStore(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
            'files',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;
        $files = $requestData['files'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        if($files){
            foreach ($files as $key => $value) {
                try {
                    $data = new CarBusinessPoliciesCompany();
                    $data->id_car_business = $id_car_business;
                    
                    $file_64 = $value; //your base64 encoded data
    
                    $extension = explode('/', explode(':', substr($file_64, 0, strpos($file_64, ';')))[1])[1];   // .jpg .png .pdf
    
                    $replace = substr($file_64, 0, strpos($file_64, ',')+1); 
    
                    // find substring fro replace here eg: data:file/png;base64,
    
                    $file = str_replace($replace, '', $file_64); 
    
                    $file = str_replace(' ', '+', $file); 
    
                    $file_name = Carbon::now()->timestamp.'-'.Str::random(10).'.'.$extension;
                    $file_path = 'car_business_policies_company/'.$file_name;
    
                    Storage::disk('public')->put($file_path, base64_decode($file));
                    $data->file = $file_path;
                    $data->save();

                } catch (\Throwable $th) {
                    //throw $th;
                }
            }
        }

        return ResultHelpers::success('Success save policies company', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/car-business/policies/show-company",
     *      operationId="showCompanyCarBusinessPolicies",
     *      tags={"Car Business Policies"},
     *      summary="Show business policies company",
     *      description="Returns business policies company data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_car_business is <b>(required)</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_car_business", type="int", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
    public function companyShow(Request $request)
    {
        $requestData = $request->only([
            'id_car_business',
        ]);

        $id_car_business = $requestData['id_car_business'] ?? null;

        $car_business = CarBusiness::find($id_car_business);
        if(!$car_business) return ResultHelpers::errors('Data car business not found.', 400, false);

        $data = CarBusinessPoliciesCompany::where('id_car_business', $id_car_business)
            ->where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            if($value->file){
                $url_file = Storage::disk('public')->url($value->file);
                $value['file'] = $url_file;
            }
        }
        
        return ResultHelpers::success($data, 200, true);
    }
}
