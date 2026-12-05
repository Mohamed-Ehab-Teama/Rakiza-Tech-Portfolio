{{-- /privacy — the privacy policy. Its text is edited in Dashboard → Settings → Privacy policy. --}}
@extends('layouts.site')

@section('title', __('Privacy policy').' — '.setting('site_name'))
@section('description', __('What :name collects through this website, why, and what you can ask us to do with it.', ['name' => setting('site_name')]))

@section('content')
  <article class="page section" aria-labelledby="privacy-title">
    <div class="container container--narrow">
      <nav class="page__crumbs mono" aria-label="{{ __('Breadcrumb') }}">
        <a class="link-underline" href="{{ localized_route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Privacy policy') }}</span>
      </nav>

      <header class="section-head page__head">
        <span class="section-label"><span class="idx">—</span> {{ __('LEGAL') }}</span>
        <h1 class="section-title page__title" id="privacy-title" data-reveal="lines">{{ __('Privacy policy') }}</h1>
      </header>

      <div class="prose" data-reveal="up">
        {!! safe_markdown(setting('privacy_policy')) !!}

        @if (setting('contact_email'))
          <p>{!! __('Questions about your information? Email :email.', ['email' => '<a href="mailto:'.e(setting('contact_email')).'">'.e(setting('contact_email')).'</a>']) !!}</p>
        @endif
      </div>
    </div>
  </article>
@endsection
