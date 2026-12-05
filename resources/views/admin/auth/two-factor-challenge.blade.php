@extends('admin.layouts.auth')

{{-- Step 2 of signing in (Admin\Auth\TwoFactorChallengeController). --}}
@section('title', 'Two-step sign-in')
@section('intro', 'Open your authenticator app and type the 6-digit code it shows for this site.')

@section('content')
  <form class="form" method="POST" action="{{ route('admin.two-factor.verify') }}" novalidate>
    @csrf

    <div class="form-field">
      <label class="form-label" for="code">Code from your app</label>
      <input class="input @error('code') is-invalid @enderror" type="text" id="code" name="code"
             inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" autofocus
             @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
      @error('code')<p class="form-error" id="code-error">{{ $message }}</p>@enderror
    </div>

    <details class="form-field" @if ($errors->has('recovery_code')) open @endif>
      <summary class="link-accent">Lost your phone? Use a recovery code</summary>
      <label class="form-label" for="recovery_code">Recovery code</label>
      <input class="input @error('recovery_code') is-invalid @enderror" type="text" id="recovery_code" name="recovery_code"
             autocomplete="off" spellcheck="false"
             @error('recovery_code') aria-invalid="true" aria-describedby="recovery-error" @enderror>
      @error('recovery_code')<p class="form-error" id="recovery-error">{{ $message }}</p>@enderror
      <p class="form-help">One of the codes you saved when you turned two-step sign-in on. Each works once.</p>
    </details>

    <button class="btn btn--primary btn--block" type="submit">Sign in</button>
  </form>

  <p class="auth-foot"><a class="link-accent" href="{{ route('admin.login') }}">&larr; Start again</a></p>
@endsection
