@section('site_title', formatTitle([$report->host, __('Report'), config('settings.title')]))

@section('head_content')

@endsection

<div class="d-print-none">
    @if(Auth::check() && Auth::user()->id == $report->user_id)
    @include('shared.breadcrumbs', ['breadcrumbs' => [
    ['url' => route('dashboard'), 'title' => __('Home')],
    ['url' => route('reports', ['project' => $report->project]), 'title' => __('Reports')],
    ['title' => __('Report')]
    ]])
    @else
    @include('shared.breadcrumbs', ['breadcrumbs' => [
    ['url' => route('dashboard'), 'title' => __('Home')],
    ['title' => __('Report')]
    ]])
    @endif
</div>
<div class="d-flex align-items-end mb-3">
    <h1 class="h2 mb-0 flex-grow-1 text-truncate">{{ $report->url }}</h1>

    <div class="d-flex align-items-center flex-grow-0 d-print-none">
        <div class="form-row flex-nowrap">
            <div class="col">
                <a href="#" class="btn text-secondary d-flex align-items-center" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">@include('icons.more-horiz', ['class' => 'fill-current width-4 height-4'])&#8203;</a>

                @include('reports.partials.menu')
            </div>
        </div>
    </div>
</div>

@if (request()->session()->get('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    {{ request()->session()->get('error') }}
    <button type="button" class="close d-flex align-items-center justify-content-center width-12 height-12 p-0" data-dismiss="alert" aria-label="{{ __('Close') }}">
        <span aria-hidden="true" class="d-flex align-items-center">@include('icons.close', ['class' => 'fill-current width-4 height-4'])</span>
    </button>
</div>
@endif

<div class="@auth scroll-margin-top-22 scroll-margin-top-lg-4 scroll-margin-top-xl-18 @else scroll-margin-top-22 scroll-margin-top-xl-36 @endauth" id="overview">
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header align-items-center">
            <div class="row">
                <div class="col">
                    <div class="font-weight-medium py-1">{{ __('Overview') }}</div>
                </div>
                <div class="col-auto d-flex align-items-center">
                    <div class="d-none d-print-flex">
                        {{ __('Report generated on :date at :time (UTC :offset).', ['date' => $now->tz(Auth::user()->timezone ?? config('app.timezone'))->format(__('Y-m-d')), 'time' => $now->tz(Auth::user()->timezone ?? config('app.timezone'))->format('H:i:s'), 'offset' => $now->tz(Auth::user()->timezone ?? config('app.timezone'))->getOffsetString()]) }}
                    </div>
                    <div class="d-print-none text-muted" data-tooltip="true" title="{{ $report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format(__('Y-m-d') . ' H:i:s') }}">{{ $report->generated_at->tz(Auth::user()->timezone ?? config('app.timezone'))->diffForHumans() }}</div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-lg">
                    <div class="row">
                        <div class="col-12 col-lg-auto">
                            <div class="mx-auto mx-lg-0 position-relative d-flex align-items-center justify-content-center width-40 height-40 p-2">
                                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 160 160" class="{{ ($report->result > 79 ? 'stroke-success' : ($report->result > 49 ? 'stroke-warning' : 'stroke-danger')) }}" width="144" height="144">
                                    <circle cx="80" cy="80" r="75" stroke="#ddd" stroke-width="5" fill="transparent" />

                                    <path d="M80,5A75,75,0,1,1,5,80,75,75,0,0,1,80,5" stroke-linecap="round" stroke-width="10" fill="transparent" stroke-dasharray="{{ number_format(($report->result / 97) * (2*3.14*75)) }},{{ number_format((2*3.14*75)) }}" />
                                </svg>
                                <div class="position-absolute">
                                    <div class="d-flex flex-column align-items-center">
                                        <div class="font-weight-bold h1 mb-0">
                                            {{ number_format(($report->result / 97) * 100) }}%
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                        <div class="col-12 col-lg text-center {{ (__('lang_dir') == 'rtl' ? 'text-lg-right' : 'text-lg-left') }} align-self-center">
                            @if(isset($report->company) && !empty($report->company))
                            <div class="my-2 h6"><strong>Company:</strong> <span class="text-muted">{{$report->company}}</span></div>
                            @endif

                            @if(isset($report->contact_name) && !empty($report->contact_name))
                            <div class="my-2 h6"><strong>Contact Name:</strong><span class="text-muted"> {{$report->contact_name}}</div>
                            @endif

                            @if(isset($report->url) && !empty($report->url))
                            <div class="my-2 h6"><strong>URL:</strong>
                                <span class="my-2 text-muted">
                                    <a href="//{{ $report->url }}" rel="nofollow noreferrer noopener" target="_blank">{{ $report->url }}</a>
                                </span>
                            </div>
                            @endif

                            @if(isset($report->web_type) && !empty($report->web_type))
                            <div class="my-2 h6"><strong>Type of Website:</strong> <span class="text-muted">{{$report->web_type}}</span></div>
                            @endif

                            @if(isset($report->web_goals) && !empty($report->web_goals))
                            <div class="my-2 h6"><strong>Goals & Objectives:</strong> <span class="text-muted">{{$report->web_goals}}</span></div>
                            @endif
                        </div>
                    </div>
                </div>
                @if(config('settings.ti'))
                <div class="col-12 col-lg-auto d-flex justify-content-center d-lg-block">
                    <img src="//image.thum.io/get{{ config('settings.ti_key') ? '/auth/' . config('settings.ti_key') : '' }}/width/504/crop/760/{{ $extradata['fullUrl'] }}" width="252px" class="rounded mt-3 mt-lg-0 image-rendering-optimize-contrast">
                </div>
                @endif
            </div>
        </div>
        <div class="card-footer">
            <div class="row">
                @foreach($sections as $section)
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="my-2">
                        <div class="d-flex justify-content-between mb-2 text-muted small">
                            <div class="d-flex text-truncate align-items-center">
                                @php
                                // Calculate the percentage
                                $percentage = ($section['possiblePoints'] != 0) ? ($section['totalPoints']/ $section['possiblePoints']) * 100 : 0;
                                $percentage = round($percentage, 2); // Optional rounding

                                // Set the badge text based on the percentage using PHP's match (if using PHP 8.0 or later)
                                $badge = match(true) {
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
                                $progressWidth=number_format($percentage);
                                @endphp
                                @if($badgeClass == 'danger')
                                @include('icons.square', ['class' => 'flex-shrink-0 width-3 height-3 fill-current text-danger ' . (__('lang_dir') == 'rtl' ? 'ml-2' : 'mr-2')])
                                @elseif($badgeClass == 'warning')
                                @include('icons.circle', ['class' => 'flex-shrink-0 width-3 height-3 fill-current text-warning' . (__('lang_dir') == 'rtl' ? 'ml-2' : 'mr-2')])
                                @elseif($badgeClass == 'info')
                                @include('icons.circle', ['class' => 'flex-shrink-0 width-3 height-3 fill-current text-info ' . (__('lang_dir') == 'rtl' ? 'ml-2' : 'mr-2')])
                                @elseif($badgeClass == 'success')
                                @include('icons.checkmark', ['class' => 'flex-shrink-0 width-3 height-3 fill-current text-success ' . (__('lang_dir') == 'rtl' ? 'ml-2' : 'mr-2')])
                                @endif

                                <div class="text-truncate">{{ __($section['title']) }}</div>
                            </div>

                            <div class="d-flex align-items-baseline {{ (__('lang_dir') == 'rtl' ? 'mr-3 text-left' : 'ml-3 text-right') }}">
                                <div class="width-16">
                                    {{ number_format((($section['totalPoints'] / $section['possiblePoints']) * 100), 1, __('.'), __(',')) }}%
                                </div>
                            </div>
                        </div>

                        <div class="progress height-1.25 w-100">
                            <div class="progress-bar bg-{{ $badgeClass }} rounded" role="progressbar" style="width: {{ $progressWidth }}%" aria-valuenow="{{ $progressWidth }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        <div class="card-footer">
            <div class="row">
                <div class="col-12 col-sm-6 col-lg-3 my-2 d-flex align-items-center">
                    <div class="d-flex position-relative text-secondary width-8 height-8 align-items-center justify-content-center flex-shrink-0">
                        <div class="position-absolute bg-secondary opacity-10 top-0 right-0 bottom-0 left-0 border-radius-lg"></div>
                        @include('icons.timer', ['class' => 'fill-current width-4 height-4'])
                    </div>
                    <div class="{{ (__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2') }}" data-tooltip="true" title="{{ __('Load time') }}">
                        {{ __(':value seconds', ['value' => number_format($extradata['load_time'], 2, __('.'), __(','))]) }}
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 my-2 d-flex align-items-center">
                    <div class="d-flex position-relative text-secondary width-8 height-8 align-items-center justify-content-center flex-shrink-0">
                        <div class="position-absolute bg-secondary opacity-10 top-0 right-0 bottom-0 left-0 border-radius-lg"></div>
                        @include('icons.balance', ['class' => 'fill-current width-4 height-4'])
                    </div>
                    <div class="{{ (__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2') }}" data-tooltip="true" title="{{ __('Page size') }}">
                        {{ formatBytes($extradata['page_size'], 2, __('.'), __(',')) }}
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 my-2 d-flex align-items-center">
                    <div class="d-flex position-relative text-secondary width-8 height-8 align-items-center justify-content-center flex-shrink-0">
                        <div class="position-absolute bg-secondary opacity-10 top-0 right-0 bottom-0 left-0 border-radius-lg"></div>
                        @include('icons.device-hub', ['class' => 'fill-current width-4 height-4'])
                    </div>
                    <div class="{{ (__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2') }}" data-tooltip="true" title="{{ __('HTTP requests') }}">
                        {{ __((array_sum(array_map('count', $extradata['http_requests'])) == 1 ? ':value resource' : ':value resources'), ['value' => number_format(array_sum(array_map('count', $extradata['http_requests'])), 0, __('.'), __(','))]) }}
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 my-2 d-flex align-items-center">
                    <div class="d-flex position-relative text-secondary width-8 height-8 align-items-center justify-content-center flex-shrink-0">
                        <div class="position-absolute bg-secondary opacity-10 top-0 right-0 bottom-0 left-0 border-radius-lg"></div>
                        @include('icons.lock', ['class' => 'fill-current width-4 height-4'])
                    </div>
                    <div class="{{ (__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2') }}" data-tooltip="true" title="{{ __('HTTPS encryption') }}">
                        @if($extradata['https_encryption'] == 1)
                        {{ __('Secure') }}
                        @else
                        {{ __('Insecure') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@foreach($sections as $section)
<div class="@auth scroll-margin-top-22 scroll-margin-top-lg-4 scroll-margin-top-xl-18 @else scroll-margin-top-22 scroll-margin-top-xl-36 @endauth mt-3 custom_step_view" id="{{ $section['id'] }}">
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header align-items-center">
            <div class="row">
                <div class="col">
                    <div class="font-weight-medium py-1">{{ __($section['title']) }}</div>
                </div>
                <div class="col-auto d-flex align-items-center">

                    @php
                    // Calculate the percentage
                    $percentage = ($section['possiblePoints'] != 0) ? ($section['totalPoints']/ $section['possiblePoints']) * 100 : 0;
                    $percentage = round($percentage, 2); // Optional rounding

                    // Set the badge text based on the percentage using PHP's match (if using PHP 8.0 or later)
                    $badge = match(true) {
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
                    $progressWidth=number_format($percentage);
                    @endphp
                    {{ $progressWidth }}%
                    <div class="badge badge-{{ $badgeClass }}">
                        {{ $badge }}
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="list-group list-group-flush my-n3">
                <div class="list-group-item px-0 text-muted">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-8 col-lg-5 d-block text-truncate">{{ __('Scoring Item') }}</div>
                                <div class="col-lg-2 d-none d-md-block text-truncate">{{ __('Possible Points') }}</div>
                                <div class="col-lg-2 d-none d-lg-block text-truncate">{{ __('Score') }}</div>
                                <div class="col-lg-3 d-none d-lg-block text-truncate">{{ __('Comments') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach($section['fields'] as $field => $fieldData)
                <div class="list-group-item px-0 text-muted">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-8 col-lg-5 d-block text-truncate">
                                    {{ $fieldData['name'] }}
                                </div>
                                <div class="col-lg-2 d-none d-md-block text-truncate">
                                    {{ $fieldData['points'] }}
                                </div>
                                <div class="col-lg-2 d-none d-lg-block text-truncate">
                                    <span class="font-weight-semibold">{{ $fieldData['score'] ?? '0' }}</span>
                                </div>
                                <div class="col-lg-3 d-none d-lg-block text-truncate">
                                    {{ $fieldData['comments']?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
                <div class="list-group-item px-0">
                    <div class="row align-items-center">
                        <div class="col">
                            <div class="row align-items-center">
                                <div class="col-12 col-md-8 col-lg-5 d-block text-truncate">
                                    <strong> Section Total</strong>
                                </div>
                                <div class="col-lg-2 d-none d-md-block text-truncate">
                                    {{ $section['possiblePoints'] ?? '0' }}
                                </div>
                                <div class="col-lg-2 d-none d-lg-block text-truncate">
                                    <span class="font-weight-semibold">{{ $section['totalPoints']?? '0' }}</span>
                                </div>
                                <div class="col-lg-3 d-none d-lg-block text-truncate">
                                    @php
                                    // Calculate the percentage
                                    $percentage = ($section['possiblePoints'] != 0) ? ($section['totalPoints']/ $section['possiblePoints']) * 100 : 0;
                                    $percentage = round($percentage, 2); // Optional rounding

                                    // Set the badge text based on the percentage using PHP's match (if using PHP 8.0 or later)
                                    $badge = match(true) {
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
                                    $progressWidth=number_format($percentage);
                                    @endphp
                                    {{ $progressWidth }}%
                                    <div class="badge badge-{{ $badgeClass }}">
                                        {{ $badge }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endforeach

@include('reports.partials.pdfpopup')