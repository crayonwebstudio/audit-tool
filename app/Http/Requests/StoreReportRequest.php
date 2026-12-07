<?php

namespace App\Http\Requests;

use App\Rules\FieldNotPresentRule;
use App\Rules\ReportLimitGateRule;
use App\Rules\ValidateBadWordsRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        // The report-creation limit only gates creating a new report.
        // The wizard's later steps (POST /reports/data, /synclink,
        // /checklink) save data onto a report that already exists, so
        // the gate must not run there, or a user at their limit could
        // never finish a wizard they already started.
        $isCreation = $this->route() && $this->route()->getName() === 'reports.new';

        // If the user is logged-in
        if (Auth::check()) {
            $rules = [
                'url' => ['bail', 'required', 'max:2048', 'url', new ValidateBadWordsRule(), ...($isCreation ? [new ReportLimitGateRule($this->user())] : [])],
                'sitemap' => ['nullable', 'integer', 'between:0,1'],
                'privacy' => ['nullable', 'integer', 'between:0,2'],
                'password' => [Rule::requiredIf($this->input('privacy') == 2), 'nullable', 'string', 'min:1', 'max:128'],
                // Crayonweb custom fields, from the old report form.
                // Company and contact name are required again, as in
                // the old app, but only for the manual wizard (a
                // request carrying currentStep): the quick automated
                // form and the API keep them optional, and the
                // nullable columns stay as the safety net.
                'company' => [Rule::requiredIf($this->input('currentStep') !== null), 'nullable', 'string', 'max:255'],
                'contact_name' => [Rule::requiredIf($this->input('currentStep') !== null), 'nullable', 'string', 'max:255'],
                'website_type' => ['nullable', 'array'],
                'website_goals' => ['nullable', 'array'],
                'comment' => ['nullable', 'string'],
            ];
        } else {
            $rules = [
                'url' => ['bail', 'required', 'max:2048', 'url', new ValidateBadWordsRule()],
                'sitemap' => [new FieldNotPresentRule()],
                'privacy' => ['nullable', 'integer', 'between:0,2'],
                'password' => [new FieldNotPresentRule()],
                formatCaptchaFieldName() => config('settings.captcha_driver') ? ['required', 'captcha'] : [],
                // Crayonweb custom fields, from the old report form.
                'company' => [Rule::requiredIf($this->input('currentStep') !== null), 'nullable', 'string', 'max:255'],
                'contact_name' => [Rule::requiredIf($this->input('currentStep') !== null), 'nullable', 'string', 'max:255'],
                'website_type' => ['nullable', 'array'],
                'website_goals' => ['nullable', 'array'],
                'comment' => ['nullable', 'string'],
            ];
        }

        return $rules;
    }
}
