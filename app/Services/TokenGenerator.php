<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Building;
use App\Models\Business;
use App\Models\BusinessPremissAssessment;
use App\Models\CapitalGainAssessment;
use App\Models\Corporate;
use App\Models\DeclerationRecord;
use App\Models\Employee;
use App\Models\FileProjection;
use App\Models\Land;
use App\Models\LandUseChargeAssessment;
use App\Models\MDAAssessment;
use App\Models\StampDutyAssessment;
use App\Models\TaxCertificate;
use App\Models\WHTAssessment;
use App\Models\WHTPaymentType;
use App\Models\WhtUpload;
use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class TokenGenerator
{
	/**
	 * get random string
	 * @param int $length length of the string
	 * 
	 * @return string
	 */
	public static final function randStr($length): string
	{
		$alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ' . bin2hex(random_bytes(24));
		$token = array();

		$alphaLength = strlen($alphabet) - 1;

		for ($i = 0; $i < $length; $i++) {
			$n = rand(0, $alphaLength);
			$token[] = $alphabet[$n];
		}

		return implode("", $token);
	}

	/**
	 * 
	 * get a random integer
	 * 
	 * @param $length number of digits
	 * 
	 * @return integer
	 */
	public static function randInt($length)
	{
		return rand(pow(10, $length - 1), pow(10, $length) - 1);
	}

	/**
	 * 
	 * generate taxpayer id
	 * 
	 * @return integer
	 */
	public static function makeTaxpayerId(bool $forCorporate = false): string
	{
		$exists = false;

		if ($forCorporate) {
			$taxpayerId = "CMP" . TokenGenerator::randInt(8);
			$exists = Corporate::where('taxpayer_id', $taxpayerId)->count() > 0;
		} else {
			$taxpayerId = "IND" . TokenGenerator::randInt(8);
			$exists = Employee::where('taxpayer_id', $taxpayerId)->count() > 0;
		}

		if ($exists) return TokenGenerator::makeTaxpayerId($forCorporate);
		else return $taxpayerId;
	}

	/**
	 * 
	 * generate assessment id
	 * 
	 * @return integer
	 */
	public static function makeAssessmentId(): string
	{
		$exists = false;
		$tempTaxpayerId = TokenGenerator::randInt(12) . "";
		$exists = Assessment::where('assessment_id', $tempTaxpayerId)->count() > 0;
		if ($exists) return TokenGenerator::makeAssessmentId();

		$taxpayerId = "";
		$tempTaxpayerIdArray = str_split($tempTaxpayerId);

		// separate with hyphen
		for ($i = 0; $i < count($tempTaxpayerIdArray); $i++) {
			if ($i > 0 && $i % 4 === 0) {
				$taxpayerId .= "-";
			}
			$taxpayerId .= $tempTaxpayerIdArray[$i];
		}

		return trim($taxpayerId, "-");
	}

	public static function generateProjectionId()
	{

		$nextId =  (FileProjection::max('id') + 1);

		$projectionId = "PRJ";

		$projectionIdLength = 15;

		for ($i = 0; $i < $projectionIdLength; $i++) {
			$projectionId .= "0";
			if (strlen($projectionId . $nextId) == $projectionIdLength) {
				$projectionId = $projectionId . $nextId;
				break;
			}
		}

		return $projectionId;
	}

	public static function taxCertificateId()
	{
		$tccId = "RAS-";

		$tccId = $tccId . self::randInt(11);

		if(TaxCertificate::where('tcc_number', $tccId)->count() > 0) {
			return self::taxCertificateId();
		}

		return $tccId;
	}

	public static function makeBusinessId()
	{
		$bizId = "BS-";

		$bizId = $bizId . self::randInt(8);

		if(Business::where('business_id', $bizId)->exists()) {
			return self::makeBusinessId();
		}

		return $bizId;
	}

	public static function makeLandId()
	{
		$bizId = "LD-";

		$bizId = $bizId . self::randInt(8);

		if(Land::where('land_id', $bizId)->count() > 0) {
			return self::makeLandId();
		}

		return $bizId;
	}
	public static function makebuildingId()
	{
		$bizId = "BD-";

		$bizId = $bizId . self::randInt(8);

		if(Building::where('building_id', $bizId)->count() > 0) {
			return self::makebuildingId();
		}

		return $bizId;
	}
	public static function makeWHTPaymentTypeID()
	{
		$wht = "WHT-";

		$wht = $wht . self::randInt(8);

		if(WHTPaymentType::where('wht_id', $wht)->count() > 0) {
			return self::makebuildingId();
		}

		return $wht;
	}

	public static function makeWHTUploadID()
	{
		$wht = "WHT-";

		$wht = $wht . self::randInt(8);

		if(WhtUpload::where('wht_upload_id', $wht)->count() > 0) {
			return self::makeWHTUploadID();
		}
		return $wht;
	}
	public static function makeWHTAssessmentID()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(WHTAssessment::where('wht_assessment_id', $id)->count() > 0) {
			return self::makeWHTAssessmentID();
		}
		return $id;
	}
	public static function makeStampduty()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(StampDutyAssessment::where('stamp_duty_assessment_id', $id)->count() > 0) {
			return self::makeStampduty();
		}
		return $id;
	}
	public static function makeMDAID()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(MDAAssessment::where('mda_assessment_id', $id)->count() > 0) {
			return self::makeMDAID();
		}
		return $id;
	}
	public static function makeLandUseChargeID()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(LandUseChargeAssessment::where('land_use_charge_assessment_id', $id)->count() > 0) {
			return self::makeLandUseChargeID();
		}
		return $id;
	}
	public static function makeBusinessPremiseID()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(BusinessPremissAssessment::where('business_premise_assessment_id', $id)->count() > 0) {
			return self::makeBusinessPremiseID();
		}
		return $id;
	}
	public static function makeCapitalGain()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(CapitalGainAssessment::where('capital_gain_assessment_id', $id)->count() > 0) {
			return self::makeCapitalGain();
		}
		return $id;
	}
	public static function makeWHTUniqueUploadID($sn,$amount,$paymentType,$collector_id)
	{
		$uenique = '';
        $input = $sn.$amount.$paymentType.$collector_id;
		$uenique .= md5($input);
		return $uenique;
	}
	public static function makeWHTUniqueAssessmentID($amount,$collector_id,$rowsCount=null)
	{
		$uenique = '';
        $input = $amount.$collector_id.$rowsCount;
		$uenique .= md5($input);
		return $uenique;
	}

	public static function makeDeclerationID()
	{
		$id = "";

		$id = $id . self::randInt(12);

		if(DeclerationRecord::where('decleration_id', $id)->count() > 0) {
			return self::makeDeclerationID();
		}
		return $id;		
	}

	public static function generateTCCTrackingNumber()
	{
		$tccTrackingNumberFromDB = DB::table('t_c_c_applications')
		->orderBy('created_at','DESC')->first();
		$trailingZeros =8;
		
		if($tccTrackingNumberFromDB){ 
			$tccTrackingID= $tccTrackingNumberFromDB->tcc_tracking_number;
			// start the seventh index from the value obtain from DB
			$extractedSerialNuberFromTrackingNumber = substr($tccTrackingID,6);
			$tccTrackingNumber = TokenGenerator::generateSerialNumber($extractedSerialNuberFromTrackingNumber,$trailingZeros);
		}else{
			$tccTrackingNumber = TokenGenerator::generateSerialNumber(0,$trailingZeros);
		}
		$applicationYear = Carbon::now()->year;
		$lastTwoDigitsInAYear = substr((string) $applicationYear,2);
		$tccTrackingCode = "RC-$lastTwoDigitsInAYear-";
		$tccTrackingNumber = $tccTrackingCode . $tccTrackingNumber;
		return $tccTrackingNumber;
	}
	public static function generateTCCNumber()
	{
		$tccNumberFromDB = DB::table('t_c_c_applications')
		->orderBy('created_at','DESC')->first();
		$trailingZeros = 7;
		if($tccNumberFromDB){ 
			$tccID= $tccNumberFromDB->tcc_number;
			// Remove the first seven string from the value obtain from DB
			$extractedSerialNuberFromTCCNumber = substr($tccID,12);
			$tccNumber = TokenGenerator::generateSerialNumber($extractedSerialNuberFromTCCNumber,$trailingZeros);
		}else{
			$tccNumber = TokenGenerator::generateSerialNumber(0,$trailingZeros);
		}
		$applicationYear = Carbon::now()->year;
		$lastTwoDigitsInAYear = substr((string) $applicationYear,2);
		$tccCode = "NSIR-TCC-$lastTwoDigitsInAYear-";
		$tccNumber = $tccCode . $tccNumber;
		return $tccNumber;
	}

	/**
	 * $numberLength is the length of the propose serial number
	 */
	public static function generateSerialNumber(string $serialNumber, int $numberLength)
	{
		$serial = "";
		for($i=0;$i<$numberLength;$i++){
          $serial = $serial."0";
		}

		if($serialNumber == 0){
		  $newString = substr($serial,0, strlen($serial)-1);

		  $serial  = (string)$newString . (string)1;

		}else{
		 $range= self::checkRange($serialNumber);
		 
		 $newSerialNumber = substr($serial,0,(strlen($serial)-$range));
		
		 $extractedValueFromDBPlusOne  = (int)$serialNumber + 1;
		  $serial  =    $newSerialNumber . (string) $extractedValueFromDBPlusOne;
		}
	 
		return $serial;
	  }
	 
	  public static function checkRange($number){
		$numberToInteger = (int) $number;
		$range = 0;
		  
		if($numberToInteger > 0 && $numberToInteger < 9){
		  $range=1;//unit
		}
		else if($numberToInteger >= 9 && $numberToInteger < 99){
		  $range=2;//tens
		}
		else if($numberToInteger >= 99 && $numberToInteger < 999){
		  $range=3;//hundrendth
		}
		else if($numberToInteger >= 999 && $numberToInteger < 9999){
		  $range=4;//units of thousand
		}
		else if($numberToInteger >= 9999 && $numberToInteger < 99999){
		  $range=5;//tens of thousands
		}
		else if($numberToInteger >= 99999 && $numberToInteger < 999999){
		  $range=6;//hundrenth of thounsand
		}
		else if($numberToInteger >= 999999 && $numberToInteger < 9999999){
		  $range=7;//unit of  millions
		}
		else if($numberToInteger >= 9999999 && $numberToInteger < 99999999){
		  $range=8;//tens of millions
		}
		else if($numberToInteger >= 99999999 && $numberToInteger < 999999999){
		  $range=9;//hundrenth of millions
		}
		else if($numberToInteger >= 999999999 &&  $numberToInteger < 9999999999){
		  $range=10;//unit of billions
		}
		else if($numberToInteger >= 9999999999 && $numberToInteger < 99999999999){
		  $range=11;//tens of billions
		}
		return $range;
	}

	public static function generateInvoiceID()
	{
		$invoiceIDFromDB = DB::table('invoices')
		->orderBy('created_at','DESC')->first();
		$trailingZeros =10;
		
		if($invoiceIDFromDB){ 
			$dbInvoiceID = $invoiceIDFromDB->invoice_number;
			$invoiceNumber = TokenGenerator::generateSerialNumber($dbInvoiceID,$trailingZeros);
		}else{
			$invoiceNumber = TokenGenerator::generateSerialNumber(0,$trailingZeros);
		}
		return $invoiceNumber;
	}
}
