<?php

namespace App\Models;

use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Error;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use OwenIt\Auditing\Contracts\Auditable;
use Throwable;

class EmailTemplate extends Model 
implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = ['name', 'subject', 'content'];

    /**
     * parse data and return the parsed data
     * 
     * @param $data to parse
     * @return array of error message if any and parsed data
     * 
     */
    public function parse($data): array {

        $errorMessage = null;
        $parsed = null;

        try {
            $parsed = preg_replace_callback('/{{(.*?)}}/', function ($matches) use ($data) {
                list($shortCode, $index) = $matches;
    
                if( isset($data[$index]) ) {
                    return $data[$index];
                } else {
                    throw new Exception("invalid or no data for shortcode {$shortCode}");
                }
    
            }, $this->content);
    
        } catch(Throwable $e) {
            $errorMessage = $e->getMessage();
        }

        return ['errorMessage' => $errorMessage, 'data' => $parsed];
    }
}
