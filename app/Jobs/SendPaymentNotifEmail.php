<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendPaymentNotifEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Invoice $invoice;
    protected string $paymentRef;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(Invoice $invoice, $paymentRef)
    {
        $this->invoice = $invoice;
        $this->paymentRef = $paymentRef;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $corporate = $this->invoice->corporate;
        $individual = $this->invoice->individual;
        
        $email = $individual ? $individual->email : $corporate->email; 
        $name = $individual ? $individual->first_name : $corporate->company_name; 
        
        // notify of transaction via email
        $sendMail = EmailUtils::sendEmail(
            config('mail.from.address'),
            $email,
            'payment_success',
            [
                'name' => $name,
                'amount_paid' => $this->invoice->amount_paid,
                'invoice_link' => $this->invoice->invoice_preview_url,
                'transaction_ref' => $this->paymentRef,
                'link' =>  url(config('const.appHomeUrl')),
                'taxpayer_id' => $corporate ? $corporate->taxpayer_id : $individual->taxpayer_id,
                'image_1' => 'images/email/logo.jpg',
                'image_2' => 'images/email/banner.jpg'
            ]
        );

        $res = AppHttpUtils::responseStructure($sendMail['message'], $sendMail['status'], null);
        write_log(LogUtils::getLogData(new Request(), $res, 'SendPaymentNotifEmail'));
    }
}
