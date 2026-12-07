@section('site_title', formatTitle([__('Edit'), __('Report'), config('settings.title')]))

@include('shared.breadcrumbs', ['breadcrumbs' => [
['url' => request()->is('admin/*') ? route('admin.dashboard') : route('dashboard'), 'title' => request()->is('admin/*') ? __('Admin') : __('Home')],
['title' => __('Edit')],
]])

<div class="card border-0 shadow-sm mt-3">
    <div class="card-header">
        <div class="font-weight-medium py-1">Edit</div>
    </div>
    @include('reports.partials.toast')
    <div class="card-body">
        <div class="alert alert-info small mb-3">{{ __('Fields marked with a green check were auto-filled by automation. Review each value and change it if needed before continuing.') }}</div>
        <ul class="nav nav-reports d-flex flex-fill flex-column flex-md-row mb-3" id="reports-tab" role="tablist">
            <li class="nav-item flex-grow-1 text-center">
                <a class="nav-link active" id="reports-brand-tab" data-toggle="pill" role="tab" aria-controls="reports-brand" aria-selected="true">{{ __('Site Details') }}</a>
            </li>
            <li class="nav-item flex-grow-1 text-center">
                <a class="nav-link" id="reports-reports-tab " data-toggle="pill" role="tab" aria-controls="reports-reports" aria-selected="false">{{ __('Functionality & Performance') }}</a>
            </li>

            <li class="nav-item flex-grow-1 text-center">
                <a class="nav-link" id="reports-reports-tab" data-toggle="pill" role="tab" aria-controls="reports-reports" aria-selected="false">{{ __('UIX & Design') }}</a>
            </li>
            <li class="nav-item flex-grow-1 text-center">
                <a class="nav-link" id="reports-reports-tab" data-toggle="pill" role="tab" aria-controls="reports-reports" aria-selected="false">{{ __(' Content &  Messaging') }}</a>
            </li>
            <li class="nav-item flex-grow-1 text-center">
                <a class="nav-link" id="reports-reports-tab" data-toggle="pill" role="tab" aria-controls="reports-reports" aria-selected="false">{{ __('Conversion & Engagement Tools') }}</a>
            </li>
        </ul>
        <form action="{{ request()->is('admin/*') ? route('admin.reports.edit', $report->id) : route('reports.edit', $report->id) }}" method="post" enctype="multipart/form-data" id="wizard-form">
            @csrf
            @php
            $url = !is_null($report->reportdata) ? json_decode($report->reportdata)->fullUrl : $report->url;
            @endphp
            @if(request()->is('admin/*'))
            <input type="hidden" name="user_id" value="{{ isset($report->user) ? $report->user->id : '0' }}">
            @endif
            <div class="position-absolute top-0 right-0 bottom-0 left-0 align-items-center justify-content-center custom_loader" style="display: none;">
                <span role="status" class=" spinner-border width-8 height-8"></span>
            </div>
            <input type="hidden" name="reportid" value="{{$report->id}}" />
            <!-- Step 1: Site Details -->
            <div class="wizard-step" id="step-1">
                <!-- URL -->
                <div class="form-group">
                    <label for="i-url">{{ __('URL') }}</label>
                    <div class="input-group mb-3">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><img src="{{ favicon($report->url) }}" rel="noreferrer" class="width-4 height-4"></span>
                        </div>
                        <input type="text" dir="ltr" name="url" class="form-control{{ $errors->has('url') ? ' is-invalid' : '' }}" id="i-url" value="{{$url}}" disabled>
                        @if ($errors->has('url'))
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $errors->first('url') }}</strong>
                        </span>
                        @endif
                    </div>
                </div>

                <!-- Company -->
                <div class="form-group">
                    <label for="i-company">{{ __('Company') }}</label>
                    <input id="i-company" type="text" class="form-control{{ $errors->has('company') ? ' is-invalid' : '' }}" name="company" value="{{ $report->company }}" required>
                    @if ($errors->has('company'))
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $errors->first('company') }}</strong>
                    </span>
                    @endif
                </div>

                <!-- Contact Name -->
                <div class="form-group">
                    <label for="i-contact_name">{{ __('Contact Name') }}</label>
                    <input id="i-contact_name" type="text" class="form-control{{ $errors->has('contact_name') ? ' is-invalid' : '' }}" name="contact_name" value="{{ $report->contact_name }}" required>
                    @if ($errors->has('contact_name'))
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $errors->first('contact_name') }}</strong>
                    </span>
                    @endif
                </div>

                <!-- Website Type -->
                <!-- Website Type -->
                <div class="form-group">
                    <label>{{ __('Website Type') }}</label>
                    <div class="d-flex flex-wrap gap-20">
                        <div class="form-check">
                            <input
                                id="website_type_brochureware"
                                type="checkbox"
                                class="form-check-input"
                                name="website_type[]"
                                value="Brochureware"
                                {{ in_array('Brochureware', explode(',', $report->web_type)) ? 'checked' : '' }}>
                            <label for="website_type_brochureware" class="form-check-label">{{ __('Brochureware') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_type_catalog"
                                type="checkbox"
                                class="form-check-input"
                                name="website_type[]"
                                value="Catalog"
                                {{ in_array('Catalog', explode(',', $report->web_type)) ? 'checked' : '' }}>
                            <label for="website_type_catalog" class="form-check-label">{{ __('Catalog') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_type_ecommerce"
                                type="checkbox"
                                class="form-check-input"
                                name="website_type[]"
                                value="eCommerce"
                                {{ in_array('eCommerce', explode(',', $report->web_type)) ? 'checked' : '' }}>
                            <label for="website_type_ecommerce" class="form-check-label">{{ __('eCommerce') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_type_enterprise"
                                type="checkbox"
                                class="form-check-input"
                                name="website_type[]"
                                value="Enterprise"
                                {{ in_array('Enterprise', explode(',', $report->web_type)) ? 'checked' : '' }}>
                            <label for="website_type_enterprise" class="form-check-label">{{ __('Enterprise') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_type_personal"
                                type="checkbox"
                                class="form-check-input"
                                name="website_type[]"
                                value="Personal"
                                {{ in_array('Personal', explode(',', $report->web_type)) ? 'checked' : '' }}>
                            <label for="website_type_personal" class="form-check-label">{{ __('Personal') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_type_company"
                                type="checkbox"
                                class="form-check-input"
                                name="website_type[]"
                                value="Company"
                                {{ in_array('Company', explode(',', $report->web_type)) ? 'checked' : '' }}>
                            <label for="website_type_company" class="form-check-label">{{ __('Company') }}</label>
                        </div>
                    </div>
                    @if ($errors->has('website_type'))
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $errors->first('website_type') }}</strong>
                    </span>
                    @endif
                </div>


                <!-- Website Goals -->
                <!-- Website Goals -->
                <div class="form-group">
                    <label>{{ __('Website Goals') }}</label>
                    <div class="d-flex flex-wrap gap-20">
                        <div class="form-check">
                            <input
                                id="website_goals_confidence"
                                type="checkbox"
                                class="form-check-input"
                                name="website_goals[]"
                                value="Confidence Legitimacy"
                                {{ in_array('Confidence Legitimacy', explode(',', $report->web_goals)) ? 'checked' : '' }}>
                            <label for="website_goals_confidence" class="form-check-label">{{ __('Confidence Legitimacy') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_goals_sell_products"
                                type="checkbox"
                                class="form-check-input"
                                name="website_goals[]"
                                value="Sell Products"
                                {{ in_array('Sell Products', explode(',', $report->web_goals)) ? 'checked' : '' }}>
                            <label for="website_goals_sell_products" class="form-check-label">{{ __('Sell Products') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_goals_generate_leads"
                                type="checkbox"
                                class="form-check-input"
                                name="website_goals[]"
                                value="Generate Leads"
                                {{ in_array('Generate Leads', explode(',', $report->web_goals)) ? 'checked' : '' }}>
                            <label for="website_goals_generate_leads" class="form-check-label">{{ __('Generate Leads') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_goals_sell_services"
                                type="checkbox"
                                class="form-check-input"
                                name="website_goals[]"
                                value="Sell Services"
                                {{ in_array('Sell Services', explode(',', $report->web_goals)) ? 'checked' : '' }}>
                            <label for="website_goals_sell_services" class="form-check-label">{{ __('Sell Services') }}</label>
                        </div>
                        <div class="form-check">
                            <input
                                id="website_goals_set_appointments"
                                type="checkbox"
                                class="form-check-input"
                                name="website_goals[]"
                                value="Set up appointments"
                                {{ in_array('Set up appointments', explode(',', $report->web_goals)) ? 'checked' : '' }}>
                            <label for="website_goals_set_appointments" class="form-check-label">{{ __('Set up appointments') }}</label>
                        </div>
                    </div>

                    @if ($errors->has('website_goals'))
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $errors->first('website_goals') }}</strong>
                    </span>
                    @endif
                </div>


                <!-- Comment -->
                <div class="form-group">
                    <label for="i-comment">{{ __('Comment') }}</label>
                    <textarea name="comment" id="i-comment" class="form-control{{ $errors->has('comment') ? ' is-invalid' : '' }}">{{ $report->comments }}</textarea>
                    @if ($errors->has('comment'))
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $errors->first('comment') }}</strong>
                    </span>
                    @endif
                </div>
                <div class="button">
                    <!-- Next Button -->
                    <button type="button" class="btn btn-primary next-step " data-step="1">{{ __('Next') }}</button>
                </div>
            </div>

            <!-- Step 2: Website Functionality and Performance -->
            <div class="wizard-step" id="step-2" style="display: none;">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <td><strong>{{ __('Item') }}</strong></td>
                            <td><strong>{{ __('Value') }}</strong></td>
                            <td><strong>{{ __('Comments') }}</strong></td>
                            <td><strong>{{ __('Points') }}</strong></td>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- SSL Domain Row -->
                        <tr>
                            <td>
                                <label for="ssl_domain">{{ __('Is there an SSL for the domain?') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[0]" value="ssl_domain" />
                                <select class="form-control" name="ssl_domain[points]" id="ssl_domain">
                                    <option value="1" {{ isset($data['ssl_domain']) && $data['ssl_domain']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['ssl_domain']) && $data['ssl_domain']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <!-- Input field for comments -->
                                <textarea name="ssl_domain[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['ssl_domain']['comments']) ? $data['ssl_domain']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <!-- Display possible points -->
                                <span id="ssl_domain_points_display">1</span>
                            </td>
                        </tr>

                        <!-- SSL Forced Row -->
                        <tr>
                            <td>
                                <label for="ssl_forced">{{ __('Is the SSL default/forced?') }}</label>
                                <p><em>Check if http://(URL) redirects to https://...</em></p>
                            </td>
                            <td>
                                <input type="hidden" name="field[1]" value="ssl_forced" />
                                <select class="form-control" name="ssl_forced[points]" id="ssl_forced">
                                    <option value="1" {{  isset($data['ssl_forced']) && $data['ssl_forced']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{  isset($data['ssl_forced']) && $data['ssl_forced']['points'] == 0 ?  'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <!-- Input field for comments -->
                                <textarea name="ssl_forced[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['ssl_forced']['comments']) ? $data['ssl_forced']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <!-- Display possible points -->
                                <span id="ssl_forced_points_display">1</span>
                            </td>
                        </tr>

                        <!-- SSL Type Row -->
                        <tr>
                            <td>
                                <label for="ssl_type">{{ __('SSL Type') }}</label>
                                <p><em>Use DV for AutoSSL</em></p>
                            </td>
                            <td>
                                <input type="hidden" name="field[2]" value="ssl_type" />
                                <select class="form-control" name="ssl_type[points]" id="ssl_type">
                                    <option value="1" {{  isset($data['ssl_type']) && $data['ssl_type']['points'] ==  1 ? 'selected' : '' }}>Domain Validated (DV) </option>
                                    <option value="2" {{  isset($data['ssl_type']) && $data['ssl_type']['points'] ==  2 ? 'selected' : '' }}>Organization Validated (OV)</option>
                                    <option value="3" {{  isset($data['ssl_type']) && $data['ssl_type']['points'] ==  3 ? 'selected' : '' }}>Extended Validation (EV)</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="ssl_type[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['ssl_type']['comments']) ? $data['ssl_type']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="ssl_type_points_display">3</span> <!-- Default points -->
                            </td>
                        </tr>

                        <!-- Mobile Experience Row -->
                        <tr>
                            <td>
                                <label for="responsive">{{ __('Mobile Experience acceptable') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[3]" value="responsive" />
                                <select class="form-control" name="responsive[points]" id="responsive">
                                    <option value="1" {{ isset($data['responsive']) && $data['responsive']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['responsive']) && $data['responsive']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="responsive[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['responsive']['comments']) ? $data['responsive']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="responsive_points_display">1</span>
                            </td>
                        </tr>

                        <!-- ADA Compliant Row -->
                        <tr>
                            <td>
                                <label for="ada">{{ __('ADA compliant (American with Disabilities compliance)') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[4]" value="ada" />
                                <select class="form-control" name="ada[points]" id="ada">
                                    <option value="1" {{ isset($data['ada']) && $data['ada']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['ada']) && $data['ada']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="ada[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['ada']['comments']) ? $data['ada']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="ada_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Google Tag Manager Row -->
                        <tr>
                            <td>

                                <label for="gtag">{{ __('Google Tag manager on the site') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[5]" value="gtag" />
                                <select class="form-control" name="gtag[points]" id="gtag">
                                    <option value="1" {{ isset($data['gtag']) && $data['gtag']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['gtag']) && $data['gtag']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="gtag[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['gtag']['comments']) ? $data['gtag']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="gtag_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Google Analytics Row -->
                        <tr>
                            <td>
                                <label for="ganalytics">{{ __('Google Analytics on the site') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[6]" value="ganalytics" />
                                <select class="form-control" name="ganalytics[points]" id="ganalytics">
                                    <option value="1" {{ isset($data['ganalytics']) && $data['ganalytics']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['ganalytics']) && $data['ganalytics']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="ganalytics[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['ganalytics']['comments']) ? $data['ganalytics']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="ganalytics_points_display">1</span>
                            </td>
                        </tr>

                        <!-- SEO Meta Tags Row -->
                        <tr>
                            <td>
                                <label for="seo">{{ __('SEO Meta Tags properly placed') }}</label>
                                <p><em>The tags highlighted were found by the automation. Paste the tag(s) into comments.</em></p>
                            </td>
                            <td>
                                <input type="hidden" name="field[7]" value="seo" />
                                <select class="form-control" name="seo[points][]" id="seo" multiple>
                                    <option value="1"
                                        {{ isset($data['seo']) && isset($data['seo']['value']) && in_array(1, explode(',', $data['seo']['value'])) ? 'selected' : '' }}>
                                        Meta Description
                                    </option>
                                    <option value="2"
                                        {{ isset($data['seo']) && isset($data['seo']['value']) && in_array(2, explode(',', $data['seo']['value'])) ? 'selected' : '' }}>
                                        Title Tag
                                    </option>
                                    <option value="3"
                                        {{ isset($data['seo']) && isset($data['seo']['value']) && in_array(3, explode(',', $data['seo']['value'])) ? 'selected' : '' }}>
                                        Meta Keywords
                                    </option>
                                </select>
                            </td>
                            <td>
                                <textarea name="seo[comments]" class="form-control" placeholder="Paste tags here.">{{ isset($data['seo']['comments']) ? $data['seo']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="seo_points_display">3</span>
                            </td>
                        </tr>

                        <!-- Google Business Profile Row -->
                        <tr>
                            <td>
                                <label for="gbusiness">{{ __('Google Business profile optimized') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[8]" value="gbusiness" />
                                <select class="form-control" name="gbusiness[points]" id="gbusiness">
                                    <option value="1" {{ isset($data['gbusiness']) && $data['gbusiness']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['gbusiness']) && $data['gbusiness']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['gbusiness']) && $data['gbusiness']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['gbusiness']) && $data['gbusiness']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['gbusiness']) && $data['gbusiness']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="gbusiness[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['gbusiness']['comments']) ? $data['gbusiness']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="gbusiness_points_display">5</span>
                            </td>
                        </tr>

                        <!-- Page Speed Row -->
                        <tr>
                            <td>
                                <label for="page_speed">{{ __('Page Speed Reasonable range') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[9]" value="page_speed" />
                                <select class="form-control" name="page_speed[points]" id="page_speed">
                                    <option value="5" {{  isset($data['page_speed']) && $data['page_speed']['points'] == 5 ? 'selected' : '' }}>A </option>
                                    <option value="4" {{  isset($data['page_speed']) && $data['page_speed']['points'] == 4 ? 'selected' : '' }}>B </option>
                                    <option value="3" {{  isset($data['page_speed']) && $data['page_speed']['points'] == 3 ? 'selected' : '' }}>C </option>
                                    <option value="2" {{  isset($data['page_speed']) && $data['page_speed']['points'] == 2 ? 'selected' : '' }}>D </option>
                                    <option value="0" {{  isset($data['page_speed']) && $data['page_speed']['points'] == 0 ? 'selected' : '' }}>F </option>
                                </select>
                            </td>
                            <td>
                                <textarea name="page_speed[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['page_speed']['comments']) ? $data['page_speed']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="page_speed_points_display">5</span>
                            </td>
                        </tr>

                        <!-- YSlow Grade Row -->
                        <tr>
                            <td>
                                <label for="yslow">{{ __('YSlow Grade') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[10]" value="yslow" />
                                <select class="form-control" name="yslow[points]" id="yslow">
                                    <option value="5" {{ isset($data['yslow']) && $data['yslow']['points'] == 5 ? 'selected' : '' }}>A </option>
                                    <option value="4" {{ isset($data['yslow']) && $data['yslow']['points'] == 4 ? 'selected' : '' }}>B </option>
                                    <option value="3" {{ isset($data['yslow']) && $data['yslow']['points'] == 3 ? 'selected' : '' }}>C </option>
                                    <option value="2" {{ isset($data['yslow']) && $data['yslow']['points'] == 2 ? 'selected' : '' }}>D</option>
                                    <option value="0" {{ isset($data['yslow']) && $data['yslow']['points'] == 0 ? 'selected' : '' }}>F</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="yslow[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['yslow']['comments']) ? $data['yslow']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="yslow_points_display">5</span>
                            </td>
                        </tr>

                        <!-- 404 Dedicated page with a Row -->
                        <tr>
                            <td>
                                <label for="page_404">{{ __('404 Dedicated page with a nice message') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[11]" value="page_404" />
                                <select class="form-control" name="page_404[points]" id="page_404">
                                    <option value="1" {{ isset($data['page_404']) && $data['page_404']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['page_404']) && $data['page_404']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="page_404[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['page_404']['comments']) ? $data['page_404']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="page_404_points_display">1</span>
                            </td>
                        </tr>

                        <!-- No Broken Hyperlinks Row -->
                        <tr>
                            <td>
                                <label for="broken_links">{{ __('No broken hyperlinks') }}

                                </label>
                            </td>
                            <td>
                                <input type="hidden" name="field[12]" value="broken_links" />
                                <select class="form-control" name="broken_links[points]" id="broken_links">
                                    <option value="1" {{ isset($data['broken_links']) && $data['broken_links']['points'] == 1 ? 'selected' : '' }}>None </option>
                                    <option value="0" {{ isset($data['broken_links']) && $data['broken_links']['points'] == 0 ? 'selected' : '' }}>Any </option>
                                </select>
                            </td>
                            <td>
                                <textarea name="broken_links[comments]" class="form-control" placeholder="Copy any broken links here.">{{ isset($data['broken_links']['comments']) ? $data['broken_links']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="broken_links_points_display">1</span>
                                <span class="sync btn btn-primary " data-toggle="#syncLinkmodal">@include('icons.refresh')</span>
                            </td>
                        </tr>

                        <!-- Image ALT Tags Row -->
                        <tr>
                            <td>
                                <label for="alt_tags">{{ __('Image ALT Tags for SEO and UIX for HOME page') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[13]" value="alt_tags" />
                                <select class="form-control" name="alt_tags[points]" id="alt_tags">
                                    <option value="1" {{ isset($data['alt_tags']) && $data['alt_tags']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['alt_tags']) && $data['alt_tags']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="alt_tags[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['alt_tags']['comments']) ? $data['alt_tags']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="alt_tags_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Strong Keywords Row -->
                        <tr>
                            <td>
                                <label for="strong_keyword">{{ __('Strong keywords on the site for SEO') }}</label>
                            </td>
                            <td>
                                <input type="hidden" name="field[14]" value="strong_keyword" />
                                <select class="form-control" name="strong_keyword[points]" id="strong_keyword">
                                    <option value="1" {{ isset($data['strong_keyword']) && $data['strong_keyword']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['strong_keyword']) && $data['strong_keyword']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['strong_keyword']) && $data['strong_keyword']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['strong_keyword']) && $data['strong_keyword']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['strong_keyword']) && $data['strong_keyword']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="strong_keyword[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['strong_keyword']['comments']) ? $data['strong_keyword']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="strong_keyword_points_display">5</span>
                            </td>
                        </tr>
                </table>

                <div class="button">
                    <!-- Previous and Submit Buttons -->
                    <button type="button" class="btn btn-secondary prev-step" data-step="1">{{ __('Previous') }}</button>
                    <!-- Next Button -->
                    <button type="button" class="btn btn-primary next-step" data-step="2">{{ __('Next') }}</button>
                </div>
            </div>
            <!-- Step 3: User Experience (UIX) and Design -->
            <div class="wizard-step" id="step-3" style="display: none;">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <td><strong>{{ __('Item') }}</strong></td>
                            <td><strong>{{ __('Value') }}</strong></td>
                            <td><strong>{{ __('Comments') }}</strong></td>
                            <td><strong>{{ __('Points') }}</strong></td>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Simplified Hero Section -->
                        <tr>
                            <td>{{ __('Simplified Hero section (above the fold)') }}</td>
                            <td>
                                <input type="hidden" name="field[15]" value="hero" />
                                <select name="hero[points]" class="form-control" id="hero">
                                    <option value="1" {{ isset($data['hero']) && $data['hero']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['hero']) && $data['hero']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['hero']) && $data['hero']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['hero']) && $data['hero']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['hero']) && $data['hero']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td><textarea name="hero[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['hero']['comments']) ? $data['hero']['comments'] : '' }}</textarea></td>
                            <td><span id="hero_points_display">5</span></td>
                        </tr>

                        <!-- Brand Message -->
                        <tr>
                            <td>{{ __('Brand Message indicating what the company does') }}</td>
                            <td>
                                <input type="hidden" name="field[16]" value="brand_msg" />
                                <select name="brand_msg[points]" class="form-control" id="brand_msg">
                                    <option value="1" {{ isset($data['brand_msg']) && $data['brand_msg']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['brand_msg']) && $data['brand_msg']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['brand_msg']) && $data['brand_msg']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['brand_msg']) && $data['brand_msg']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['brand_msg']) && $data['brand_msg']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td><textarea name="brand_msg[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['brand_msg']['comments']) ? $data['brand_msg']['comments'] : '' }}</textarea></td>
                            <td><span id="brand_msg_points_display">5</span></td>
                        </tr>

                        <!-- Call to action on top portion of the home page -->
                        <tr>
                            <td>{{ __('Call to action on top portion of the home page') }}</td>
                            <td>
                                <input type="hidden" name="field[17]" value="top" />
                                <select name="top[points]" class="form-control" id="top">
                                    <option value="1" {{ isset($data['top']) && $data['top']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['top']) && $data['top']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="top[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['top']['comments']) ? $data['top']['comments'] : '' }}</textarea></td>
                            <td><span id="top_points_display">1</span></td>
                        </tr>

                        <!-- Calls to action on the home page important elements -->
                        <tr>
                            <td>{{ __('Calls to action on the home page important elements') }}</td>
                            <td>
                                <input type="hidden" name="field[18]" value="home" />
                                <select name="home[points]" class="form-control" id="home">
                                    <option value="1" {{ isset($data['home']) && $data['home']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['home']) && $data['home']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="home[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['home']['comments']) ? $data['home']['comments'] : '' }}</textarea></td>
                            <td><span id="home_points_display">1</span></td>
                        </tr>

                        <!-- UIX - well thought out good user experience -->
                        <tr>
                            <td>{{ __('UIX - well thought out good user experience') }}</td>
                            <td>
                                <input type="hidden" name="field[19]" value="uix" />
                                <select name="uix[points]" class="form-control" id="uix">
                                    <option value="1" {{ isset($data['uix']) && $data['uix']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['uix']) && $data['uix']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['uix']) && $data['uix']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['uix']) && $data['uix']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['uix']) && $data['uix']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td><textarea name="uix[comments]" class="form-control" placeholder="Qualify the points awarded." required>{{ isset($data['uix']['comments']) ? $data['uix']['comments'] : '' }}</textarea></td>
                            <td><span id="uix_points_display">5</span></td>
                        </tr>

                        <!-- Easy to navigate and understand -->
                        <tr>
                            <td>{{ __('Easy to navigate and understand') }}</td>
                            <td>
                                <input type="hidden" name="field[20]" value="navigate" />
                                <select name="navigate[points]" class="form-control" id="navigate">
                                    <option value="1" {{ isset($data['navigate']) && $data['navigate']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['navigate']) && $data['navigate']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['navigate']) && $data['navigate']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['navigate']) && $data['navigate']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['navigate']) && $data['navigate']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td><textarea name="navigate[comments]" class="form-control" placeholder="Qualify the points awarded." required>{{ isset($data['navigate']['comments']) ? $data['navigate']['comments'] : '' }}</textarea></td>
                            <td><span id="navigate_points_display">5</span></td>
                        </tr>

                        <!-- Graphics compressed for easy page load -->
                        <tr>
                            <td>{{ __('Graphics compressed for easy page load') }}</td>
                            <td>
                                <input type="hidden" name="field[21]" value="gcompress" />
                                <select name="gcompress[points]" class="form-control" id="gcompress">
                                    <option value="1" {{ isset($data['gcompress']) && $data['gcompress']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['gcompress']) && $data['gcompress']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="gcompress[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['gcompress']['comments']) ? $data['gcompress']['comments'] : '' }}</textarea></td>
                            <td><span id="gcompress_points_display">1</span></td>
                        </tr>

                        <!-- Infographics with interactive elements -->
                        <tr>
                            <td>{{ __('Infographics with interactive elements') }}</td>
                            <td>
                                <input type="hidden" name="field[22]" value="infographics" />
                                <select name="infographics[points]" class="form-control" id="infographics">
                                    <option value="1" {{ isset($data['infographics']) && $data['infographics']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['infographics']) && $data['infographics']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="infographics[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['infographics']['comments']) ? $data['infographics']['comments'] : '' }}</textarea></td>
                            <td><span id="infographics_points_display">1</span></td>
                        </tr>

                        <!-- Good footer with links for SEO -->
                        <tr>
                            <td>{{ __('Good footer with links for SEO') }}</td>
                            <td>
                                <input type="hidden" name="field[23]" value="footer" />
                                <select name="footer[points]" class="form-control" id="footer">
                                    <option value="1" {{ isset($data['footer']) && $data['footer']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['footer']) && $data['footer']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="footer[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['footer']['comments']) ? $data['footer']['comments'] : '' }}</textarea></td>
                            <td><span id="footer_points_display">1</span></td>
                        </tr>

                        <!-- Interaction elements -->
                        <tr>
                            <td>{{ __('Interaction elements') }}</td>
                            <td>
                                <input type="hidden" name="field[24]" value="interaction" />
                                <select name="interaction[points]" class="form-control" id="interaction">
                                    <option value="1" {{ isset($data['interaction']) && $data['interaction']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['interaction']) && $data['interaction']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="interaction[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['interaction']['comments']) ? $data['interaction']['comments'] : '' }}</textarea></td>
                            <td><span id="interaction_points_display">1</span></td>
                        </tr>

                        <!-- Is there a favicon -->
                        <tr>
                            <td>{{ __('Is there a favicon') }}</td>
                            <td>
                                <input type="hidden" name="field[25]" value="favicon" />
                                <select name="favicon[points]" class="form-control" id="favicon">
                                    <option value="1" {{ isset($data['favicon']) && $data['favicon']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['favicon']) && $data['favicon']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="favicon[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['favicon']['comments']) ? $data['favicon']['comments'] : '' }}</textarea></td>
                            <td><span id="favicon_points_display">1</span></td>
                        </tr>

                        <!-- Usage of people smiling -->
                        <tr>
                            <td>{{ __('Usage of people on the website smiling if appropriate') }}</td>
                            <td>
                                <input type="hidden" name="field[26]" value="feedback" />
                                <select name="feedback[points]" class="form-control" id="feedback">
                                    <option value="1" {{ isset($data['feedback']) && $data['feedback']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['feedback']) && $data['feedback']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="feedback[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['feedback']['comments']) ? $data['feedback']['comments'] : '' }}</textarea></td>
                            <td><span id="feedback_points_display">1</span></td>
                        </tr>

                        <!-- Logo used correctly -->
                        <tr>
                            <td>{{ __('Logo used correctly; clearly communicate what they do in the initial 5 seconds') }}</td>
                            <td>
                                <input type="hidden" name="field[27]" value="logo" />
                                <select name="logo[points]" class="form-control" id="logo">
                                    <option value="1" {{ isset($data['logo']) && $data['logo']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['logo']) && $data['logo']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="logo[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['logo']['comments']) ? $data['logo']['comments'] : '' }}</textarea></td>
                            <td><span id="logo_points_display">1</span></td>
                        </tr>

                        <!-- Static navigation -->
                        <tr>
                            <td>{{ __('Static navigation') }}</td>
                            <td>
                                <input type="hidden" name="field[28]" value="s_navigation" />
                                <select name="s_navigation[points]" class="form-control" id="s_navigation">
                                    <option value="1" {{ isset($data['s_navigation']) && $data['s_navigation']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['s_navigation']) && $data['s_navigation']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="s_navigation[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['s_navigation']['comments']) ? $data['s_navigation']['comments'] : '' }}</textarea></td>
                            <td><span id="s_navigation_points_display">1</span></td>
                        </tr>

                        <!-- Logo linked to homepage -->
                        <tr>
                            <td>{{ __('Logo linked to homepage') }}</td>
                            <td>
                                <input type="hidden" name="field[29]" value="logo_home" />
                                <select name="logo_home[points]" class="form-control" id="logo_home">
                                    <option value="1" {{ isset($data['logo_home']) && $data['logo_home']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['logo_home']) && $data['logo_home']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="logo_home[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['logo_home']['comments']) ? $data['logo_home']['comments'] : '' }}</textarea></td>
                            <td><span id="logo_home_points_display">1</span></td>
                        </tr>
                    </tbody>
                </table>
                <div class="button">
                    <!-- Previous and Submit Buttons -->
                    <button type="button" class="btn btn-secondary prev-step" data-step="2">{{ __('Previous') }}</button>
                    <!-- Next Button -->
                    <button type="button" class="btn btn-primary next-step" data-step="3">{{ __('Next') }}</button>
                </div>
            </div>
            <!-- Step 4: Content and Messaging -->
            <div class="wizard-step" id="step-4" style="display: none;">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <td><strong>{{ __('Item') }}</strong></td>
                            <td><strong>{{ __('Value') }}</strong></td>
                            <td><strong>{{ __('Comments') }}</strong></td>
                            <td><strong>{{ __('Points') }}</strong></td>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Brand Messaging Tagline -->
                        <tr>
                            <td>{{ __('Brand Messaging Tagline available on the website') }}</td>
                            <td>
                                <input type="hidden" name="field[30]" value="brand_tagline" />
                                <select name="brand_tagline[points]" class="form-control" id="brand_tagline">
                                    <option value="1" {{ isset($data['brand_tagline']) && $data['brand_tagline']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['brand_tagline']) && $data['brand_tagline']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="brand_tagline[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['brand_tagline']['comments']) ? $data['brand_tagline']['comments'] : '' }}</textarea></td>
                            <td><span id="brand_tagline_points_display">1</span></td>
                        </tr>

                        <!-- Text on website, right amount -->
                        <tr>
                            <td>{{ __('Text on website, right amount') }}</td>
                            <td>
                                <input type="hidden" name="field[31]" value="text_right_amount" />
                                <select name="text_right_amount[points]" class="form-control" id="text_right_amount">
                                    <option value="1" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 1 ? 'selected' : '' }}>1</option>
                                    <option value="2" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 2 ? 'selected' : '' }}>2</option>
                                    <option value="3" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 3 ? 'selected' : '' }}>3</option>
                                    <option value="4" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 4 ? 'selected' : '' }}>4</option>
                                    <option value="5" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 5 ? 'selected' : '' }}>5</option>
                                </select>
                            </td>
                            <td><textarea name="text_right_amount[comments]" class="form-control" placeholder="Qualify the points awarded.*" required>{{ isset($data['text_right_amount']['comments']) ? $data['text_right_amount']['comments'] : '' }}</textarea></td>
                            <td><span id="text_right_amount_points_display">5</span></td>
                        </tr>

                        <!-- Infographics explaining complex elements -->
                        <tr>
                            <td>{{ __('Infographics explaining complex elements') }}</td>
                            <td>
                                <input type="hidden" name="field[32]" value="ig_expl" />
                                <select name="ig_expl[points]" class="form-control" id="ig_expl">
                                    <option value="1" {{ isset($data['ig_expl']) && $data['ig_expl']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['ig_expl']) && $data['ig_expl']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="ig_expl[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['ig_expl']['comments']) ? $data['ig_expl']['comments'] : '' }}</textarea></td>
                            <td><span id="ig_expl_points_display">1</span></td>
                        </tr>

                        <!-- No spelling errors -->
                        <tr>
                            <td>{{ __('No spelling errors') }}</td>
                            <td>
                                <input type="hidden" name="field[33]" value="spell_well" />
                                <select name="spell_well[points]" class="form-control" id="spell_well">
                                    <option value="1" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['text_right_amount']) && $data['text_right_amount']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="spell_well[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['text_right_amount']['comments']) ? $data['text_right_amount']['comments'] : '' }}</textarea></td>
                            <td><span id="spell_well_points_display">1</span></td>
                        </tr>

                        <!-- Problem & Solution section -->
                        <tr>
                            <td>{{ __('Is there a “Problem & Solution” section?') }}</td>
                            <td>
                                <input type="hidden" name="field[34]" value="prb_sol" />
                                <select name="prb_sol[points]" class="form-control" id="prb_sol">
                                    <option value="1" {{ isset($data['prb_sol']) && $data['prb_sol']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['prb_sol']) && $data['prb_sol']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="prb_sol[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['prb_sol']['comments']) ? $data['prb_sol']['comments'] : '' }}</textarea></td>
                            <td><span id="prb_sol_points_display">1</span></td>
                        </tr>

                        <!-- FAQ’s frequently asked questions -->
                        <tr>
                            <td>{{ __('FAQ’s frequently asked questions on the site') }}</td>
                            <td>
                                <input type="hidden" name="field[35]" value="faq" />
                                <select name="faq[points]" class="form-control" id="faq">
                                    <option value="1" {{ isset($data['faq']) && $data['faq']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['faq']) && $data['faq']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="faq[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['faq']['comments']) ? $data['faq']['comments'] : '' }}</textarea></td>
                            <td><span id="faq_points_display">1</span></td>
                        </tr>

                        <!-- Cohesive with other marketing materials -->
                        <tr>
                            <td>{{ __('Cohesive with other marketing materials, if available') }}</td>
                            <td>
                                <input type="hidden" name="field[36]" value="cohesive" />
                                <select name="cohesive[points]" class="form-control" id="cohesive">
                                    <option value="1" {{ isset($data['home_evolving']) && $data['home_evolving']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['home_evolving']) && $data['home_evolving']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="cohesive[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['home_evolving']['comments']) ? $data['home_evolving']['comments'] : '' }}</textarea></td>
                            <td><span id="cohesive_points_display">1</span></td>
                        </tr>

                        <!-- Home Page evolving -->
                        <tr>
                            <td>{{ __('Home Page that is evolving, changing on a frequent basis') }}</td>
                            <td>
                                <input type="hidden" name="field[37]" value="home_evolving" />
                                <select name="home_evolving[points]" class="form-control" id="home_evolving">
                                    <option value="1" {{ isset($data['home_evolving']) && $data['home_evolving']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['home_evolving']) && $data['home_evolving']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="home_evolving[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['home_evolving']['comments']) ? $data['home_evolving']['comments'] : '' }}</textarea></td>
                            <td><span id="home_evolving_points_display">1</span></td>
                        </tr>

                        <!-- Blog updated/consistent -->
                        <tr>
                            <td>{{ __('Blog - Updated / consistent blog articles') }}</td>
                            <td>
                                <input type="hidden" name="field[38]" value="blog_update" />
                                <select name="blog_update[points]" class="form-control" id="blog_update">
                                    <option value="1" {{ isset($data['blog_update']) && $data['blog_update']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['blog_update']) && $data['blog_update']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="blog_update[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['blog_update']['comments']) ? $data['blog_update']['comments'] : '' }}</textarea></td>
                            <td><span id="blog_update_points_display">1</span></td>
                        </tr>

                        <!-- Last Blog Posted -->
                        <tr>
                            <td>{{ __('When was the last Blog posted?') }}</td>
                            <td>
                                <input type="hidden" name="field[39]" value="last_blog" />
                                <select name="last_blog[points]" class="form-control" id="last_blog">
                                    <option value="1" {{ isset($data['last_blog']) && $data['last_blog']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['last_blog']) && $data['last_blog']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="last_blog[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['last_blog']['comments']) ? $data['last_blog']['comments'] : '' }}</textarea></td>
                            <td><span id="last_blog_points_display">1</span></td>
                        </tr>

                        <!-- Reviews / Testimonials -->
                        <tr>
                            <td>{{ __('Reviews / Testimonials') }}</td>
                            <td>
                                <input type="hidden" name="field[40]" value="review" />
                                <select name="review[points]" class="form-control" id="review">
                                    <option value="1" {{ isset($data['review']) && $data['review']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['review']) && $data['review']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="review[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['review']['comments']) ? $data['review']['comments'] : '' }}</textarea></td>
                            <td><span id="review_points_display">1</span></td>
                        </tr>

                        <!-- Are there News -->
                        <tr>
                            <td>{{ __('Are there News') }}</td>
                            <td>
                                <input type="hidden" name="field[41]" value="news" />
                                <select name="news[points]" class="form-control" id="news">
                                    <option value="1" {{ isset($data['news']) && $data['news']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['news']) && $data['news']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="news[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['news']['comments']) ? $data['news']['comments'] : '' }}</textarea></td>
                            <td><span id="news_points_display">1</span></td>
                        </tr>

                        <!-- About Us -->
                        <tr>
                            <td>{{ __('About Us - About the Company') }}</td>
                            <td>
                                <input type="hidden" name="field[42]" value="about" />
                                <select name="about[points]" class="form-control" id="about">
                                    <option value="1" {{ isset($data['about']) && $data['about']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['about']) && $data['about']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="about[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['about']['comments']) ? $data['about']['comments'] : '' }}</textarea></td>
                            <td><span id="about_points_display">1</span></td>
                        </tr>

                        <!-- Leadership bios -->
                        <tr>
                            <td>{{ __('Leadership bios w/ social links') }}</td>
                            <td>
                                <input type="hidden" name="field[43]" value="social" />
                                <select name="social[points]" class="form-control" id="social">
                                    <option value="1" {{ isset($data['social']) && $data['social']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['social']) && $data['social']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="social[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['social']['comments']) ? $data['social']['comments'] : '' }}</textarea></td>
                            <td><span id="social_points_display">1</span></td>
                        </tr>

                        <!-- YouTube videos on company channel -->
                        <tr>
                            <td>{{ __('YouTube videos on a company channel') }}</td>
                            <td>
                                <input type="hidden" name="field[44]" value="youtube" />
                                <select name="youtube[points]" class="form-control" id="youtube">
                                    <option value="1" {{ isset($data['youtube']) && $data['youtube']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['youtube']) && $data['youtube']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="youtube[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['youtube']['comments']) ? $data['youtube']['comments'] : '' }}</textarea></td>
                            <td><span id="youtube_points_display">1</span></td>
                        </tr>
                    </tbody>
                </table>
                <div class="button">
                    <!-- Previous and Submit Buttons -->
                    <button type="button" class="btn btn-secondary prev-step" data-step="3">{{ __('Previous') }}</button>
                    <!-- Next Button -->
                    <button type="button" class="btn btn-primary next-step" data-step="4">{{ __('Next') }}</button>
                </div>
            </div>
            <!-- Step 5: Conversion and Engagement Tools -->
            <div class="wizard-step" id="step-5" style="display: none;">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <td><strong>{{ __('Item') }}</strong></td>
                            <td><strong>{{ __('Value') }}</strong></td>
                            <td><strong>{{ __('Comments') }}</strong></td>
                            <td><strong>{{ __('Points') }}</strong></td>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Clear Calls to Action -->
                        <tr>
                            <td>{{ __('Clear calls to action') }}</td>
                            <td>
                                <input type="hidden" name="field[45]" value="action" />
                                <select name="action[points]" id="action" class="form-control">
                                    <option value="1" {{ isset($data['action']) && $data['action']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['action']) && $data['action']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="action[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['action']['comments']) ? $data['action']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="action_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Use Forms vs Email Links -->
                        <tr>
                            <td>{{ __('Use Forms vs email links?') }}</td>
                            <td>
                                <input type="hidden" name="field[46]" value="form_email" />
                                <select name="form_email[points]" id="form_email" class="form-control">
                                    <option value="1" {{ isset($data['form_email']) && $data['form_email']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['form_email']) && $data['form_email']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="form_email[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['form_email']['comments']) ? $data['form_email']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="form_email_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Sign Up for a Newsletter -->
                        <tr>
                            <td>{{ __('Sign up for a Newsletter') }}</td>
                            <td>
                                <input type="hidden" name="field[47]" value="newsletter" />
                                <select name="newsletter[points]" id="newsletter" class="form-control">
                                    <option value="1" {{ isset($data['newsletter']) && $data['newsletter']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['newsletter']) && $data['newsletter']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td>
                                <textarea name="newsletter[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['newsletter']['comments']) ? $data['newsletter']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="newsletter_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Buy Button (if eCommerce site) -->
                        <tr>
                            <td>{{ __('Buy button, if eCommerce site') }}</td>
                            <td>
                                <input type="hidden" name="field[48]" value="buy_btn" />
                                <select name="buy_btn[points]" id="buy_btn" class="form-control">
                                    <option value="1" {{ isset($data['buy_btn']) && $data['buy_btn']['points']  == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['buy_btn']) && $data['buy_btn']['points']  == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="buy_btn[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['buy_btn']['comments']) ? $data['buy_btn']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="buy_btn_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Get Quote CTA -->
                        <tr>
                            <td>{{ __('Get Quote CTA') }}</td>
                            <td>
                                <input type="hidden" name="field[49]" value="cta" />
                                <select name="cta[points]" id="cta" class="form-control">
                                    <option value="1" {{ isset($data['cta']) && $data['cta']['points']  == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['cta']) && $data['cta']['points']  == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="cta[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['cta']['comments']) ? $data['cta']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="cta_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Download Now (White paper or PDF) -->
                        <tr>
                            <td>{{ __('Download Now (White paper or PDF)') }}</td>
                            <td>
                                <input type="hidden" name="field[50]" value="pdf" />
                                <select name="pdf[points]" id="pdf" class="form-control">
                                    <option value="1" {{ isset($data['pdf']) && $data['pdf']['points']  == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['pdf']) && $data['pdf']['points']  == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="pdf[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['pdf']['comments']) ? $data['pdf']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="pdf_points_display">1</span>
                            </td>
                        </tr>

                        <!-- How Many PDFs Available to Download -->
                        <tr>
                            <td>{{ __('How many PDF’s available to download') }}</td>
                            <td>
                                <input type="hidden" name="field[51]" value="pdf_download" />
                                <input type="number" name="pdf_download[points]" class="form-control" value="{{ isset($data['pdf_download']) && $data['pdf_download']['points']  ? $data['pdf_download']['points']  : ''}}">
                            </td>
                            <td><textarea name="pdf_download[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['pdf_download']['comments']) ? $data['pdf_download']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="pdf_download_points_display">0</span>
                            </td>
                        </tr>

                        <!-- Use of Video -->
                        <tr>
                            <td>{{ __('Use of Video') }}</td>
                            <td>
                                <input type="hidden" name="field[52]" value="video" />
                                <select name="video[points]" id="video" class="form-control">
                                    <option value="1" {{ isset($data['video']) && $data['video']['points']  == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['video']) && $data['video']['points']  == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="video[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['video']['comments']) ? $data['video']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="video_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Chat Feature -->
                        <tr>
                            <td>{{ __('Chat Feature') }}</td>
                            <td>
                                <input type="hidden" name="field[53]" value="chat" />
                                <select name="chat[points]" id="chat" class="form-control">
                                    <option value="1" {{ isset($data['chat']) && $data['chat']['points']  == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['chat']) && $data['chat']['points']  == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="chat[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['chat']['comments']) ? $data['chat']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="chat_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Easy to Find Contact Information -->
                        <tr>
                            <td>{{ __('Easy to find Contact information') }}</td>
                            <td>
                                <input type="hidden" name="field[54]" value="contact_info" />
                                <select name="contact_info[points]" id="contact_info" class="form-control">
                                    <option value="1" {{ isset($data['contact_info']) && $data['contact_info']['points']  == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['contact_info']) && $data['contact_info']['points']  == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="contact_info[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['contact_info']['comments']) ? $data['contact_info']['comments'] : '' }}</textarea></td>
                            <td>
                                <span id="contact_info_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Capture the Contact Information -->
                        <tr>
                            <td>{{ __('Capture the Contact Information') }}</td>
                            <td>
                                <input type="hidden" name="field[55]" value="capture_cnt" />
                                <select name="capture_cnt[points]" id="capture_cnt" class="form-control">
                                    <option value="1" {{ isset($data['capture_cnt']) && $data['capture_cnt']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['capture_cnt']) && $data['capture_cnt']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="capture_cnt[comments]" class="form-control" placeholder="Paste general contact information here." required>{{ isset($data['capture_cnt']['comments']) ? $data['capture_cnt']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="capture_cnt_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Interaction Opportunities within the Site -->
                        <tr>
                            <td>{{ __('Interaction Opportunities within the site') }}</td>
                            <td>
                                <input type="hidden" name="field[56]" value="inter_opp" />
                                <select name="inter_opp[points]" id="inter_opp" class="form-control">
                                    <option value="1" {{ isset($data['inter_opp']) && $data['inter_opp']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['inter_opp']) && $data['inter_opp']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="inter_opp[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['inter_opp']['comments']) ? $data['inter_opp']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="inter_opp_points_display">1</span>
                            </td>
                        </tr>

                        <!-- Good Custom Photography or Stock Photography -->
                        <tr>
                            <td>{{ __('Good custom photography or stock photography') }}</td>
                            <td>
                                <input type="hidden" name="field[57]" value="photography" />
                                <select name="photography[points]" id="photography" class="form-control">
                                    <option value="1" {{ isset($data['photography']) && $data['photography']['points'] == 1 ? 'selected' : '' }}>Yes</option>
                                    <option value="0" {{ isset($data['photography']) && $data['photography']['points'] == 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                            <td><textarea name="photography[comments]" class="form-control" placeholder="Add any additional comments here...">{{ isset($data['photography']['comments']) ? $data['photography']['comments'] : '' }}</textarea>
                            </td>
                            <td>
                                <span id="photography_points_display">1</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="button">
                    <!-- Previous and Submit Buttons -->
                    <button type="button" class="btn btn-secondary prev-step" data-step="4">{{ __('Previous') }}</button>
                    <button type="submit" class="btn btn-primary next-step">{{ __('Submit') }}</button>
                </div>
            </div>
        </form>
    </div>

</div>
<div class="modal" id="syncLinkmodal">
    <div class="modal-dialog modal-dialog-centered" role="dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title" id="modal-label">Dead link checker</h6>
                <button type="button" class="close d-flex align-items-center justify-content-center width-12 height-14" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" class="d-flex align-items-center"><svg xmlns="http://www.w3.org/2000/svg" class="fill-current width-4 height-4" viewBox="0 0 16 16">
                            <rect width="16" height="16" style="fill:none"></rect>
                            <path d="M9.41,8l5.3-5.29a1,1,0,1,0-1.42-1.42L8,6.59,2.71,1.29A1,1,0,0,0,1.29,2.71L6.59,8l-5.3,5.29a1,1,0,0,0,0,1.42,1,1,0,0,0,1.42,0L8,9.41l5.29,5.3a1,1,0,0,0,1.42,0,1,1,0,0,0,0-1.42Z"></path>
                        </svg></span>
                </button>
            </div>
            <div class="modal-body py-0">
                <div class="position-absolute top-0 right-0 bottom-0 left-0 align-items-center justify-content-center custom_loader" style="display: none;">
                    <span role="status" class=" spinner-border width-8 height-8"></span>
                </div>
                <!-- Progress Bar (Optional) -->
                <div class="progress" style="height: 7px;">
                    <div id="progress-bar" data-total="0" class="progress-bar progress-bar-striped" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                </div>

                <!-- Tables for All Links and Broken Links -->
                <div class="broken_links_wrapper">
                    <!-- All Links Table -->
                    <div class="links">
                        <h6>All Links</h6>
                        <ul id="all-links-list">
                            <!-- Data will be populated here -->
                        </ul>
                    </div>
                    <!-- Broken Links Table -->
                    <div class="links">
                        <h6>Broken Links</h6>
                        <ul id="broken-links-list">
                            <!-- Data will be populated here -->
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="submit" id="modal-button" class="btn btn-success">Ok</button>
            </div>
        </div>
    </div>
</div>
<script>
    'use strict';
    window.addEventListener('DOMContentLoaded', function() {
        let currentStep = 1;
        let result = 0;

        // Handle "next step" button click using jQuery
        jQuery(document).on('click', '.next-step', function(event) {
            event.preventDefault(); // Prevent default form submission
            // Iterate through each input field with name containing "[points]"

            var isValid = true;

            $(`#step-${currentStep} input[required], #step-${currentStep} textarea[required]`).each(function() {
                var inputField = $(this);
                if (inputField.val().trim() === '') {
                    // If the field is empty, add an error message
                    inputField.addClass('is-invalid'); // Optionally add 'is-invalid' class
                    if (inputField.siblings('.invalid-feedback').length === 0) {
                        // Append error message if not already appended
                        inputField.after('<span class="invalid-feedback">This field is required</span>');
                    }
                    isValid = false; // Set the form validity to false
                } else {
                    // If the field is filled, remove the error message and class
                    inputField.removeClass('is-invalid');
                    inputField.siblings('.invalid-feedback').remove();
                }
            });

            // Get values of all input fields inside a specific step
            let inputValues = {};
            jQuery(`#step-${currentStep} input, #step-${currentStep} textarea, #step-${currentStep} select`).each(function() {
                let inputType = jQuery(this).attr('type');
                let inputName = jQuery(this).attr('name');
                // Check if it's a checkbox
                if (inputType === 'checkbox') {
                    // If it's checked, store its value
                    if (jQuery(this).is(':checked')) {
                        // Check if the inputName already exists in the inputValues object
                        if (inputValues[inputName]) {
                            inputValues[inputName] += ',' + jQuery(this).val(); // Append the value
                        } else {
                            inputValues[inputName] = jQuery(this).val(); // First selected value
                        }
                    }
                }
                // Check if it's a radio button
                else if (inputType === 'radio') {
                    if (jQuery(this).is(':checked')) {
                        inputValues[inputName] = jQuery(this).val(); // Store the checked radio button value
                    }
                }
                // Handle text-based inputs and textareas
                else if (inputType === 'text' || inputType === 'password' || inputType === 'email' || inputType === 'hidden' || inputType === 'number') {
                    inputValues[inputName] = jQuery(this).val();
                } else if (this.tagName === 'TEXTAREA') {
                    inputValues[inputName] = jQuery(this).val();
                }
                // Handle <select> elements
                else if (this.tagName === 'SELECT') {
                    if (inputName == "seo[points][]") {
                        var array = jQuery(this).val(); // Get the value of the input field

                        // If the value is an array (or can be split into an array), join it into a string
                        if (Array.isArray(array)) {
                            var stringValue = array.join(','); // Join the array elements into a string with commas
                        } else {
                            var stringValue = array; // If it's not an array, just use the value as is
                        }
                        console.log("stringValue", stringValue)
                        inputValues.seo_value = stringValue;
                        inputValues[inputName] = jQuery('#seo_points_display').text(); // Get the selected value of the select element
                    } else {
                        inputValues[inputName] = jQuery(this).val(); // Get the selected value of the select element
                    }

                }
            });
            inputValues.currentStep = currentStep;
            if (inputValues && isValid) {
                if (currentStep == 5) {
                    jQuery('span[id*="_points_display"]').each(function() {
                        // Get the value of the input field and add it to the total
                        let value = parseFloat(jQuery(this).text()); // parseFloat to handle decimal values
                        if (!isNaN(value)) { // Ensure the value is a valid number
                            result += Number(value);
                        }
                    });
                }
                // Prepare data to be sent in the AJAX request
                let requestData = inputValues;

                requestData.reportid = jQuery('input[name="reportid"]').val();
                requestData.url = jQuery('input[name="url"]').val();
                requestData.company = jQuery('input[name="company"]').val();
                requestData.contact_name = jQuery('input[name="contact_name"]').val();
                requestData.result = result;
                let action = jQuery('#wizard-form').attr('action');
                // Make the AJAX call using jQuery
                jQuery.ajax({
                    url: currentStep == 1 ? action : '/reports/data', // URL from the form's action attribute
                    method: 'POST',
                    data: requestData,
                    headers: {
                        'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
                    },
                    beforeSend: function() { // Called before the request is sent
                        jQuery('.custom_loader').css('display', 'flex')
                    },
                    success: function(data) {
                        if (data.success == true) {
                            // Move to the next step if the submission is successful
                            jQuery(`#step-${currentStep}`).hide();
                            jQuery(`#step-${currentStep}`).hide();
                            if (data?.reports) {
                                jQuery('input[name="reportid"]').val(data.reports[0].id);
                            }
                            if (currentStep == 5) {
                                // Get the current URL
                                let currentUrl = window.location.href;

                                // Remove the last two path segments
                                let newUrl = currentUrl.substring(0, currentUrl.lastIndexOf('/', currentUrl.lastIndexOf('/') - 1));

                                // If there is a trailing slash, remove it
                                if (newUrl.endsWith('/')) {
                                    newUrl = newUrl.slice(0, -1);
                                }

                                // Redirect to the modified URL
                                window.location.href = newUrl;
                            } else {
                                currentStep = currentStep + 1;
                                jQuery(`#step-${currentStep}`).show();
                                updateStepVisibility()
                            }
                            // if (data?.data) {
                            //     // Set the data into the form fields based on the object
                            //     for (var key in data.data) {
                            //         if (data.data.hasOwnProperty(key)) {
                            //             var value = data.data[key];

                            //             // If the field is a select dropdown, set the value directly
                            //             var selectElement = $('select[name="' + key + '[points]"]');
                            //             var points = '#' + key + '_points_display';
                            //             if (jQuery(points + ' ~ svg').length == 0) {
                            //                 jQuery(points).after('<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="none" style="margin-left: 5px;width: 16px;height: 16px;"><circle cx="12" cy="12" r="10" fill="#4CAF50"></circle><path d="M6 12l4 4L18 8" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>')
                            //             }
                            //             if (selectElement.length > 0) {
                            //                 // If the field is seo (multi-select), set the selected values
                            //                 if (key === 'seo' && Array.isArray(value)) {
                            //                     // For multi-select fields (like 'seo'), select the values
                            //                     selectElement.val(value); // Pass the array of values (1, 2)
                            //                     selectElement.trigger('change');
                            //                 } else {
                            //                     // For regular select boxes, set the selected value to Yes/No
                            //                     selectElement.val(value);
                            //                     selectElement.trigger('change');
                            //                 }
                            //             }
                            //         }
                            //     }
                            // }
                            jQuery('.invalid-feedback').remove();
                            jQuery('.form-control.is-invalid').removeClass('is-invalid');
                            jQuery('.custom_loader').hide();
                        } else {
                            $('#customMessage').text(data.message).fadeIn();

                            // Hide the message after 5 seconds
                            setTimeout(function() {
                                $('#customMessage').fadeOut();
                            }, 5000);
                            jQuery('.custom_loader').hide();
                        }
                    },
                    error: function(xhr, status, error) {
                        if (xhr?.responseJSON?.errors) {
                            // Clear any previous error messages
                            $('.invalid-feedback').remove();

                            // Loop through each field in the 'errors' object
                            $.each(xhr?.responseJSON?.errors, function(fieldName, errorMessages) {
                                // Find the input field by its name attribute
                                let inputField = $(`[name="${fieldName}"]`);

                                // If the input field exists, append the error message below it
                                if (inputField.length) {
                                    // Create the error message container (using a <span> with 'invalid-feedback' class)
                                    let errorContainer = $('<span>', {
                                        class: 'invalid-feedback', // Bootstrap class for invalid feedback
                                        role: 'alert', // For accessibility
                                        text: errorMessages.join(', ') // Join multiple error messages (if any)
                                    });

                                    // Append the error message below the input field
                                    inputField.after(errorContainer);

                                    // Optionally, add 'is-invalid' class to the input field (if you're using Bootstrap)
                                    inputField.addClass('is-invalid');
                                }
                            });

                        } else {
                            var alertHTML = '<div class="alert alert-danger" role="alert">' + xhr?.responseJSON?.message + '</div>';

                            // Append the alert to the container
                            $('#wizard-form').prepend(alertHTML); // Optionally, you can hide the alert after 5 seconds
                            setTimeout(function() {
                                $('#wizard-form .alert').fadeOut(); // Fade out the first alert (the one we just prepended)
                            }, 5000);

                        }
                        jQuery('.custom_loader').hide();
                    }
                });
            }
        });

        // Handle "previous step" button click using jQuery
        jQuery('.prev-step').on('click', function() {
            let prev_step = Number(jQuery(this).attr('data-step'));
            currentStep = prev_step;
            jQuery('.wizard-step').hide();
            jQuery(`#step-${currentStep}`).show();
            // Call function to update the visibility of list items
            updateStepVisibility();
        });

        jQuery(document).on('change', '#wizard-form select', function() {
            // Get the selected value
            var selectedValue = jQuery(this).val();
            var selectedId = jQuery(this).attr('id');
            if (jQuery(this).attr('multiple')) {
                selectedValue = selectedValue?.length
            }
            // Get the corresponding display field (input field) by changing the select id to match the display input field id
            var displayFieldId = "#" + selectedId + "_points_display"; // Extract the number after the last underscore
            // Set the value of the corresponding input field
            jQuery(displayFieldId).html(selectedValue); // Display the selected value
        });

        // Function to update the visibility of list items based on currentStep
        function updateStepVisibility() {
            jQuery('#reports-tab li').each(function() {
                var step = jQuery(this).index() + 1; // Assuming you store step values in data attributes like data-step="1"
                if (currentStep == step) {
                    jQuery(this).find('a').addClass('active'); // Show the <li> if its step is higher than the currentStep
                    jQuery(this).find('a').removeClass('disable'); // Show the <li> if its step is higher than the currentStep
                    jQuery(this).find('a').removeClass('completed'); // Show the <li> if its step is higher than the currentStep
                } else if (currentStep > step) {
                    jQuery(this).find('a').addClass('completed'); // Show the <li> if its step is higher than the currentStep
                    jQuery(this).find('a').removeClass('disable'); // Show the <li> if its step is higher than the currentStep
                    jQuery(this).find('a').removeClass('active'); // Show the <li> if its step is higher than the currentStep
                } else {
                    jQuery(this).find('a').addClass('disable'); // Show the <li> if its step is higher than the currentStep
                    jQuery(this).find('a').removeClass('active'); // Show the <li> if its step is higher than the currentStep
                    jQuery(this).find('a').removeClass('completed'); // Show the <li> if its step is higher than the currentStep
                }
            });
        }

        // Initial setup to show/hide based on the currentStep
        updateStepVisibility();

        // Event listener for when an <li> is clicked
        jQuery('#reports-tab li').on('click', function() {
            // Get the index of the clicked <li>
            var clickedIndex = jQuery(this).index() + 1;
            // Update currentStep to the clicked index
            currentStep = clickedIndex;
            jQuery('.wizard-step').hide();
            jQuery(`#step-${currentStep}`).show();
            // Call function to update the visibility of list items
            updateStepVisibility();
        });

        // Handle "next step" button click using jQuery
        jQuery('.sync.btn').on('click', function(event) {
            let requestData = {};
            requestData.url = jQuery('input[name="url"]').val();
            requestData.company = jQuery('input[name="company"]').val();
            requestData.contact_name = jQuery('input[name="contact_name"]').val();
            event.preventDefault(); // Prevent default form submission
            jQuery('#syncLinkmodal').addClass('fade show').css('display', "block");
            jQuery('body').append('<div class="modal-backdrop fade show"></div>');
            jQuery(".broken_links_wrapper").find(".sync-message").remove();
            // Make the AJAX call using jQuery
            // Make the AJAX call using jQuery
            jQuery.ajax({
                url: '/reports/synclink',
                method: 'POST',
                data: requestData,
                headers: {
                    'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
                },
                beforeSend: function() { // Called before the request is sent
                    jQuery('#syncLinkmodal .custom_loader').css('display', 'flex');
                },
                success: function(data) {


                    // Clear previous table data
                    $('#all-links-list').empty();
                    $('#broken-links-list').empty();

                    let totalLinks = data.data.totalLinks;
                    let processedLinks = 0;
                    // Populate the All Links list
                    if (data.success && data.data.allLinks.length > 0) {
                        data.data.allLinks.forEach(function(link) {
                            $('#all-links-list').append(`<li><a href="${link}" target="_blank">${link}</a></li>`);
                        });


                    } else {
                        $('#all-links-list').append('<li>No links available</li>');
                    }

                    // Populate the Broken Links list
                    if (data.success && data.data.brokenLinks.length > 0) {
                        data.data.brokenLinks.forEach(function(link) {
                            $('#broken-links-list').append(`<li><a href="${link}" target="_blank">${link}</a></li>`);
                        });
                    } else {
                        $('#broken-links-list').append('<li>No broken links found</li>');
                    }
                    updateProgressBar(data.data.allLinks.length, totalLinks,data.data.brokenLinks.length);
                    checkSyncStatus(data.data.allLinks[0], data.data.allLinks, data.data.brokenLinks);
                    jQuery('#syncLinkmodal .custom_loader').hide();
                },
                error: function(xhr, status, error) {
                    // Handle errors (validation, server errors, etc.)
                    jQuery('#syncLinkmodal .custom_loader').hide();
                    var alertHTML = '<div class="alert alert-danger" role="alert">' + xhr?.responseJSON?.message + '</div>';
                    $('#syncLinkmodal .modal-body').prepend(alertHTML);
                    setTimeout(function() {
                        $('#syncLinkmodal .modal-body .alert').fadeOut();
                    }, 5000);
                }
            });

        })
        jQuery(document).on('click', '.modal-header .close, body .modal-backdrop,.modal-footer .btn.btn-secondary', function() {
            jQuery('#syncLinkmodal').removeClass('fade show').css('display', "none");
            jQuery('body .modal-backdrop').remove();
        })

        jQuery(document).on('click', '.modal-footer .btn.btn-success', function() {
            var linkArray = [];
            $('#broken-links-list li a').each(function() {
                linkArray.push($(this).attr('href'));
            });
            var linkString = linkArray.join(', ');
            jQuery('textarea[name="broken_links[comments]"]').val(linkString);
            jQuery('#syncLinkmodal').removeClass('fade show').css('display', "none");
            jQuery('body .modal-backdrop').remove();
            if (linkArray.length > 0) {
                // If the field is a select dropdown, set the value directly
                var selectElement = $('select[name="broken_links[points]"]');
                var points = '#broken_links_points_display';
                if (jQuery(points + ' ~ svg').length == 0) {
                    jQuery(points).after('<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="none" style="margin-left: 5px;width: 16px;height: 16px;"><circle cx="12" cy="12" r="10" fill="#4CAF50"></circle><path d="M6 12l4 4L18 8" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>')
                }
                if (selectElement.length > 0) {
                    // If the field is seo (multi-select), set the selected values
                    // For regular select boxes, set the selected value to Yes/No
                    selectElement.val(0);
                    selectElement.trigger('change');
                }
            }

        })

        function updateProgressBar(processedLinks, totalLinks,broken_links) {
            $('#progress-bar').attr('data-total', totalLinks);
            let progressPercentage = (processedLinks / totalLinks) * 100;
            $('#progress-bar').css('width', progressPercentage + '%').attr('aria-valuenow', progressPercentage);
            if(progressPercentage == 0){
                if(broken_links == 0){
                    $(".broken_links_wrapper").append("<div class='sync-message text-center w-100'><h3 class='text-success'> No broken links found!!</h3></div>");
                }else{
                    $(".broken_links_wrapper").append("<div class='sync-message text-center w-100'><h3 class='text-danger'> Broken links found!!</h3></div>");
                }
            } 
        }


        // Function to check sync status for all links
        function checkSyncStatus(link, allLinks, brokenLinks) {
            let requestData = {};
            requestData.url = jQuery('input[name="url"]').val();
            requestData.company = jQuery('input[name="company"]').val();
            requestData.contact_name = jQuery('input[name="contact_name"]').val();
            requestData.link = link;
            requestData.allLinks = allLinks;
            requestData.brokenLinks = brokenLinks;
            jQuery.ajax({
                url: '/reports/checklink', // Adjust the URL accordingly
                method: 'POST',
                data: requestData,
                headers: {
                    'X-CSRF-TOKEN': jQuery('meta[name="csrf-token"]').attr('content')
                },
                success: function(data) {
                    let processedLinks = 0;
                    let totalLinks = $('#progress-bar').attr('data-total');
                    // Clear previous table data
                    $('#all-links-list').empty();
                    $('#broken-links-list').empty();
                    // Populate the All Links list
                    if (data.success && data.data.allLinks.length > 0) {
                        data.data.allLinks.forEach(function(link) {
                            $('#all-links-list').append(`<li><a href="${link}" target="_blank">${link}</a></li>`);
                        });

                        if (jQuery('#syncLinkmodal.show').length == 1) {
                            checkSyncStatus(data.data.allLinks[0], data.data.allLinks, data.data.brokenLinks);
                        }
                    } else {
                        $('#all-links-list').append('<li>No links available</li>');
                    }

                    // Populate the Broken Links list
                    if (data.success && data.data.brokenLinks.length > 0) {
                        data.data.brokenLinks.forEach(function(link) {
                            $('#broken-links-list').append(`<li><a href="${link}" target="_blank">${link}</a></li>`);
                        });
                    } else {
                        $('#broken-links-list').append('<li>No broken links found</li>');
                    }

                    updateProgressBar(data.data.allLinks.length, totalLinks,data.data.brokenLinks.length);
                },
                error: function(xhr, status, error) {
                    console.log(`Error checking sync status for ${link}: ${xhr.responseJSON.message}`);
                }
            });
        }
        $(document).ready(function() {
            jQuery('select[name*="[points]"]').each(function() {
                // Get the current ID
                var currentId = $(this).attr('id');
                // Remove the '_points_display' from the ID
                var newId = currentId + "_points_display";
                let value = jQuery(this).val(); // parseFloat to handle decimal values 
                if ($(this).attr('multiple')) {
                    $('#' + newId).text(value.length); // Select "Option 2"
                } else {
                    $('#' + newId).text(value); // Select "Option 2"
                }
            });
        })
    });
</script>

@if(request()->is('admin/*'))
@include('admin.users.partials.card', ['user' => $report->user])
@endif