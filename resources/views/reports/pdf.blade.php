<!DOCTYPE html>
<html>

<head>
    <title>Web Ranking Report</title>
    <style>
        @page {
            size: letter;
            margin-top: 0;
            margin-bottom: 0;
            margin-left: 0;
            margin-right: 0;
            padding: 0;
        }

        @font-face {
            font-family: 'Heebo';
           src: url({{public_path('/fonts/Heebo-Light.ttf')}}) format('truetype');
        font-weight: 300;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-ExtraLight.ttf')}}) format('truetype');
        font-weight: 200;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-ExtraBold.ttf')}}) format('truetype');
        font-weight: bold;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-Bold.ttf')}}) format('truetype');
        font-weight: bold;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-SemiBold.ttf')}}) format('truetype');
        font-weight: 600;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-Medium.ttf')}}) format('truetype');
        font-weight: 500;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-Regular.ttf')}}) format('truetype');
        font-weight: normal;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-Black.ttf')}}) format('truetype');
        font-weight: 900;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Heebo';
            src: url({{public_path('/fonts/Heebo-Thin.ttf')}}) format('truetype');
        font-weight: 100;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-ExtraBold.ttf')}}) format('truetype');
        font-weight: bold;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans bold';
            src: url({{public_path('/fonts/PlusJakartaSans-Bold.ttf')}}) format('truetype');
        font-weight: bold;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-BoldItalic.ttf')}}) format('truetype');
        font-weight: bold;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-Light.ttf')}}) format('truetype');
        font-weight: 300;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-ExtraLightItalic.ttf')}}) format('truetype');
        font-weight: 200;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-Medium.ttf')}}) format('truetype');
        font-weight: 500;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-ExtraBoldItalic.ttf')}}) format('truetype');
        font-weight: bold;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-Italic.ttf')}}) format('truetype');
        font-weight: normal;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-ExtraLight.ttf')}}) format('truetype');
        font-weight: 200;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-LightItalic.ttf')}}) format('truetype');
        font-weight: 300;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-MediumItalic.ttf')}}) format('truetype');
        font-weight: 500;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-SemiBoldItalic.ttf')}}) format('truetype');
        font-weight: 600;
        font-style: italic;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-Regular.ttf')}}) format('truetype');
        font-weight: normal;
        font-style: normal;
        font-display: swap;
        }

        @font-face {
            font-family: 'Plus Jakarta Sans';
            src: url({{public_path('/fonts/PlusJakartaSans-SemiBold.ttf')}}) format('truetype');
        font-weight: 600;
        font-style: normal;
        font-display: swap;
        }

        p,
        li,
        strong {
            font-family: 'Heebo';
            margin: 0;
            line-height: 14px;
            font-size: 14px;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: 'Plus Jakarta Sans bold';
            font-weight: bold;
        }

        .page-break {
            page-break-after: always;
        }

        .text-white {
            color: #fff;
        }

        .text-secondary {
            color: #FCD16E !important;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .w100 {
            width: 100%;
        }

        .block {
            display: block;
        }

        .page-body {
            position: relative;
        }

        #overlay {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            background-image: url("data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/pdfcover.png'))) }}");
            background-position: center;
            background-repeat: no-repeat;
            z-index: -1;
            background-size: cover;
        }

        #content {
            padding: 25% 12.5% 12% 12.5%;
        }

        .container {
            padding: 0 12.5%;
            position: relative;
        }

        .logo-wrapper {
            position: absolute;
            display: block;
            width: 280px;
            margin: 0;
            top: 1in;
            left: 0.5in;
        }

        .cover-details {
            position: absolute;
            display: block;
            top: 40%;
            left: 1in;
        }

        .cover-details h1 {
            margin: 0;
            font-size: 38px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        p.cover-details,
        a.cover-details {
            font-size: 24px;
            margin: 0;
            text-decoration: none;
        }

        .cover-details p.date {
            margin-top: 30px;
        }

        .cover-footer {
            position: absolute;
            bottom: 1in;
            /* 1.5 inches from bottom of the page */
            right: 1in;
            text-align: right;
        }

        .cover-footer a,
        .cover-footer p {
            color: #0A0A0A;
            font-size: 16px;
            line-height: 16px;
            text-decoration: none;
            margin: 0;
        }

        .inline-item {
            display: inline-block;
        }

        .inline-wrap {
            font-size: 16px;
        }

        .inline-item.titleF {
            font-weight: 700;
            width: 200px;
        }

        .v-bottom {
            vertical-align: bottom;
        }

        .page-header p,
        .page-footer p {
            color: #52524E;
            font-size: 12px;
            line-height: 14px;
        }

        .page-footer {
            position: absolute;
            bottom: 50px;
            width: 75%;
        }

        .letterhead {
            text-align: justify;
            margin-top: 50px;
        }

        .letterhead p {
            margin-bottom: 10px;
        }

        .main-head p {
            font-size: 22px;
            margin-bottom: 10px;
        }

        .main-page {
            margin-top: 30px;
        }

        .main-head.left-head {
            width: 35%;
        }

        .main-head.right-head {
            width: 65%;
        }

        .main-head.right-head p {
            font-weight: 700;
        }

        .main-head.right-head p .normal {
            font-weight: normal;
        }

        .main-table {
            margin-top: 20px;
        }

        .main-table td {
            vertical-align: top;
        }

        .main-head.sub p {
            font-size: 16px;
            font-weight: normal !important;
            margin-bottom: 5px;
        }

        .bedge-data {
            margin-top: 50px;
        }

        .bedge-data ul {
            padding: 0;
            margin: 0;
        }

        .bedge-data ul li {
            font-size: 8px;
            line-height: 8px;
            margin: 0;
            list-style-position: inside;
        }

        .bedge-data img {
            width: 100%;
        }

        .mthader p {
            font-family: 'Plus Jakarta Sans bold';
            margin: 0;
            padding: 0;
            font-size: 14px;
            font-weight: bold;

        }

        .result-table,
        .perfectbsiness-area {
            margin-top: 30px;
        }

        .msubhed {
            background: #E4E4E0;
        }

        .msubhed p {
            font-family: 'Plus Jakarta Sans bold';
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #0A0A0A;
            margin: 0;
            padding: 0;
        }

        .stbl-wrap p {
            font-family: 'Heebo';
            margin: 0;
            padding: 0;
            font-size: 12px;
            color: #000;
        }

        .perfectbsiness-area h1 {
            font-weight: 700;
            font-size: 36px;
            color: #0A0A0A;
            font-family: 'Plus Jakarta Sans bold';
            width: 90%;
            margin: auto;
        }

        .perfectbsiness-area h3 {
            font-family: 'Plus Jakarta Sans bold';
            font-weight: 400;
            color: #0A0A0A;
        }

        .perfectbsiness-area p,
        .perfectbsiness-area ul {
            font-family: 'Heebo';
            font-size: 14px;
            margin-bottom: 5px;
        }

        hr {
            border-color: #000;
            display: block;
            border-width: 1px;
        }
    </style>
</head>

<body>
    @php
    $page = 1;
    @endphp
    <div id="page-body">
        <div id="overlay"></div>
        <div id="content">
            <div class="logo-wrapper">
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/uploads/brand/white-stacked-tagline.png'))) }}"
                    alt="Logo" width="280px">
            </div>
            <div class="cover-details">
                <h1 class="text-white">Web Ranking Report</h1>
                <h2 class="text-secondary">
                    {{ $report->url }}<br />
                    {{$report->contact_name}}
                </h2>
                <h2 class="text-white" style="margin: 10, 0, 0, 0;">
                    {{$report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format('F j, Y') }}
                </h2>
            </div>
            <div class="cover-footer text-right">
                <a href="tel:+919624052424" class="w100" style="font-size: 16px;">+91 96240 52424</a><br />
                <a href="https://www.crayonwebstudio.com" class="w100" style="font-size: 16px;">www.crayonwebstudio.com</a><br />
                <a href="mailto:info@crayonwebstudio.com" class="w100" style="font-size: 16px;">info@crayonwebstudio.com</a><br />
                <a href="https://www.crayonwebstudio.com" class="w100" style="font-size: 16px;">319, 3rd Floor, Sagar Complex, Jasonath Chowk</a><br />
                <a href="https://www.crayonwebstudio.com" class="w100" style="font-size: 16px;">Bhavnagar 364001, Gujarat, India</a>
            </div>
        </div>
    </div>
    <div class="page-break"></div>
    @php
    $page = $page + 1;
    @endphp
    <div class="container letterhead-section">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>Web Ranking Report</p>
                        <p> {{$report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format('F j, Y') }}
                        </p>
                    </td>
                </tr>
            </table>
        </div>
        <div class="letterhead">
            {!!html_entity_decode($report_letter)!!}
        </div>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="page-break"></div>
    @php
    $page = $page + 1;
    @endphp
    <div class="container main-page-section">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>Web Ranking Report</p>
                        <p> {{$report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format('F j, Y') }}
                        </p>
                    </td>
                </tr>
            </table>
        </div>
        @php
        // Overall score is the manual audit score out of 97. The old
        // code divided the automated 0-100 score by 97, which printed
        // a wrong "89 of 97" for an 88.89 automated score.
        $percentage = (($report->manual_result ?? 0) / 97) * 100;
        $__badge = match (true) {
        $percentage == 100 => 'Perfect',
        $percentage >= 90 => 'Great',
        $percentage >= 80 => 'Good',
        $percentage >= 70 => 'Acceptable',
        $percentage >= 60 => 'Needs Improvement',
        default => 'Fail',
        };
        @endphp
        <div class="main-page">
            @if($hasManual ?? false)
            <div class="main-award text-center">
                @if ($__badge == "Needs Improvement" || $__badge == "Fail")
                <img height="200px"
                    src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-fail.png'))) }}">
                @endif
                @if ($__badge == "Acceptable")
                <img height="200px"
                    src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-acceptable.png'))) }}">
                @endif
                @if ($__badge == "Good")
                <img height="200px"
                    src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-good.png'))) }}">
                @endif
                @if ($__badge == "Great")
                <img height="200px"
                    src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-great.png'))) }}">
                @endif
                @if ($__badge == "Perfect")
                <img height="200px"
                    src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-perfect.png'))) }}">
                @endif
            </div>
            @endif
            <table cellpadding="0" cellspacing="0" border="0" class="w100 main-table">
                <tr>
                    <td class="main-head left-head">
                        <p>Overall Score :</p>
                    </td>
                    <td class="main-head right-head">
                        <p class="main-righttext">@if($hasManual ?? false)<span>{{number_format($percentage, 2)}}%</span> <span
                                class="normal">({{ $report->manual_result ?? 0 }} of 97)</span>@else<span class="normal">Manual audit not completed</span>@endif</p>
                    </td>
                </tr>
                <tr>
                    <td class="main-head left-head">
                        <p>Company:</p>
                    </td>
                    <td class="main-head right-head">
                        <p class="main-righttext">{{$report->company}}</p>
                    </td>
                </tr>
                <tr>
                    <td class="main-head left-head">
                        <p>Contact:</p>
                    </td>
                    <td class="main-head right-head">
                        <p class="main-righttext">{{$report->contact_name}}</p>
                    </td>
                </tr>
                <tr>
                    <td class="main-head left-head">
                        <p>Website:</p>
                    </td>
                    <td class="main-head right-head">
                        <p class="main-righttext">
                            <a href="//{{ $report->url }}" rel="nofollow noreferrer noopener"
                                target="_blank">{{ $report->url }}
                            </a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="main-head left-head">
                        <p>Report Date:</p>
                    </td>
                    <td class="main-head right-head">
                        <p class="main-righttext">
                            {{$report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format(__('F d, Y h:i A'))}}
                        </p>
                    </td>
                </tr>
                <tr>
                    <td class="main-head sub left-head">
                        <p>Type of Website:</p>
                    </td>
                    <td class="main-head sub right-head">
                        <p class="main-righttext">{{$report->web_type}}</p>
                    </td>
                </tr>
                <tr>
                    <td class="main-head sub left-head">
                        <p>Goals & Objectives:</p>
                    </td>
                    <td class="main-head sub right-head">
                        <p class="main-righttext">{{$report->web_goals}}</p>
                    </td>
                </tr>
            </table>
            <p>{!!html_entity_decode($report->comments)!!}</p>
            <table cellpadding="0" cellspacing="0" border="0" class="w100 bedge-data">
                <tr>
                    <td width="20%">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-fail.png'))) }}">
                    </td>
                    <td width="20%">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-acceptable.png'))) }}">
                    </td>
                    <td width="20%">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-good.png'))) }}">
                    </td>
                    <td width="20%">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-great.png'))) }}">
                    </td>
                    <td width="20%">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-perfect.png'))) }}">
                    </td>
                </tr>
                <tr>
                    <td width="20%">
                        <ul>
                            <li>Cluttered/Confusing layout</li>
                            <li>Poor navigation</li>
                            <li>Outdated or Irrelevant content</li>
                            <li>Lack of Mobile Responsiveness</li>
                            <li>Slow loading/missing elements</li>
                        </ul>
                    </td>
                    <td width="20%">
                        <ul>
                            <li>Basic functional design</li>
                            <li>Decent navigation</li>
                            <li>Adequate content</li>
                            <li>Moderate loading speed</li>
                            <li>Little to no lead generage/CTAs</li>
                        </ul>
                    </td>
                    <td width="20%">
                        <ul>
                            <li>Clean/organized</li>
                            <li>Intuitive navigation</li>
                            <li>Clear &amp; concise content</li>
                            <li>Mobile friendly</li>
                            <li>Functional links & buttons</li>
                        </ul>
                    </td>
                    <td width="20%">
                        <ul>
                            <li>Visually appealing</li>
                            <li>Engaing multimedia content</li>
                            <li>Consistent user experience</li>
                            <li>Integration with social media</li>
                        </ul>
                    </td>
                    <td width="20%">
                        <ul>
                            <li>Exceptional design</li>
                            <li>Unique user experience</li>
                            <li>Advanced functionality</li>
                            <li>Comprehensive SEO</li>
                            <li>Easy lead generation/CTA</li>
                        </ul>
                    </td>
                </tr>

            </table>
        </div>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>

    </div>
    <div class="page-break"></div>
    @php
    $page = $page + 1;
    @endphp
    @if($hasManual ?? false)
    @foreach($sections as $section)
    @php
    $percentage = ($section['possiblePoints'] != 0) ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0;
    $percentage = round($percentage, 2);

    // Set the badge text based on the percentage
    $badge = match (true) {
    $percentage == 100 => 'Perfect',
    $percentage >= 90 => 'Great',
    $percentage >= 80 => 'Good',
    $percentage >= 70 => 'Acceptable',
    $percentage >= 60 => 'Needs Improvement',
    default => 'Fail',
    };

    // Assign the badge class based on the percentage
    if ($percentage >= 90) {
    $badgeClass = 'success';
    } elseif ($percentage >= 70) {
    $badgeClass = 'info';
    } elseif ($percentage >= 60) {
    $badgeClass = 'warning';
    } else {
    $badgeClass = 'danger';
    }

    $progressWidth = number_format($percentage);
    @endphp
    <div class="container table-sections">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>Web Ranking Report</p>
                        <p> {{$report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format('F j, Y') }}
                        </p>
                    </td>
                </tr>
            </table>
        </div>
        <table class="result-table">
            <tbody>
                <tr style="background: #0A0A0A;color: #fff;">
                    <td colspan="4" style="text-align: center;font-weight:600;">
                        <h1 style="font-size:20px;">{{htmlspecialchars($section['title'])}}</h1>
                    </td>
                    <td style="text-align:center; width:150px;">
                        @if ($badge == "Needs Improvement" || $badge == "Fail")
                        <img width="150px"
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-fail.png'))) }}">
                        @endif
                        @if ($badge == "Acceptable")
                        <img width="150px"
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-acceptable.png'))) }}">
                        @endif
                        @if ($badge == "Good")
                        <img width="150px"
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-good.png'))) }}">
                        @endif
                        @if ($badge == "Great")
                        <img width="150px"
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-great.png'))) }}">
                        @endif
                        @if ($badge == "Perfect")
                        <img width="150px"
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-perfect.png'))) }}">
                        @endif
                    </td>
                </tr>
                <tr style="background: #0A0A0A;color: #fff;text-align:center;font-weight:600;">
                    <td class="mthader" style="width: 45%;text-align: right;">
                        <p>Section Total</p>
                    </td>
                    <td class="mthader" style="width: 12%;">
                        <p>{{$section['possiblePoints']}}</p>
                    </td>
                    <td class="mthader" style="width: 10%;">
                        <p>{{$section['totalPoints']}}</p>
                    </td>
                    <td class="mthader" style="width: 10%;">
                        <p>{{$percentage}}</p>
                    </td>
                    <td class="mthader" style="width: 23%;">
                        <p>{{$badge}}</p>
                    </td>
                </tr>
                <tr class="msubhed">
                    <td style="width: 45%;">
                        <p>Scoring Item </p>
                    </td>
                    <td style="width: 12%;">
                        <p>Possible Points</p>
                    </td>
                    <td style="width: 10%;">
                        <p>Score</p>
                    </td>
                    <td style="width: 33%;" colspan="2">
                        <p>Comments</p>
                    </td>
                </tr>
                @foreach($section['fields'] as $field => $fieldData)
                <tr class="stbl-wrap">
                    <td style="border: solid 1px #E4E4E0;width: 45%;">
                        <p>{{ htmlspecialchars($fieldData['name'])}}</p>
                    </td>
                    <td style="border: solid 1px #E4E4E0;width: 12%; text-align:center;">
                        <p>{{$fieldData['points']}}</p>
                    </td>
                    <td style="border: solid 1px #E4E4E0;width: 10%; text-align:center;">
                        <p>{{$fieldData['score'] ?? '0'}}</p>
                    </td>
                    <td style="border: solid 1px #E4E4E0;width: 33%;" colspan="2">
                        <p>{{$fieldData['comments'] ?? '-'}}</p>
                    </td>
                </tr>
                @endforeach

            </tbody>
        </table>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="page-break"></div>
    @endforeach
    @else
    <div class="container table-sections">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>Web Ranking Report</p>
                        <p> {{$report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format('F j, Y') }}
                        </p>
                    </td>
                </tr>
            </table>
        </div>
        <p>Manual audit not completed for this report yet. Complete the 5-step manual audit in the app to score this site out of 97 and fill in the section tables below.</p>
    </div>
    <div class="page-break"></div>
    @endif
    </div>
    @php
    $page = $page + 1;
    @endphp
    <div class="container footer-fixedtext">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>What Makes a Perfect Website for Business?<br />
                            A White Paper by Crayonweb Studio<br />
                            November 2024</p>
                    </td>
                </tr>
            </table>
        </div>
        <div class="perfectbsiness-area">
            <h1 class="text-center">What Makes a Perfect Website for Business?</h1>
            <h2>The Digital Front Door to Your Brand</h2>
            <p style="text-align:justify;">Your website is more than just an online placeholder—it's the face of your
                business, your 24/7
                salesperson, and your key tool for driving prospective customer and customer engagement. At Crayonweb Studio, we believe that a perfect website is not born but carefully crafted, blending strategic
                planning, stellar design, thoughtful marketing, and ongoing support.</p>
            <p style="text-align:justify;">In this white paper, we’ll explore the essential elements that make a
                business website not just good, but
                perfect. By the end, you’ll understand how to create a site that doesn’t just look good but drives
                meaningful interactions and achieves measurable results</p>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
            <h2>The Blueprint of a Perfect Website</h2>
            <h3>1. Plan for Success</h3>
            <p>A perfect website starts long before the rst line of code is written. The planning stage lays the
                foundation by answering critical questions about your target audience and brand identity. Here’s what to
                include:</p>
            <ul>
                <li>Brand Positioning & Messaging: What makes your business unique? Clarify your brand promise, value
                    proposition, and essence. A cohesive one-liner and tagline should succinctly express your vision.
                </li>
                <li>Target Market Insight: Understand very well who your audience is. Also your audience’s needs,
                    challenges, and online behaviors to build a site that resonates.</li>
            </ul>
            <p>Pro Insight: A well-planned site will invite connection and interaction, making visitors feel like the
                site "gets"them from the rst click.</p>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
        </div>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="page-break"></div>
    @php
    $page = $page + 1;
    @endphp
    <div class="container footer-fixedtext">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>What Makes a Perfect Website for Business?<br />
                            A White Paper by Crayonweb Studio<br />
                            November 2024</p>
                    </td>
                </tr>
            </table>
        </div>
        <div class="perfectbsiness-area">
            <h3>2. Design with Intention</h3>
            <p>The perfect website combines functionality with aesthetics. Every pixel, graphic, and line of text serves
                a purpose. Key design elements include:</p>
            <ul>
                <li>UI/UX Excellence: Create a smooth, intuitive experience with clear navigation, optimized layouts,
                    and interactive elements.</li>
                <li>Call-to-Action Placement: Place CTAs where they matter most—above the fold, at key decision points,
                    and in visually engaging formats.</li>
                <li>Visual Appeal: Use high-quality, compressed graphics and professional photography (or curated stock
                    images). Smiling people can subtly enhance trust.</li>
                <li>Accessibility: Ensure compliance with ADA standards so your site is inclusive for all users. </li>
            </ul>
            <p>Pro Insight: Make sure visitors can nd what they need in just a few clicks. If it’s easy to use, people
                will stick around longer </p>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
            <h3>3. Optimize for Performance and SEO</h3>
            <p>Nobody sticks around for a slow website. Beyond visual appeal, a perfect site must perform exceptionally
                well. Essentials include: </p>
            <ul>
                <li>Page Speed: Keep loading times fast to reduce bounce rates.</li>
                <li>Mobile Responsiveness: Ensure a seamless experience on all devices.</li>
                <li>Search Engine Optimization (SEO): Use proper meta tags, optimized content, and structured data to
                    ensure discoverability. </li>
                <li>Security: SSL certicates and regular updates build trust and safeguard data.</li>
            </ul>
            <p>Pro Insight: Sites that load in under 2 seconds see an average bounce rate of just 9%, compared to 38%
                for those taking 5 seconds or more.</p>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
        </div>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="page-break"></div>
    @php
    $page = $page + 1;
    @endphp
    <div class="container footer-fixedtext">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>What Makes a Perfect Website for Business?<br />
                            A White Paper by Crayonweb Studio<br />
                            November 2024</p>
                    </td>
                </tr>
            </table>
        </div>
        <div class="perfectbsiness-area">
            <h3>4. Content That Connects</h3>
            <p>Content is the voice of your brand. Ensure it’s clear, concise, and compelling. A perfect site will:</p>
            <ul>
                <li>Communicate Quickly: Within 5 seconds, visitors should understand what your business does and how
                    you can help.</li>
                <li> Solve Problems: Clearly articulate the problems your audience faces and present your solutions in
                    relatable terms. </li>
                <li>Include FAQs: Provide answers to common questions, reducing friction and enhancing trust.</li>
            </ul>
            <p>Pro Insight: Use simple, clear words that quickly show visitors how you can help them. Make it easy for
                them to say, “Yes, this is what I need!” </p>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
            <h3>5. Integrate Analytics and Support</h3>
            <p>A website isn’t perfect unless it’s constantly improving. Robust analytics and ongoing support are
                non-negotiable:</p>
            <ul>
                <li>Google Tag Manager & Analytics: Track user behavior and conversions</li>
                <li>Regular Maintenance: Frequent updates, patches, and performance monitoring keep your site running
                    like a well-oiled machine. </li>
            </ul>
            <p>Pro Insight: Check your site stats often to see what’s working and what’s not. Use what you learn to make
                your website even better. </p>
            <p>Crayonweb Studio’s Website Care Program ensures your site remains optimized, ADA-compliant, and secure with
                tailored plans for ongoing support. For more information visit: </p>
            <a href="https://www.crayonwebstudio.com" style="text-decoration:none;">https://www.crayonwebstudio.com</a>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
        </div>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <div class="page-break"></div>
    @php
    $page = $page + 1;
    @endphp
    <div class="container footer-fixedtext">
        <div class="page-header">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/header-logo.png'))) }}"
                            alt="Logo" style="height: 100px;">
                    </td>
                    <td class="text-right v-bottom">
                        <p>What Makes a Perfect Website for Business?<br />
                            A White Paper by Crayonweb Studio<br />
                            November 2024</p>
                    </td>
                </tr>
            </table>
        </div>
        <div class="perfectbsiness-area">
            <h2>The Crayonweb Grading Scale: Where Does Your Site Stand?</h2>
            <p>At Crayonweb Studio, we evaluate websites using a ve-tier grading scale: </p>
            <table cellpadding="0" cellspacing="0" border="0" class="w100 bedge-data">
                <tr>
                    <td width="20%">
                        <img
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-fail.png'))) }}">
                    </td>
                    <td width="20%">
                        <img
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-acceptable.png'))) }}">
                    </td>
                    <td width="20%">
                        <img
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-good.png'))) }}">
                    </td>
                    <td width="20%">
                        <img
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-great.png'))) }}">
                    </td>
                    <td width="20%">
                        <img
                            src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('/img/shield-perfect.png'))) }}">
                    </td>
                </tr>

            </table>
            <ul style="list-style-type: decimal;">
                <li><strong>Needs Improvement:</strong> Barely functional, with glaring issues</li>
                <li><strong>Acceptable:</strong> Meets the minimum standards but lacks polish</li>
                <li><strong>Good:</strong> Solid foundation, with room for optimization</li>
                <li><strong>Great:</strong> Well-designed, functional, and engaging</li>
                <li><strong>Perfect:</strong> A cohesive, high-performing, brand-aligned masterpiece</li>
            </ul>
            <p style="margin-top: 20px;"></p>
            <div style="border: solid 1px #000000;width: 100%; margin-top: 10px;"></div>
            <p style="margin-bottom: 20px;"></p>
            <h2>Let’s Build Your Perfect Website</h2>
            <p style="text-align:justify;">Whether your site is "acceptable" or "great," there’s always room to grow. At
                Crayonweb Studio, we specialize in transforming business websites into powerful tools for engagement,
                conversion, and growth. </p>
            <p></p>
            <p style="text-align:justify;">Ready to make your website perfect? Contact us today and learn more about our
                Website Care Program at <a href="https://www.crayonwebstudio.com" class="text-primary">www.crayonwebstudio.com</a></p>
            <h1 class="text-center" style="margin:10px 0 10px 0;">Crayonweb Studio</h1>
            <p class="text-center">Your partner in planning, design, marketing, and support.<br />
                <a href="mailto:info@crayonwebstudio.com" style="text-decoration: none;">info@crayonwebstudio.com</a> or <a href="tel:+919624052424" style="text-decoration: none;">+91 96240 52424</a>
            </p>
        </div>
        <div class="page-footer">
            <table cellpadding="0" cellspacing="0" border="0" class="w100">
                <tr>
                    <td>
                        <p>&copy;{{now()->tz(Auth::user()->timezone ?? config('app.timezone'))->format('Y') }} Crayonweb Studio Pvt. Ltd.<br />
                            Confidential Information. All Rights Reserved.</p>
                    </td>
                    <td class="text-right">
                        <p>Page {{$page}}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>

</html>