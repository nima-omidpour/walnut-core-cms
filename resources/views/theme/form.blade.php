{{-- Where a form sent without JavaScript ends up: the thanks, or the form again with what was
     wrong. --}}
@extends('theme::layouts.base')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <article class="form-page">
        <h1>{{ $publicForm->form->name }}</h1>
        @if ($sent)
            <p class="form__success" role="status">{{ $publicForm->successMessage() }}</p>
        @else
            @include('theme::partials.form', ['publicForm' => $publicForm])
        @endif
        <p><a href="{{ $back }}">{{ __('Back') }}</a></p>
    </article>
@endsection
