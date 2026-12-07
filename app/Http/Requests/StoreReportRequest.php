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
        // If the user is logged-in
        if (Auth::check()) {
            $rules = [
                'url' => ['bail', 'required', 'max:2048', 'url', new ValidateBadWordsRule()],
                'company' => ['required', 'string', 'max:255'], // Add company field validation
                'contact_name' => ['required', 'string', 'max:255'], // Add contact_name field validation
            ];
        } else {
            $rules = [
                'url' => ['bail', 'required', 'max:2048', 'url', new ValidateBadWordsRule()],
                'company' => ['required', 'string', 'max:255'], // Add company field validation
                'contact_name' => ['required', 'string', 'max:255'], // Add contact_name field validation
                formatCaptchaFieldName() => config('settings.captcha_driver') ? ['required', 'captcha'] : [],
            ];
        }

        return $rules;
    }
}
