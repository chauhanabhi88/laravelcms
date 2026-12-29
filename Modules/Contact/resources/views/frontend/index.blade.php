@extends('theme::layouts.frontend.master')

@section('title')
    {!! trans('contact::contact_front.titles.contact_us') !!}
@endsection

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-12">
            <h2 class="mb-4">{{ trans('contact::contact_front.titles.contact_us') }}</h2>
            {{ formStart(null, "", 'contact.store', updateUrlParams(['type' => config('core.route_type')]), ['id' => 'contact-form']) }}
            <div class="row">
                <div class="col-lg-6">
                    {{ normalText("name", "contact::contact_front.labels.name", $errors, null, ["class" => "form-control required"]) }}
                </div>
                <div class="col-lg-6">
                    {{ normalInputOfType("email", "email", "contact::contact_front.labels.email", $errors, null, ["class" => "form-control required", "placeholder" => ""]) }}
                </div>
                <div class="col-lg-6">
                    {{ normalText("contact_number", "contact::contact_front.labels.phone", $errors) }}
                </div>
                <div class="col-lg-12">
                    {{ normalTextarea("content", "contact::contact_front.labels.enter_question", $errors, null, ["class" => "form-control required", "rows" => 5, "placeholder" => ""]) }}
                </div>
            </div>
            @include('core::partials.honeypot')
            {!! $errors->first('website_url', '<label class="error">:message</label>') !!}
            <button class="btn btn-primary" type="submit">{{ trans('contact::contact_front.buttons.send') }}</button>
            {{ formEnd() }}
        </div>
    </div>
</div>
@stop
