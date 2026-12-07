@section('site_title', formatTitle([__('Report'), __('Settings'), config('settings.title')]))

@include('shared.breadcrumbs', ['breadcrumbs' => [
['url' => route('admin.dashboard'), 'title' => __('Admin')],
['title' => __('Settings')],
]])

<h1 class="h2 mb-3 d-inline-block">{{ __('Report') }}</h1>

<div class="card border-0 shadow-sm">
    <div class="card-header">
        <div class="font-weight-medium py-1">{{ __('Report') }}</div>
    </div>
    <div class="card-body">

        @include('shared.message')

        <form action="{{ route('admin.settings', 'report') }}" method="post" enctype="multipart/form-data">

            @csrf

            <div class="form-group">
                <label for="i-custom-js">{{ __('Report Letter Head') }}</label>
                <textarea name="report_letter" id="i-custom-js" class="form-control{{ $errors->has('report_letter') ? ' is-invalid' : '' }}">{{ old('report_letter') ?? config('settings.report_letter') }}</textarea>
                @if ($errors->has('report_letter'))
                <span class="invalid-feedback d-block" role="alert">
                    <strong>{{ $errors->first('report_letter') }}</strong>
                </span>
                @endif
            </div>

            <div class="form-group d-none">
                <label for="i-custom-js">{{ __('Report Footer') }}</label>
                <textarea name="report_footer" id="i-custom-js" class="form-control{{ $errors->has('report_footer') ? ' is-invalid' : '' }}">{{ old('report_footer') ?? config('settings.report_footer') }}</textarea>
                @if ($errors->has('report_footer'))
                <span class="invalid-feedback d-block" role="alert">
                    <strong>{{ $errors->first('report_footer') }}</strong>
                </span>
                @endif
            </div>

            <button type="submit" name="submit" class="btn btn-primary">{{ __('Save') }}</button>
        </form>

    </div>
</div>