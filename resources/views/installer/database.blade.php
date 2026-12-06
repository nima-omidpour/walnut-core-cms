@extends('installer.layout', ['step' => 3])

@section('title', __('Database'))

@section('content')
    <form class="card" method="post" action="{{ route('installer.database.save') }}">
        @csrf
        <h2>{{ __('Database') }}</h2>
        <p class="muted">{{ __('Create an empty MySQL or MariaDB database and a user with all privileges on it (cPanel → MySQL Databases), then enter the details here. The connection is tested before you continue.') }}</p>

        @error('connection')
            <div class="alert" role="alert">{{ $message }}</div>
        @enderror

        <div class="row">
            <div class="field">
                <label for="host">{{ __('Host') }}</label>
                <input id="host" name="host" class="ltr" dir="ltr" required spellcheck="false"
                       value="{{ old('host', $database->host) }}" @error('host') aria-invalid="true" @enderror>
                @error('host') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="field">
                <label for="port">{{ __('Port') }}</label>
                <input id="port" name="port" class="ltr" dir="ltr" required inputmode="numeric"
                       value="{{ old('port', $database->port) }}" @error('port') aria-invalid="true" @enderror>
                @error('port') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="field">
            <label for="database">{{ __('Database name') }}</label>
            <input id="database" name="database" class="ltr" dir="ltr" required spellcheck="false"
                   value="{{ old('database', $database->database) }}" @error('database') aria-invalid="true" @enderror>
            @error('database') <p class="error">{{ $message }}</p> @enderror
            <p class="muted">{{ __('On cPanel it usually starts with your account name, like account_walnut.') }}</p>
        </div>

        <div class="field">
            <label for="username">{{ __('Username') }}</label>
            <input id="username" name="username" class="ltr" dir="ltr" required spellcheck="false" autocomplete="off"
                   value="{{ old('username', $database->username) }}" @error('username') aria-invalid="true" @enderror>
            @error('username') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" class="ltr" dir="ltr" autocomplete="new-password"
                   @error('password') aria-invalid="true" @enderror>
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>

        <div class="actions">
            <button type="submit">{{ __('Test and continue') }}</button>
            <a href="{{ route('installer.requirements') }}">{{ __('Back') }}</a>
        </div>
    </form>
@endsection
