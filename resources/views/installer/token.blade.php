@extends('installer.layout', ['step' => 1])

@section('title', __('Setup token'))

@section('content')
    <form class="card" method="post" action="{{ route('installer.token') }}">
        @csrf
        <h2>{{ __('Setup token') }}</h2>
        <p>{{ __('To prove that you own this server, open this file in your host\'s file manager (cPanel → File Manager) and copy the code inside it:') }}</p>
        <p><code>{{ $tokenFile }}</code></p>

        <div class="field">
            <label for="token">{{ __('Setup token') }}</label>
            <input id="token" name="token" class="ltr" dir="ltr" required autocomplete="off" autofocus
                   spellcheck="false" @error('token') aria-invalid="true" aria-describedby="token-error" @enderror>
            @error('token')
                <p class="error" id="token-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="actions">
            <button type="submit">{{ __('Continue') }}</button>
        </div>
    </form>
@endsection
