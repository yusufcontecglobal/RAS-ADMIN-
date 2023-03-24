<?php

namespace App\Http\Controllers;
use App\Http\Requests\StoreAnnualProjectionRequest;
use App\Models\FileProjection;
use App\User;
use Illuminate\Http\Request;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Models\FileProjectionComment;
use App\Services\AnnualProjectionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class FileProjectionController extends Controller
{
    private AnnualProjectionService $annualProjectionService;

    public function __construct(AnnualProjectionService $annualProjectionService)
    {
        $this->annualProjectionService = $annualProjectionService;
    }
    /**
     * Display a listing of the file projections.
     *
     * @return \Illuminate\Http\Response
     */
    public function getProjections(Request $request)
    {
        return response()->json($this->annualProjectionService->getProjections($request));
    }

    public function getUnapprovedProjections(Request $request)
    {
        $response = [];
        $error = null;
        $status = false;
        $responseMessage = '';
        $business_id =null;
        $user = User::find(auth()->id());
        
        $request->validate([
            'projection_year' => 'nullable|digits:4|integer|min:1900|max:' . (date('Y')),
            'annual_projection_id' => 'required|string|exists:file_projections,annual_projection_id',
            'business_id'  => ['nullable','integer','exists:businesses,id'],
        ]);

        if($request->business_id){
            $request->merge(['business_id'=>$request->business_id]);
        }else{
          $fileProjectionData = FileProjection::where([
              'annual_projection_id'=>$request->annual_projection_id,
              'file_projection_status'=> "0",
              ])->first();
          if($fileProjectionData){
              $request->merge(['business_id'=>$fileProjectionData->business_id]);
          }
        }
       
        if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
            $request->merge([
                'corporate_id' => auth()->user()->corporate_id
            ]);
        }

        try {

            $response["data"] = DB::table('file_projections')
                ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
                ->leftJoin('businesses', 'file_projections.business_id', '=', 'businesses.id')
                ->leftJoin('employees', 'file_projections.employee_id', '=', 'employees.id')
                ->leftJoin('tax_offices', 'file_projections.tax_office_id', '=', 'tax_offices.id')
                ->where([
                     'file_projections.file_projection_status' => '0', 
                     'file_projections.annual_projection_id' => $request->annual_projection_id,
                      ])
                ->select(
                       'file_projections.projection_id',
                        'file_projections.annual_projection_id',
                        'employees.first_name',
                        'employees.last_name',
                        'employees.title',
                        'employees.nationality',
                        'employees.email',
                        'employees.bvn',
                        'employees.tin',
                        'employees.taxpayer_id',
                        'employees.designation',              
                        'file_projections.employee_id',
                        'file_projections.corporate_id as corporate_id',
                        'file_projections.created_by_app_id as app_id',
                        'corporates.company_name as company_name',
                        'corporates.tax_office_id',
                        'file_projections.projection_year',
                        'file_projections.month',
                        'file_projections.gross_income',
                        DB::raw('file_projections.basic + file_projections.rent + file_projections.other_income + file_projections.transport  as total_income'),
                        'file_projections.file_projection_status',
                        'file_projections.forwarded_to',
                        'file_projections.date_forwarded',
                        'file_projections.created_at',
                        'businesses.business_name',
                        'businesses.business_id',
                        "businesses.id as business_primary_id",
                );
            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
            
                $response["data"]->where([
                       'file_projections.corporate_id' => $request->corporate_id,
                        'file_projections.business_id' => $request->business_id]);  
            } 
            else if ($user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer') || $user->hasRole("revenue_manager")) {
                $response["data"]->where([
                    // 'file_projections.tax_office_id' => $user->tax_office_id,
                     'corporates.tax_office_id' => $user->tax_office_id,
                ]);
            } 
            else if ($user->hasRole('revenue_super_admin') ) {
                $response["data"] = $response['data'];
                     
            } 
           //check for what the user is querying for using these filter
        
            if ($request->has('projection_id') && $request->projection_id != '') {
                $response["data"]->where('file_projections.projection_id', '=', $request->projection_id);
            }
            if ($request->has('email') && $request->email != '') {
                $response["data"]->where('employees.email', '=', $request->email);
            }
            if ($request->has('bvn') && $request->bvn != '') {
                $response["data"]->where('employees.bvn', '=', $request->bvn);
            }

            if ($request->has('app_id') && $request->app_id != '') {
                $response["data"]->where('file_projections.created_by_app_id', '=', $request->app_id);
            }
            if ($request->has('month') && $request->month !='') {
                
                $response["data"]->where('file_projections.month', '=', $request->month);
            }
            if ($request->has('company_name') && $request->company_name != '') {
                $response["data"]->where('corporates.company_name', 'LIKE', '%' . $request->company_name . '%');
            }
            if ($request->has('corporate_id') && $request->corporate_id != '') {
                $response["data"]->where('file_projections.corporate_id', '=', $request->corporate_id);
            }
            if (($request->has('date_from') && $request->date_from != '') || ($request->has('date_to') && $request->date_to != '')) {
                $response["data"]->whereBetween('file_projections.created_at', [$request->date_from, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
            }
            if($request->business_id){
                $response['data']->where(['file_projections.business_id' => $request->business_id,]);
            }
            if($request->projection_year){
                $response['data']->where(['file_projections.projection_year' => $request->projection_year,]);
            }
             //check if any record was found from the query
            if ($response["data"]->count() < 1) {
                $responseMessage = "No record found for your query";
            }  else {
                    $response["data"] = $response["data"]->latest('file_projections.created_at')->paginate($request->has('per_page') ? (int)$request->per_page : $response["data"]->count());

                    $response["comments"] = FileProjectionComment::where(['file_projection_comments.corporate_id' => $request->corporate_id, 'file_projection_comments.file_projection_status' => '0', 'file_projection_comments.projection_year' => $request->projection_year, 'file_projection_comments.created_by_app_id' => $user->application_id])->latest('file_projection_comments.created_at')->get();

                    $status = true;
                    $responseMessage = "Records fetched successfully";
                }
            // }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response ? $response : null);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Unapproved File Projections'));

        return response()->json($res);
    }

    public function getUnapprovedProjectionRecord(Request $request)
    {
    
        $response = [];
        $error = null;
        $status = false;

        $user = User::find(auth()->id());

        try {

            $response = DB::table('file_projections')
                ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
                ->leftJoin('businesses', 'file_projections.business_id', '=', 'businesses.id')
                ->leftJoin('employees', 'file_projections.employee_id', '=', 'employees.id')
                ->select(
                    "file_projections.annual_projection_id",
                        "file_projections.corporate_id as corporate_id",
                        "file_projections.created_by_app_id as app_id",
                        "corporates.company_name as company_name",
                        "corporates.taxpayer_id",
                        "file_projections.projection_year",
                        "file_projections.file_projection_status",
                        "file_projections.forwarded_to",
                        "file_projections.date_forwarded",
                        "file_projections.created_at",
                        DB::raw('count(distinct employees.id) as employees_count'),
                        "businesses.business_id",
                        "businesses.business_name",
                        "businesses.id as business_primary_id",
                )->groupBy('file_projections.annual_projection_id')
                ->orderBy('file_projections.created_at',"DESC")
                ;

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response->where(['file_projection_status' => '0', 'file_projections.corporate_id' => $user->corporate_id]);
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response->where(['file_projection_status' => '0', 'corporates.tax_office_id' => $user->tax_office_id]);
            } else {
                $response->where(['file_projection_status' => '0']);
            }

            if ($response->count() < 1) {
                $response = "failure";
                $responseMessage = "No record found";
            } else {

                if ($request->has('projection_year') && $request->projection_year != '') {
                    $response->where('file_projections.projection_year', '=', $request->projection_year);
                }
                if ($request->has('app_id') && $request->app_id != '') {
                    $response->where('file_projections.created_by_app_id', '=', $request->app_id);
                }
                if ($request->has('company_name') && $request->company_name != '') {
                    $response->where('corporates.company_name', 'LIKE', '%' . $request->company_name . '%');
                }
                if ($request->has('corporate_id') && $request->corporate_id != '') {
                    $response->where('file_projections.corporate_id', '=', $request->corporate_id);
                }
                if (($request->has('date_from') && $request->date_from != '') || ($request->has('date_to') && $request->date_to != '')) {
                    $response->whereBetween('file_projections.created_at', [$request->date_from, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
                }

                if ($request->per_page) {
                    $response = $response->paginate((int)$request->per_page);
                } else {
                    $response = $response->get();
                }



                $status = true;
                $responseMessage = "Records fetched successfully";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Unapproved File Projections on Yearly Basis'));
        return response()->json($res);
    }

    /**
     * Get a single projection by a corporate and a business
     */

    public function singleProjection(Request $request, $id){
        return  $this->annualProjectionService->singleProjection($request,$id);
    }

    /**
     * Store a new file projection
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreAnnualProjectionRequest $request)
    {
        return response()->json($this->annualProjectionService->store($request));
    }

    public function getAllProjectionsByCorporates(Request $request)
   {
       return  response()->json($this->annualProjectionService->getAllProjectionsByCorporates($request));
   }
}
