@extends('installer.layout', ['step' => 4])

@section('title', __('Site and admin'))

@section('content')
    <form class="card" method="post" action="{{ route('installer.install') }}">
        @csrf
        @if (session('database_version'))
            <p class="ok">{{ __('Connected to the database.') }} <span class="muted ltr">{{ session('database_version') }}</span></p>
        @endif

        @error('install')
            <div class="alert" role="alert">{{ $message }}</div>
        @enderror

        <h2>{{ __('Your site') }}</h2>

        <div class="field">
            <label for="site_name">{{ __('Site name') }}</label>
            <input id="site_name" name="site_name" required maxlength="100"
                   value="{{ old('site_name') }}" @error('site_name') aria-invalid="true" @enderror>
            @error('site_name') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="site_url">{{ __('Site address') }}</label>
            <input id="site_url" name="site_url" type="url" class="ltr" dir="ltr" required
                   value="{{ old('site_url', $siteUrl) }}" @error('site_url') aria-invalid="true" @enderror>
            @error('site_url') <p class="error">{{ $message }}</p> @enderror
            <p class="muted">{{ __('Use https:// only if the site already opens with https.') }}</p>
        </div>

        <h2>{{ __('Your admin account') }}</h2>

        <div class="field">
            <label for="admin_name">{{ __('Name') }}</label>
            <input id="admin_name" name="admin_name" required autocomplete="name"
                   value="{{ old('admin_name') }}" @error('admin_name') aria-invalid="true" @enderror>
            @error('admin_name') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="admin_email">{{ __('Email') }}</label>
            <input id="admin_email" name="admin_email" type="email" class="ltr" dir="ltr" required autocomplete="email"
                   value="{{ old('admin_email') }}" @error('admin_email') aria-invalid="true" @enderror>
            @error('admin_email') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="admin_password">{{ __('Password') }}</label>
            <input id="admin_password" name="admin_password" type="password" class="ltr" dir="ltr" required
                   autocomplete="new-password" @error('admin_password') aria-invalid="true" @enderror>
            @error('admin_password') <p class="error">{{ $message }}</p> @enderror
            <p class="muted">{{ __('At least 12 characters. A short sentence is easy to remember.') }}</p>
        </div>

        <div class="field">
            <label for="admin_password_confirmation">{{ __('Repeat the password') }}</label>
            <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" class="ltr"
                   dir="ltr" required autocomplete="new-password">
        </div>

        <p class="muted">{{ __('Installing creates the tables and can take up to a minute. Do not close this page.') }}</p>

        <div class="actions">
            <button type="submit">{{ __('Install') }}</button>
            <a href="{{ route('installer.database') }}">{{ __('Back') }}</a>
        </div>
    </form>
@endsection
