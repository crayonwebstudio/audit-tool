@extends('layouts.app')

@section('site_title', formatTitle([__('Dashboard'), config('settings.title')]))

@section('content')
<div class="bg-base-1 flex-fill">
    <div class="bg-base-0">
        <div class="container py-5">
            <div class="row m-n2">
                <div class="d-flex col-12 col-md p-2">
                    <div class="flex-shrink-1">
                        <a href="{{ route('account') }}" class="d-block"><img src="{{ asset('uploads/brand/user_logo.png')}}" class="rounded-circle width-16 height-16"></a>
                    </div>
                    <div class="flex-grow-1 d-flex align-items-center {{ (__('lang_dir') == 'rtl' ? 'mr-3' : 'ml-3') }}">
                        <div>
                            <h4 class="font-weight-medium mb-0">{{ Auth::user()->name }}</h4>

                            <div class="d-flex flex-wrap">
                                <div class="d-inline-block mt-2 {{ (__('lang_dir') == 'rtl' ? 'ml-4' : 'mr-4') }}">
                                    <div class="d-flex">
                                        <div class="d-inline-flex align-items-center">
                                            @include('icons.email', ['class' => 'text-muted fill-current width-4 height-4'])
                                        </div>

                                        <div class="d-inline-block {{ (__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2') }}">
                                            {{ Auth::user()->email }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-auto d-flex align-items-center p-2">
                    <div class="row m-n2">
                        <div class="col-12 col-md-auto d-flex align-items-center p-2">
                            <a href="{{ route('reports.create') }}" class="btn btn-primary btn-block d-flex justify-content-center align-items-center">@include('icons.add', ['class' => 'width-4 height-4 fill-current '.(__('lang_dir') == 'rtl' ? 'ml-2' : 'mr-2')]){{ __('New report') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="bg-base-1">
        <div class="container pt-5 pb-6">
            <div class="row">
                <div class="col-12 col-lg">
                    <h4 class="mb-0">{{ __('Overview') }}</h4>
                </div>
            </div>

            <div class="card border-0 rounded-top shadow-sm my-3 overflow-hidden mb-5">
                <div class="px-3">
                    <div class="row">
                        <!-- Title -->
                        <div class="col-12 col-lg-auto d-none d-lg-flex align-items-center border-bottom border-bottom-lg-0 {{ (__('lang_dir') == 'rtl' ? 'border-left-lg' : 'border-right-lg') }}">
                            <div class="px-2 py-4 d-flex">
                                <div class="d-flex position-relative text-primary width-10 height-10 align-items-center justify-content-center flex-shrink-0">
                                    <div class="position-absolute bg-primary opacity-10 top-0 right-0 bottom-0 left-0 border-radius-xl"></div>
                                    @include('icons.list-alt', ['class' => 'fill-current width-5 height-5'])
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg">
                            <div class="row h-100">
                                <!-- Bad -->
                                <div class="col-12 col-lg border-bottom border-bottom-lg-0 text-truncate {{ (__('lang_dir') == 'rtl' ? 'border-left-lg' : 'border-right-lg') }}">
                                    <div class="px-1 py-4">
                                        <div class="d-flex align-items-center pb-1">
                                            @include('icons.triangle', ['class' => 'fill-current width-4 height-4 flex-shrink-0 text-danger'])

                                            <div class="flex-grow-1 mx-2 d-flex text-truncate">
                                                <a href="{{ route('reports', ['project' => request()->input('project'), 'result' => 'fail', 'sort_by' => 'result', 'sort' => 'asc']) }}" class="text-secondary font-weight-medium d-flex align-items-center text-truncate">
                                                    <span class="d-inline-block text-truncate">{{ __(($failReportsCount == 1 ? ':value fail report' : ':value fail reports'), ['value' => number_format($failReportsCount, 0, __('.'), __(','))]) }}</span>

                                                    @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current flex-shrink-0 '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])
                                                </a>
                                            </div>

                                            <div class="d-flex align-items-center text-muted mb-0 text-truncate flex-shrink-0">
                                                {{ number_format($failReportsCount ? (($failReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0, 1, __('.'), __(',')) }}%
                                            </div>
                                        </div>

                                        <div class="progress height-1.25 w-100 mt-2">
                                            <div class="progress-bar bg-danger rounded" role="progressbar" style="width: {{ number_format($failReportsCount ? (($failReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}%" aria-valuenow="{{ number_format($failReportsCount ? (($failReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}" aria-valuemin="0" aria-valuemax="{{ ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount) }}"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-lg border-bottom border-bottom-lg-0 text-truncate {{ (__('lang_dir') == 'rtl' ? 'border-left-lg' : 'border-right-lg') }}">
                                    <div class="px-1 py-4">
                                        <div class="d-flex align-items-center pb-1">
                                            @include('icons.circle', ['class' => 'fill-current width-4 height-4 flex-shrink-0 text-warning'])

                                            <div class="flex-grow-1 mx-2 d-flex text-truncate">
                                                <a href="{{ route('reports', ['project' => request()->input('project'), 'result' => 'needs_improvement', 'sort_by' => 'result', 'sort' => 'asc']) }}" class="text-secondary font-weight-medium d-flex align-items-center text-truncate">
                                                    <span class="d-inline-block text-truncate">{{ __(($needs_improvementReportsCount == 1 ? ':value needs improvement report' : ':value needs improvement reports'), ['value' => number_format($needs_improvementReportsCount, 0, __('.'), __(','))]) }}</span>

                                                    @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current flex-shrink-0 '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])
                                                </a>
                                            </div>

                                            <div class="d-flex align-items-center text-muted mb-0 text-truncate flex-shrink-0">
                                                {{ number_format($needs_improvementReportsCount ? (($needs_improvementReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0, 1, __('.'), __(',')) }}%
                                            </div>
                                        </div>

                                        <div class="progress height-1.25 w-100 mt-2">
                                            <div class="progress-bar bg-warning rounded" role="progressbar" style="width: {{ number_format($needs_improvementReportsCount ? (($needs_improvementReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}%" aria-valuenow="{{ number_format($needs_improvementReportsCount ? (($needs_improvementReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}" aria-valuemin="0" aria-valuemax="{{ ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount) }}"></div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Decent -->
                                <div class="col-12 col-lg border-bottom border-bottom-lg-0 text-truncate {{ (__('lang_dir') == 'rtl' ? 'border-left-lg' : 'border-right-lg') }}">
                                    <div class="px-1 py-4">
                                        <div class="d-flex align-items-center pb-1">
                                            @include('icons.square', ['class' => 'fill-current width-4 height-4 flex-shrink-0 text-info'])

                                            <div class="flex-grow-1 mx-2 d-flex text-truncate">
                                                <a href="{{ route('reports', ['project' => request()->input('project'), 'result' => 'acceptable', 'sort_by' => 'result', 'sort' => 'asc']) }}" class="text-secondary font-weight-medium d-flex align-items-center text-truncate">
                                                    <span class="d-inline-block text-truncate">{{ __(($acceptableReportsCount == 1 ? ':value acceptable report' : ':value  acceptable reports'), ['value' => number_format($acceptableReportsCount, 0, __('.'), __(','))]) }}</span>

                                                    @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current flex-shrink-0 '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])
                                                </a>
                                            </div>

                                            <div class="d-flex align-items-center text-muted mb-0 text-truncate flex-shrink-0">
                                                {{ number_format($acceptableReportsCount ? (($acceptableReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0, 1, __('.'), __(',')) }}%
                                            </div>
                                        </div>

                                        <div class="progress height-1.25 w-100 mt-2">
                                            <div class="progress-bar bg-info rounded" role="progressbar" style="width: {{ number_format($acceptableReportsCount ? (($acceptableReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}%" aria-valuenow="{{ number_format($acceptableReportsCount ? (($acceptableReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}" aria-valuemin="0" aria-valuemax="{{ ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount) }}"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Good -->
                                <div class="col-12 col-lg border-bottom border-bottom-lg-0 text-truncate {{ (__('lang_dir') == 'rtl' ? 'border-left-lg' : 'border-right-lg') }}">
                                    <div class="px-1 py-4">
                                        <div class="d-flex align-items-center pb-1">
                                            @include('icons.circle', ['class' => 'fill-current width-4 height-4 flex-shrink-0 text-success'])

                                            <div class="flex-grow-1 mx-2 d-flex text-truncate">
                                                <a href="{{ route('reports', ['project' => request()->input('project'), 'result' => 'good', 'sort_by' => 'result', 'sort' => 'asc']) }}" class="text-secondary font-weight-medium d-flex align-items-center text-truncate">
                                                    <span class="d-inline-block text-truncate">{{ __(($goodReportsCount == 1 ? ':value good report' : ':value good reports'), ['value' => number_format($goodReportsCount, 0, __('.'), __(','))]) }}</span>

                                                    @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current flex-shrink-0 '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])
                                                </a>
                                            </div>

                                            <div class="d-flex align-items-center text-muted mb-0 text-truncate flex-shrink-0">
                                                {{ number_format($goodReportsCount ? (($goodReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0, 1, __('.'), __(',')) }}%
                                            </div>
                                        </div>

                                        <div class="progress height-1.25 w-100 mt-2">
                                            <div class="progress-bar bg-success rounded" role="progressbar" style="width: {{ number_format($goodReportsCount ? (($goodReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}%" aria-valuenow="{{ number_format($goodReportsCount ? (($goodReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}" aria-valuemin="0" aria-valuemax="{{ ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount) }}"></div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Good -->
                                <div class="col-12 col-lg border-bottom border-bottom-lg-0 text-truncate {{ (__('lang_dir') == 'rtl' ? 'border-left-lg' : 'border-right-lg') }}">
                                    <div class="px-1 py-4">
                                        <div class="d-flex align-items-center pb-1">
                                            @include('icons.circle', ['class' => 'fill-current width-4 height-4 flex-shrink-0 text-success'])

                                            <div class="flex-grow-1 mx-2 d-flex text-truncate">
                                                <a href="{{ route('reports', ['project' => request()->input('project'), 'result' => 'great', 'sort_by' => 'result', 'sort' => 'asc']) }}" class="text-secondary font-weight-medium d-flex align-items-center text-truncate">
                                                    <span class="d-inline-block text-truncate">{{ __(($greatReportsCount == 1 ? ':value great report' : ':value great reports'), ['value' => number_format($greatReportsCount, 0, __('.'), __(','))]) }}</span>

                                                    @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current flex-shrink-0 '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])
                                                </a>
                                            </div>

                                            <div class="d-flex align-items-center text-muted mb-0 text-truncate flex-shrink-0">
                                                {{ number_format($greatReportsCount ? (($greatReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0, 1, __('.'), __(',')) }}%
                                            </div>
                                        </div>

                                        <div class="progress height-1.25 w-100 mt-2">
                                            <div class="progress-bar bg-success rounded" role="progressbar" style="width: {{ number_format($greatReportsCount ? (($greatReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}%" aria-valuenow="{{ number_format($greatReportsCount ? (($greatReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}" aria-valuemin="0" aria-valuemax="{{ ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount) }}"></div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Good -->
                                <div class="col-12 col-lg text-truncate">
                                    <div class="px-1 py-4">
                                        <div class="d-flex align-items-center pb-1">
                                            @include('icons.circle', ['class' => 'fill-current width-4 height-4 flex-shrink-0 text-success'])

                                            <div class="flex-grow-1 mx-2 d-flex text-truncate">
                                                <a href="{{ route('reports', ['project' => request()->input('project'), 'result' => 'perfect', 'sort_by' => 'result', 'sort' => 'asc']) }}" class="text-secondary font-weight-medium d-flex align-items-center text-truncate">
                                                    <span class="d-inline-block text-truncate">{{ __(($perfectReportsCount == 1 ? ':value perfect report' : ':value perfect reports'), ['value' => number_format($perfectReportsCount, 0, __('.'), __(','))]) }}</span>

                                                    @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current flex-shrink-0 '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])
                                                </a>
                                            </div>

                                            <div class="d-flex align-items-center text-muted mb-0 text-truncate flex-shrink-0">
                                                {{ number_format($perfectReportsCount ? (($perfectReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0, 1, __('.'), __(',')) }}%
                                            </div>
                                        </div>

                                        <div class="progress height-1.25 w-100 mt-2">
                                            <div class="progress-bar bg-success rounded" role="progressbar" style="width: {{ number_format($perfectReportsCount ? (($perfectReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}%" aria-valuenow="{{ number_format($perfectReportsCount ? (($perfectReportsCount / ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount)) * 100) : 0) }}" aria-valuemin="0" aria-valuemax="{{ ($perfectReportsCount + $greatReportsCount + $goodReportsCount + $acceptableReportsCount + $needs_improvementReportsCount + $failReportsCount) }}"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <h4 class="mb-3">{{ __('Activity') }}</h4>

            <div class="row m-n2">
                <div class="col-12 col-lg-12 p-2">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header align-items-center">
                            <div class="row">
                                <div class="col">
                                    <div class="font-weight-medium py-1">{{ __('Latest reports') }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="card-body">
                            @if(count($latestReports) == 0)
                            {{ __('No data') }}.
                            @else
                            <div class="list-group list-group-flush my-n3">
                                @foreach($latestReports as $report)
                                <div class="list-group-item px-0">
                                    <div class="row align-items-center">
                                        <div class="col d-flex text-truncate">
                                            <div class="text-truncate">
                                                <div class="d-flex align-items-center">
                                                    <img src="{{ favicon($report->fullUrl) }}" rel="noreferrer" class="width-4 height-4 {{ (__('lang_dir') == 'rtl' ? 'ml-3' : 'mr-3') }}">

                                                    <div class="text-truncate {{ (__('lang_dir') == 'rtl' ? 'ml-2' : 'mr-2') }}" data-tooltip="true" title="{{ $report->url }}">
                                                        <a href="{{ route('reports.show', $report->id) }}" dir="ltr">{{ $report->url }}</a>
                                                    </div>

                                                    <span class="d-flex align-items-center">@include('reports.partials.badge')</span>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <div class="width-4 flex-shrink-0 {{ (__('lang_dir') == 'rtl' ? 'ml-3' : 'mr-3') }}"></div>
                                                    <div class="text-muted text-truncate small">
                                                        <span class="text-muted" data-tooltip="true" title="{{ $report->created_at->tz(Auth::user()->timezone ?? config('app.timezone'))->format(__('Y-m-d') . ' H:i:s') }}">{{ $report->created_at->diffForHumans() }}</span>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <div class="width-4 flex-shrink-0 {{ (__('lang_dir') == 'rtl' ? 'ml-3' : 'mr-3') }}"></div>
                                                    <div class="text-muted text-truncate small">
                                                    @php
                                                $status = "INCOMPLETE";
                                                if ($report->status) {
                                                    $status = "COMPLETE";
                                                }
                                            @endphp
                                            <span class="text-truncate" data-tooltip="true" title="{{$status}}">
                                                @if ($report->status)
                                                    <div class="badge badge-success">{{$status}}</div>
                                                @else
                                                    <div class="badge badge-danger">{{$status}}</div>
                                                @endif
                                            </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-auto d-flex">
                                            <div class="form-row">
                                                <div class="col">
                                                    @include('reports.partials.menu')
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </div>
                        @include('reports.partials.pdfpopup')
                        @if(count($latestReports) > 0)
                        <div class="card-footer bg-base-2 border-0">
                            <a href="{{ route('reports') }}" class="text-muted font-weight-medium d-flex align-items-center justify-content-center">{{ __('View all') }} @include((__('lang_dir') == 'rtl' ? 'icons.chevron-left' : 'icons.chevron-right'), ['class' => 'width-3 height-3 fill-current '.(__('lang_dir') == 'rtl' ? 'mr-2' : 'ml-2')])</a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@include('shared.sidebars.user')