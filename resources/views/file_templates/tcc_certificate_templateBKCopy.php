<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Clearance Certificate</title>

    <style>
        table {
            font-size: 11px !important;
        }

    </style>

</head>

<body>

    <table border="0" width="100%" align="left" cellpadding="15">
        <tr>
            <td>

                <table border="0" width="100%"" align=" left">
                    {{-- <tr>
                        <td colspan="4"><strong>Date: {{ $application->application_date }} </strong></td>
                    </tr> --}}
                    <tr><td colspan="4"><strong></strong></td></tr>
                    <tr>
                        <td colspan="4"><strong>TAXPAYER DETAILS </strong></td>
                    </tr>
                    <tr>
                        <td>Name:<br>
                            Taxpayer ID:<br>
                        </td>
                        <td>
                            {{ $taxpayer_info->first_name }} {{ $taxpayer_info->surname }} <br>
                            {{ $application->taxpayer_id }} <br>
                        </td>
                        <td align="right"> </td>
                        <td> </td>
                    </tr>
                    <tr>
                        <td>
                            Sex: <br>
                            Address: <br>
                            Phone no: <br>
                            Email: <br>
                            Nationality: <br>
                        </td>

                        <td colspan="3">
                            {{ $taxpayer_info->gender }} <br>
                            {{ $taxpayer_info->home_address }} <br>
                            {{ $taxpayer_info->phone }} <br>
                            {{ $taxpayer_info->email }} <br>
                            {{ $taxpayer_info->nationality }} <br>

                        </td>

                    </tr>

                    <tr>
                        <td colspan="4"></td>
                    </tr>

                    <tr>
                        <td colspan="4"><strong>APPLICATION DETAILS </strong></td>
                    </tr>
                    <tr>
                        <td>
                            Tracking Number: <br>
                            Status: <br>
                            Year: <br>
                            Date: <br>
                        </td>

                        <td colspan="3">
                            {{ $application->tcc_tracking_number }} <br>
                            {{ $application->application_status }} <br>
                            {{ $application->application_year }} <br>
                            {{ $application->application_date }} <br>
                        </td>

                    </tr>

                    <tr>
                        <td colspan="4"></td>
                    </tr>

                    <tr>
                        <td colspan="4"><strong>TAX RECORDS </strong></td>
                    </tr>

                    <tr>
                        <td>Tax Year</td>
                        <td>Total Income</td>
                        <td>Total Tax Due</td>
                        <td>Total Tax Paid</td>
                    </tr>
                    @foreach ($tax_records as $taxrecord)
                        <tr>
                            <td>{{ $taxrecord->tax_year }} </td>
                            <td>{{ $taxrecord->total_tax_income }} </td>
                            <td>{{ $taxrecord->total_tax_due }} </td>
                            <td>{{ $taxrecord->total_tax_paid }} </td>
                        </tr>
                    @endforeach
                </table>

            </td>

        </tr>
    </table>

</body>

</html>
