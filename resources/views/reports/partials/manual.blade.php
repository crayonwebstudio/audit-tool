{{-- Manual audit sections, restored from the old report view. Shown
     on the report page when the 5-step manual audit has been completed.
     Expects $sections (from ReportController::buildManualSections) and
     $report (manual_result is the 0-97 manual score). --}}
@php
$manualGrade = match (true) {
(int) $report->manual_result === 97 => 'Perfect',
(int) $report->manual_result >= 88 => 'Great',
(int) $report->manual_result >= 78 => 'Good',
(int) $report->manual_result >= 68 => 'Acceptable',
(int) $report->manual_result >= 58 => 'Needs Improvement',
default => 'Fail',
};
@endphp
<div class="@auth scroll-margin-top-22 scroll-margin-top-lg-4 scroll-margin-top-xl-18 @else scroll-margin-top-22 scroll-margin-top-xl-36 @endauth mt-3" id="manual-audit">
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header align-items-center">
            <div class="row">
                <div class="col"><div class="font-weight-medium py-1">{{ __('Manual audit') }}</div></div>
                <div class="col-auto d-flex align-items-center">
                    <span class="font-weight-semibold">{{ (int) $report->manual_result }} / 97</span>
                    <span class="badge badge-{{ $manualGrade == 'Perfect' || $manualGrade == 'Great' ? 'success' : ($manualGrade == 'Good' || $manualGrade == 'Acceptable' ? 'info' : ($manualGrade == 'Needs Improvement' ? 'warning' : 'danger')) }} ml-2">{{ __($manualGrade) }}</span>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <div class="row">
                @foreach($sections as $section)
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="my-2">
                        <div class="d-flex justify-content-between mb-2 text-muted small">
                            <div class="d-flex text-truncate align-items-center">
                                <div class="text-truncate">{{ __($section['title']) }}</div>
                            </div>

                            <div class="d-flex align-items-baseline {{ (__('lang_dir') == 'rtl' ? 'mr-3 text-left' : 'ml-3 text-right') }}">
                                <div class="width-16">
                                    {{ number_format((($section['possiblePoints'] != 0 ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0)), 1, __('.'), __(',')) }}%
                                </div>
                            </div>
                        </div>

                        <div class="progress height-1.25 w-100">
                            <div class="progress-bar bg-{{ ($section['possiblePoints'] != 0 ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0) >= 90 ? 'success' : ((($section['possiblePoints'] != 0 ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0) >= 70) ? 'info' : ((($section['possiblePoints'] != 0 ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0) >= 60) ? 'warning' : 'danger')) }} rounded" role="progressbar" style="width: {{ number_format(($section['possiblePoints'] != 0 ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0)) }}%" aria-valuenow="{{ number_format(($section['possiblePoints'] != 0 ? ($section['totalPoints'] / $section['possiblePoints']) * 100 : 0)) }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
                @endforeach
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
