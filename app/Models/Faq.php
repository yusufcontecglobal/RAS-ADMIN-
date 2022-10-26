<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Faq extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    // only these fields are accepted as input from client
    protected $fillable = ['question', 'answer', 'status', 'faq_category_id'];

    public static function questions()
    {
        return [
            'What is RAS portal?',
            'Type of taxes collected by RAS?',
            'How can I access the RAS platform?',
            'Who can register and access the RAS platform?',
            'Corporate Taxpayer’s Access Types ',
            'Individual Taxpayer Access Type',
            'What is the RAS Taxpayer ID and how do I get mine?',
            'What are the login credentials?',
            'What is an OTP (One Time Password) and when is it sent?',
            'I paused my registration before confirming my account or getting an OTP, can I continue from where I stopped?',
            'I cannot access my account and I am sure my password is correct, what should i do?',
            'Can I change my password?',
            'How can i change my email address?',
            'Can I randomly go to any RAS tax office to pay my tax?',
            'Will the Revenue board issue a receipt of payment?',
            'What are the available payment options',
            'Is the use of RAS application and its services compulsory?',
            'What are the benefits of using the RAS application?',
            'Is this e-Tax platform secure?',
            'What browser does the application work best on, or does it not matter?',
            'I\'m having difficulties using the application. Who can I contact for help?',
            'What is Pay-As-You-Earn (PAYE)?',
            'What is an Employee schedule?',
            'Can I use the same mobile number for all my employees when uploading a schedule?',
            'I kept getting an error message "this_is_an_invalid_file" when I tried uploading?',
            'What is CRA?',
            'What items are tax-exempt from my emolument?',
            'what rate is this application using to compute my PAYE taxes?',
            'What is a monthly assessment?',
            'What is the deadline for remittance of PAYE?',
            'Will I get an invoice?',
            'Can I file my annual returns and or annual projection manually at the tax office?',
            'What is the deadline for submitting annual returns?',
            'What is the deadline for submitting annual projection?',
            'Can i edit annual returns, projection, payment schedule and witholding after submission?',
            'What is a Reassessment?',
            'Appeal?',
            'Is there a penalty for failing to file my returns?',
            'I missed the deadline for filing annual returns or annual projection, Can I still file?',
            'What is Direct Assessment ?',
            'What is e-TCC ?',
            'What is Withholding Taxes?',
            'What is Capital Gains Tax (Individuals only)?',
            'What is Stamp Duty?',
            'What is Business Premises levy?'
        ];
    }

    public static function answers()
    {
        return [
            'RAS is an acronym for “REVENUE AUTOMATION SYSTEM”. The RAS platform is the online portal provided for taxpayers to fulfill their tax obligations and manage their tax accounts online. The portal is safe, secure, easy, convenient, and free.',
            '
            <ul>
                <li>Personal Income Tax <b>(P.A.Y.E and Direct Assessment)</b> from all residents of Nasarawa State</li>
                <li><b>Witholding Taxes</b> on all business/economic activities involving a second party who is not a corporate entity</li>
                <li><b>Business Premises levy</b> from all businesses and companies operating within the state (N10, 000 registration and N5, 000 renewal annually)</li>
                <li><b>Stamp Duty</b></li>
                <li><b>Capital Gains Tax</b></li>
            </ul>
            ',
            'Visit <a href="www.nsirs.ras.ng">www.nsirs.ras.ng</a>',
            'All Individuals and Corporate entities that qualify as taxpayers are encouraged to use the e-services',
            'There are three primary access types: 
            <ul>
                <li>Manager</li>
                <li>Editor</li>
                <li>Viewer</li>
            </ul>
            <p>
            A Manager is an employee of the company who is entrusted with the following responsibilites:
            <ul>
                <li>To have access to all of the company\'s tax information</li>
                <li>Generate assessment</li>
                <li>Review employee schedule / return  forwarded by Editor</li>
                <li>To manage the company\'s  profile</li>
                <li>To create/revoke access to any of the other company\'s access types above.</li>
            </ul>
            Please Note: Each company can only have ONE manager at a time. 
            </p>
            <p>
            An editor is an employee of the company who is entrusted with the responsibilites to:
            <ul>
                <li>Upload and forward employee schedule and returns to the manager</li>
                <li>To have access to specific company\'s tax information </li>
            </ul>
            </p>
            <p>
                A viewer is an employee of their company who has a read-only access to this portal.
             </p>',
            'By default an individual alone can have access to their own tax account.',
            'This is a system generated ID that is unique on the RAS application and cannot be changed . All taxpayers will be assigned this ID',
            'All registered taxpayers can register using their email address and the auto-generated password sent to them.',
            'This is a random six-digit number that is generated by the system when performing certain activities such as Registration, Sign-in, etc.  It will be sent to you via email to provide an extra level of authentication and will remain active for the duration of one session.',
            'Yes, on the signup page click on ‘Already registered, Get an OTP',
            'Call our contact centre on 081xxxxxxxx  or visit the nearest Tax Station.',
            'Yes. You can change your Password by clicking the "Change Password" button in the Profile Section of your RAS account. Any such change will be effective immediately',
            'Please visit or contact your  tax office',
            'No. For the sake of proper coordination, you have to visit only the tax office you are registered under. You can transfer your tax record to another tax office, in the Profile Section of your RAS account.',
            'Yes, once actual payment is made using any of the payment options, a receipt will be issued via email.',
            'Pay your tax through any of the following payment options: <br/>
            <ul>
                <li>Internet banking</li>
                <li>Pay at Bank</li>
                <li>USSD</li>
                <li>You can also pay tax in person at any of the tax offices. All you need is your invoice number</li>
                <li>etc.</li>
            </ul>',
            'No. Taxpayers have the option to go to their registered tax office to fulfill their tax obligation(s)',
            'It is a convenient method to pay,view and update your taxes. It saves time and you are able to access information regarding to everything tax',
            'Yes. No one sees your tax information except you, and the Board of Inland Revenue.',
            'This application is available and works on most browsers including Internet Explorer and Google Chrome',
            'If possible ,use the Contact Us function on the Website.',
            'PAYE is an acronym for “Pay as You Earn”. It is a method of collecting personal income tax from employees’ salaries and wages . All employers of labour are expected to deduct taxes from their employees and remit same to the tax authority on a monthly basis.',
            'It is a form that has to be filled by the company on behalf of its staff',
            'No. Each employee must have a unique mobile phone number as this application will not allow duplicated mobile numbers ',
            'You can only use the CSV format downloaded on our portal',
            'CRA is  an acronym for “Consolidated Relief Allowance”, which combines all previous reliefs (Housing, Meal, Utility, Transport, Leave allowances, etc) consolidated into a single relief of N200, 000 subject to a minimum of 1% of gross income (whichever is higher) plus 20% of the gross income',
            'The following items in the employee schedule sheet are tax exempt; 
            <ol>
                <li>CRA</li>
                <li>National Housing Fund (NHF)</li>
                <li>National Health Insurance Scheme (NHIS)</li>
                <li>National Pension Scheme</li>
            </ol>',
            'After the exemptions have been granted, the balance of income shall be taxed as specified in the following Sixth Schedule Table.
            <ol>
                <li>First N300,000 @7%</li>
                <li>Next N300,000 @ 11%</li>
                <li>Next N500,000 @ 15%</li>
                <li>Next N500,000 @19%</li>
                <li>Next N1,600,000 @ 21%</li>
                <li>Above N3, 200,000 @ 24%.</li>
            </ol>',
            'This is the computed PAYE tax for each employee and the group payable amount by the company for that month',
            'The due date for remittance of PAYE is 10th day of every succeeding month',
            'Yes, for every assessment generated, an invoice is issued to you describing the type of payment being made to a taxpayer',
            'Yes. Using this application is advised but optional. Kindly visit your registered tax office',
            'Every employer shall be required to file a return of all emoluments paid to its employees, not later than 31st January of every year in respect of all employees in its employment in the preceding year',
            'Every employer shall be required to file a return of all emoluments paid to its employees, not later than 31st March of every year in respect of all employees in its employment in the new year.',
            'No. Submitted records cannot be edited by tax payers.',
            'When a company files their annual returns, a comparison of amount payable ,amount paid and unpaid penalties is done. If any outstanding is not unpaid by taxpayer, a reassessment is sent to such company.',
            'This is an objection to outstanding amounts stated in a reassessment',
            'The penalty for failure to file returns according to the Personal Income Tax (Amendment) Act, 2011 is N500, 000 for corporate organizations and N50, 000 for individuals.',
            'Yes, you can. Please also check if a penalty has been issued for late filing',
            'Direct Assessment is an assessment raised directly on self-employed persons (eg. Professionals, Contractors, Traders, Landlords etc). The self employed person will without notice or demand, file a return of income earned in the preceding year using Tax Form A.',
            'e-TCC is an acronym for “Electronic Tax Clearance Certificate”.',
            'It is the specified amount deducted at source from payment accruing or made to individuals or corporate entities in respect of income receivable for service(s) rendered or from investment and remittance of same to the Relevant Tax Authority in line with the provisions of Personal Income Tax (PITA) and Companies Income Tax Acts (CITA).',
            'It is a tax on the profit made from the sale or exchange of capital assets like land shares, machinery.',
            'It is a tax imposed on legal instruments/documents executed by individuals, this tax is usually placed on the transfer of homes, buildings, copyrights, land, patents and securities.',
            'It is a tax on property used for the production of income including rental houses, office buildings, factories etc. Business premises amounts to N10,000 for registration and then N5,000 for renewal in subsequent years for urban areas and N2,000 / N1,000 respectively in rural areas.'
        ];
    }
}
