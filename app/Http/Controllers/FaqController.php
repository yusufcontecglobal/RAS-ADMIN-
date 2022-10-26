<?php

namespace App\Http\Controllers;

use App\Http\Resources\Faq as FaqResource;
use App\Models\Faq;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 
 * Handles CRUD operations for FAQ related actions
 */
class FaqController extends Controller
{
    public function __construct()
    {
        $this->logfile = 'log';
    }

    /**
     * 
     * get all FAQs
     * 
     */
    public function index(Request $request)
    {
        try {
            $data = json_decode(file_get_contents('php://input'), true);
            $apiData = json_encode($data);
            $logData['method'] = 'GET';
            $logData['url'] = url('/') . $_SERVER['REQUEST_URI'];
            $logData['header'] = array_change_key_case($request->header(), CASE_LOWER);
            $logData['_Service'] = 'Get All FAQ Records';
            $logData['Request'] = array('time' => date('Y-m-d H:i:s'), 'data' => $apiData);

            // fetch all records in the database
            $faqs = Faq::all();

            if (count($faqs->toArray()) > 0) {

                $response["response"] = $faqs->toArray();
                $response["message"]  = "Data Successfully display";
            } else {

                $response["response"] = false;
                $response["message"]  = "Some Error------";
            }

            $response["status"]   = true;
        } catch (Throwable $e) {
            $response["status"]   = false;
            $response["response"] = $e->getMessage();
            $response["message"]  = "Some Exception------";
        }

        $logData['Response'] = array('time' => date('Y-m-d H:i:s'), 'data' => json_encode($response));
        write_log($logData, $this->logfile);

        // echo json_encode($response);die;// causing tests to abort
        return response()->json($response);
    }

    /**
     * store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // input validation
        $validatedData = $request->validate([
            'question' => 'required|string',
            'answer' => 'required|string',
            'status' => 'required|boolean',
        ]);
        try {
            // $data = json_decode( file_get_contents('php://input'), true ); // this returning null
            $data = $validatedData;

            $apiData = json_encode($data);

            $logData['method'] = 'POST';
            $logData['url'] = url('/') . $_SERVER['REQUEST_URI'];
            $logData['header'] = array_change_key_case($request->header(), CASE_LOWER);
            $logData['_Service'] = 'Add FAQ Records';
            $logData['Request'] = array('time' => date('Y-m-d H:i:s'), 'data' => $apiData);

            $faqdata['question'] = $data['question'];
            $faqdata['answer'] = $data['answer'];
            $faqdata['status'] = 1;

            // create record in the database

            if (Faq::create($faqdata)) {
                $response["status"]   = true;
                $response["response"] = 'success';
                $response["message"]  = "FAQ Data Successfully inserted";
            } else {
                $response["status"]   = false;
                $response["response"] = false;
                $response["message"]  = "Some Error------";
            }
        } catch (Throwable $e) {
            $response["status"]   = false;
            $response["response"] = $e->getMessage();
            $response["message"]  = "Some Exception------";
        }

        $logData['Response'] = array('time' => date('Y-m-d H:i:s'), 'data' => json_encode($response));
        write_log($logData, $this->logfile);
        //Faq::with('audits');
        echo json_encode($response);
        die;
    }

    public function getFaqByCategory(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $response = DB::table('faq_categories')->get();  
            $status = true;
            $responseMessage = "ok";
            
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get FAQs by Category'));

        return response()->json($res);
    }
}
