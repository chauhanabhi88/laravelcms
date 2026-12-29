<?php

namespace Modules\Contact\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Rules\Honeypot;

class StoreContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * HTML is removed before the text is checked and stored.
     */
    protected function prepareForValidation(): void
    {
        foreach (['name', 'content'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim(strip_tags($this->input($field)))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:191'],
            'contact_number' => ['nullable', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'content' => ['required', 'string', 'max:2000'],
            'website_url' => [new Honeypot],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_number.regex' => trans('contact::contact_front.messages.phone_invalid'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'content' => trans('contact::contact_front.labels.enter_question'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('contact.index', updateUrlParams(['type' => config('core.route_type')]));
    }
}
