<?php

namespace Modules\Customer\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $minPasswordLength = (int) settings('customer', 'min_password_length') ?: 8;

        return [

            'password' => [
                'required',
                'confirmed',
                'min:'.$minPasswordLength,             // must be at least 10 characters in length
                'max:'.((int) settings('customer', 'max_password_length') ?: 64),
                'regex:/[a-z]/',      // must contain at least one lowercase letter
                'regex:/[A-Z]/',      // must contain at least one uppercase letter
                'regex:/[0-9]/',      // must contain at least one digit
                'regex:'.config('core.special_character_regex_server'), // must contain a special character
            ],
            // The password is confirmed by `password_confirmation`; `cpassword` is still checked when sent.
            'cpassword' => 'nullable|same:password',
            'old_password' => 'required',
        ];
    }

    public function messages()
    {
        return [
            'password.min' => trans('customer::customer.messages.invalid_password', ['password_length' => settings('customer', 'min_password_length'), 'max_password_length' => settings('customer', 'max_password_length')]),
            'password.regex' => trans('customer::customer.messages.invalid_password', ['password_length' => settings('customer', 'min_password_length'), 'max_password_length' => settings('customer', 'max_password_length')]),
            'password.max' => trans('customer::customer.messages.invalid_password', ['password_length' => settings('customer', 'min_password_length'), 'max_password_length' => settings('customer', 'max_password_length')]),
            'old_password' => trans('customer::customer.messages.invalid_password'),
        ];
    }
}
