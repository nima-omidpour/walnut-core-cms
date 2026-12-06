@extends('installer.layout')

@section('title', __('Installed'))

@section('content')
    <section class="card">
        <h2 class="ok">{{ __('Walnut is installed.') }}</h2>
        <p>{{ __('Sign in to the admin panel with :email and the password you chose.', ['email' => $email]) }}</p>
        <p class="muted">{{ __('The installer is now switched off. Next, add the cron job from the setup guide so scheduled posts, images and emails are processed.') }}</p>
        <div class="actions">
            <a class="button" href="{{ $adminUrl }}">{{ __('Go to the admin panel') }}</a>
            <a href="{{ $siteUrl }}">{{ __('View the site') }}</a>
        </div>
    </section>
@endsection
