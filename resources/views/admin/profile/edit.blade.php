@extends('admin.layouts.app')

@section('title', 'My profile')

@section('content')
  <header class="page-head">
    <div>
      <h1 class="page-head__title">My profile</h1>
      <p class="page-head__text">Your role: {{ $user->getRoleNames()->implode(', ') ?: 'none' }}. Last sign-in {{ $user->last_login_at?->diffForHumans() ?? 'never' }}.</p>
    </div>
  </header>

  <form class="form panel" method="POST" action="{{ route('admin.profile.update') }}" novalidate>
    @csrf
    @method('PUT')

    <fieldset class="form-section">
      <legend class="form-section__title">Your details</legend>
      <div class="form-grid">
        <div class="form-field form-field--half">
          <label class="form-label" for="name">Name</label>
          <input class="input @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required
                 @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
          @error('name')<p class="form-error" id="name-error">{{ $message }}</p>@enderror
        </div>
        <div class="form-field form-field--half">
          <label class="form-label" for="email">Email</label>
          <input class="input @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                 @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
          @error('email')<p class="form-error" id="email-error">{{ $message }}</p>@enderror
        </div>
      </div>
    </fieldset>

    <fieldset class="form-section">
      <legend class="form-section__title">Change password (optional)</legend>
      <div class="form-grid">
        <div class="form-field form-field--half">
          <label class="form-label" for="password">New password</label>
          <div class="input-group">
            <input class="input @error('password') is-invalid @enderror" type="password" id="password" name="password" autocomplete="new-password"
                   aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
            <button type="button" class="input-group__btn" data-toggle-password="password" aria-label="Show password">@include('admin.partials.icon', ['name' => 'eye'])</button>
          </div>
          <p class="form-help" id="password-help">At least 8 characters, with letters and numbers. Leave empty to keep your password.</p>
          @error('password')<p class="form-error" id="password-error">{{ $message }}</p>@enderror
        </div>
        <div class="form-field form-field--half">
          <label class="form-label" for="password_confirmation">Repeat the new password</label>
          <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
        </div>
      </div>
    </fieldset>

    <fieldset class="form-section">
      <legend class="form-section__title">Confirm it's you</legend>
      <div class="form-grid">
        <div class="form-field form-field--half">
          <label class="form-label" for="current_password">Current password</label>
          <input class="input @error('current_password') is-invalid @enderror" type="password" id="current_password" name="current_password" autocomplete="current-password"
                 aria-describedby="current-help @error('current_password') current-error @enderror" @error('current_password') aria-invalid="true" @enderror>
          <p class="form-help" id="current-help">Needed only when you change your email or password.</p>
          @error('current_password')<p class="form-error" id="current-error">{{ $message }}</p>@enderror
        </div>
      </div>
    </fieldset>

    <div class="form-actions">
      <button class="btn btn--primary" type="submit">Save my profile</button>
    </div>
  </form>

  {{-- Two-step sign-in (Admin\TwoFactorController). Errors use the "twofactor" bag. --}}
  @php($setup = \App\Http\Controllers\Admin\TwoFactorController::setupFor($user))
  <section class="form panel" id="two-factor" aria-labelledby="two-factor-title">
    <div class="form-section">
      <h2 class="form-section__title" id="two-factor-title">Two-step sign-in</h2>

      @if ($user->hasTwoFactor())
        <p class="two-factor__status"><span class="badge badge--live">On</span> Since {{ $user->two_factor_confirmed_at->format('j M Y') }}. Signing in asks for a code from your authenticator app.</p>
      @elseif ($setup)
        <p class="two-factor__status"><span class="badge badge--draft">Almost done</span> Finish the steps below to turn it on.</p>
      @else
        <p class="form-help">Protect your account with a second step: after your password, a 6-digit code from an app on your phone (Google Authenticator, Microsoft Authenticator, 1Password…). A stolen password alone is then not enough.</p>
      @endif

      @if (session('recovery_codes'))
        <p class="form-help"><strong>Your recovery codes — save them now (print them or keep them in a password manager).</strong> Each one lets you sign in once without your phone. They are not shown again.</p>
        <ul class="two-factor__codes">
          @foreach (session('recovery_codes') as $code)
            <li>{{ $code }}</li>
          @endforeach
        </ul>
      @endif

      @if ($setup)
        <div class="two-factor__setup">
          <div class="two-factor__qr">{!! $setup['qr'] !!}</div>
          <ol class="two-factor__steps">
            <li>Open your authenticator app and add an account (usually a <strong>+</strong> button).</li>
            <li>Scan this QR code. No camera? Type this key instead: <span class="two-factor__secret">{{ $setup['secret'] }}</span></li>
            <li>Type the 6-digit code the app shows:</li>
          </ol>
        </div>
        <form method="POST" action="{{ route('admin.profile.two-factor.confirm') }}" novalidate>
          @csrf
          <div class="two-factor__actions">
            <div class="form-field">
              <label class="form-label" for="two_factor_code">Code from your app</label>
              <input class="input @error('code', 'twofactor') is-invalid @enderror" id="two_factor_code" name="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code"
                     @error('code', 'twofactor') aria-invalid="true" aria-describedby="two-factor-code-error" @enderror>
              @error('code', 'twofactor')<p class="form-error" id="two-factor-code-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn--primary" type="submit">Turn on</button>
          </div>
        </form>
      @endif

      {{-- Password-checked actions: start setup / new recovery codes / turn off. --}}
      <form class="two-factor__form" method="POST" novalidate>
        @csrf
        <div class="two-factor__actions">
          <div class="form-field">
            <label class="form-label" for="two_factor_password">Your password</label>
            <input class="input @error('two_factor_password', 'twofactor') is-invalid @enderror" type="password" id="two_factor_password" name="two_factor_password" autocomplete="current-password"
                   @error('two_factor_password', 'twofactor') aria-invalid="true" aria-describedby="two-factor-password-error" @enderror>
            @error('two_factor_password', 'twofactor')<p class="form-error" id="two-factor-password-error">{{ $message }}</p>@enderror
          </div>
          @if ($user->hasTwoFactor())
            <button class="btn btn--ghost" type="submit" formaction="{{ route('admin.profile.two-factor.codes') }}">New recovery codes</button>
            <button class="btn btn--danger" type="submit" formaction="{{ route('admin.profile.two-factor.disable') }}" name="_method" value="DELETE">Turn off</button>
          @elseif ($setup)
            <button class="btn btn--ghost" type="submit" formaction="{{ route('admin.profile.two-factor.enable') }}">New QR code</button>
            <button class="btn btn--ghost" type="submit" formaction="{{ route('admin.profile.two-factor.disable') }}" name="_method" value="DELETE">Cancel setup</button>
          @else
            <button class="btn btn--primary" type="submit" formaction="{{ route('admin.profile.two-factor.enable') }}">Set up two-step sign-in</button>
          @endif
        </div>
      </form>
    </div>
  </section>

  {{-- ProfileController@signOutOtherDevices --}}
  <form class="form panel" method="POST" action="{{ route('admin.profile.sign-out-others') }}" novalidate>
    @csrf
    <fieldset class="form-section">
      <legend class="form-section__title">Your other devices</legend>
      <p class="form-help">Signed in on a shared computer, or lost a phone? This signs you out everywhere except here. A new password does the same automatically.</p>
      <div class="form-grid">
        <div class="form-field form-field--half">
          <label class="form-label" for="device_password">Your password</label>
          <input class="input @error('device_password', 'devices') is-invalid @enderror" type="password" id="device_password" name="device_password" autocomplete="current-password"
                 @error('device_password', 'devices') aria-invalid="true" aria-describedby="device-error" @enderror>
          @error('device_password', 'devices')<p class="form-error" id="device-error">{{ $message }}</p>@enderror
        </div>
      </div>
    </fieldset>
    <div class="form-actions">
      <button class="btn btn--ghost" type="submit">Sign out of all other devices</button>
    </div>
  </form>
@endsection
