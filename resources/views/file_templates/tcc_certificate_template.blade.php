<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="text/html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Clearance Certificate</title>

    <style>
        table {
            font-size: 11px !important;
        }

        body {
            background: #eeeeee !important;
        }

    </style>

</head>

<body>
    <table border="0" align="center">

        <tr>
            <td>
                <table border="0" width="100%" cellpadding="15" style="font-family: 'Calibri'">
                    <tr>
                        <td width='30%' align="left" style="font-size: 14px;">
                            <strong>REV. 15A </strong>
                        </td>
                        <td width='40%' align="center">
                            <img src="{{ asset('/images/ng_coat_of_arms.png') }}" width="150" />
                        </td>
                        <td width='30%' align="right" style="font-size: 14px;">
                            <strong>TCC NO: {{ $application->tcc_tracking_number }}</strong>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>


        <tr>
            <td>
                <table border="0" width="100%" cellpadding="15" style="font-family: 'Calibri'">
                    <tr>
                        <td align="left">
                        </td>
                        <td align="center">
                            <p>NASARAWA STATE OF NIGERIA</p>
                            <p> <strong>MINISTRY OF FINANCE, BOARD OF INTERNAL REVENUE</strong></p>
                            <p>PRIVATE MAIL BAG No. 47, LAFIA</p>
                        </td>
                        <td align="right">
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" width="100%" cellpadding="15">
                    <tr>
                        <td align="left"><strong>TAXPAYER RIN: {{ $application->taxpayer_id }}</strong>
                        </td>
                        <td align="center"> </td>
                        <td align="right"></td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" align="left" cellpadding="15">
                    <tr>
                        <td align="center">


                            <table border="0">

                                <tr>
                                    <td align="center" colspan="2">
                                        <strong>INCOME TAX CLEARANCE CERTIFICATE</strong>
                                    </td>
                                </tr>

                                <tr>
                                    <td width="25%">
                                        THIS IS TO CERTIFY THAT:
                                    </td>
                                    <td width="75%">
                                        {{ $taxpayer_info->first_name }} {{ $taxpayer_info->surname }}
                                        {{-- ......................................................................................................................................................................................... --}}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="25%">
                                        Alhaji/Mr/Mrs/Miss/Madam:
                                    </td>
                                    <td width="75%">
                                        {{ $taxpayer_info->title }}
                                        {{-- ......................................................................................................................................................................................... --}}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="25%">of</td>
                                    <td width="75%">
                                        {{ $taxpayer_info->home_address }}
                                        {{-- ......................................................................................................................................................................................... --}}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        was settled his/her income tax assessments for the past three years i.e
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        @foreach ($tax_records as $taxrecord)
                                            {{ $taxrecord->tax_year }}
                                            @if (!$loop->last)
                                                ,
                                            @endif
                                        @endforeach
                                        {{-- 20 ....................., 20 ....................., 20 ..................... --}}
                                    </td>
                                </tr>
                            </table>


                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" align="left" cellpadding="15" style="margin-top: 8rem;">
                    <tr>
                        <td align="center" valign="top">
                            <table border="0">
                                <tr>
                                    <td align="left">
                                        2. Details of his/her assessments are as follows:
                                    </td>
                                </tr>

                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" width="100%" align="left" cellpadding="15" style="height: 100px; margin-top:10rem;">
                    <tr>
                        <td align="center" valign="top">
                            <table border="0" width="100%" style="border: 1px solid;">

                                <tr>
                                    <td width="40%">
                                    </td>

                                    @foreach ($tax_records as $taxrecord)
                                        <td>
                                            {{ $taxrecord->tax_year }}
                                        </td>
                                    @endforeach

                                    {{-- <td>
                                        20......................
                                    </td>
                                    <td>
                                        20......................
                                    </td>
                                    <td>
                                        20......................
                                    </td> --}}

                                </tr>


                                <tr>
                                    <td>
                                        Total Income ........... ........... ...........
                                    </td>
                                    @foreach ($tax_records as $taxrecord)
                                        <td>
                                            N{{ number_format($taxrecord->total_income, 2) }}
                                        </td>
                                    @endforeach
                                    {{-- <td>
                                        ..........................
                                    </td>
                                    <td>
                                        ..........................
                                    </td>
                                    <td>
                                        ..........................
                                    </td> --}}
                                </tr>

                                <tr>
                                    <td>
                                        Tax Paid ........... ........... ..................
                                    </td>
                                    @foreach ($tax_records as $taxrecord)
                                        <td>
                                            N{{ number_format($taxrecord->total_tax_paid, 2) }}
                                        </td>
                                    @endforeach
                                    {{-- <td>
                                        ..........................
                                    </td>
                                    <td>
                                        ..........................
                                    </td>
                                    <td>
                                        ..........................
                                    </td> --}}
                                </tr>

                                <tr>
                                    <td>
                                        No. and Date of Tax Receipt Issued ......
                                    </td>
                                    <td>
                                        ......................
                                    </td>
                                    <td>
                                        ......................
                                    </td>
                                    <td>
                                        ......................
                                    </td>
                                </tr>


                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" align="left" cellpadding="15" style="margin-top:16rem;">
                    <tr>
                        <td align="center" valign="top">
                            <table border="0">
                                <tr>
                                    <td width="20%">
                                        3. Sources of Income:
                                    </td>
                                    <td width="80%">
                                        @foreach ($income_sources['business_income'] as $businessincome)
                                            {{ $businessincome->business_name }}
                                            @if (!$loop->last)
                                                ,
                                            @endif
                                        @endforeach
                                        {{-- ........................................................................................................................................................................................................ --}}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="20%">
                                    </td>
                                    <td width="80%">
                                        @foreach ($income_sources['employment_income'] as $employmentincome)
                                            {{ $employmentincome->business_name }}
                                            @if (!$loop->last)
                                                ,
                                            @endif
                                        @endforeach
                                        {{-- ........................................................................................................................................................................................................ --}}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" align="left" cellpadding="15" style="margin-top:20rem;">
                    <tr>
                        <td align="center" valign="top">
                            <table border="0">

                                <tr>
                                    <td width="25%">
                                        4. This certificate expires on:
                                    </td>
                                    <td width="75%">
                                        31st DEC, {{ $application->application_year }}
                                        {{-- .......................................................................................................................................................................................... --}}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="25%">
                                    </td>
                                    <td width="75%">
                                        {{-- .......................................................................................................................................................................................... --}}
                                    </td>
                                </tr>

                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table border="0" align="center" cellpadding="15" style="margin-top:24rem;">
                    <tr>
                        <td align="left" valign="top">
                            <table border="0">
                                <tr>
                                    <td align="left">
                                        <i>Prepared by</i>
                                    </td>
                                    <td align="left">
                                        Head of Station
                                        {{-- ................................................................. --}}
                                    </td>
                                </tr>
                                <tr>
                                    <td align="left">
                                        <i>Name</i>
                                    </td>
                                    <td align="left">
                                        @if ($head_of_station_info)
                                            {{ $head_of_station_info->name }}
                                        @endif
                                        {{-- ................................................................. --}}
                                    </td>
                                </tr>
                                <tr>
                                    <td align="left">
                                        <i>Rank</i>
                                    </td>
                                    <td align="left">
                                        Director of Revenue: Executive Chairman
                                        {{-- ................................................................. --}}
                                    </td>
                                </tr>
                            </table>
                        </td>

                        <td align="center" valign="top"></td>
                        <td align="center" valign="top"></td>
                        <td align="center" valign="top"></td>

                        <td align="right" valign="top">
                            <table border="0">
                                <tr>
                                    <td align="left">
                                        {{-- .................................................................... --}}
                                    </td>


                                </tr>
                                <tr>
                                    <td align="center">
                                        <i>Director of Revenue</i>
                                        <br /><i>Nasarawa State</i>
                                    </td>
                                </tr>
                                <tr>
                                    <td align="left">
                                        Date {{ now()->parse($application->updated_at)->format('jS F, Y') }}
                                        {{-- Date ...................................................... --}}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

    </table>

</body>

</html>
