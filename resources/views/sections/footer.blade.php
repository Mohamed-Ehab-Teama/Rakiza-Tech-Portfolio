@php
    $onHome = request()->routeIs('home', '*.home');
    $base = $onHome ? '' : localized_route('home');
    $brandWords = array_values(array_unique(array_filter([setting('site_name'), setting('site_name', null, false), setting('site_name_ar', null, false)])));
@endphp
    <footer class="footer" id="footer" aria-labelledby="footer-cta">
      <span class="ghost-index footer__ghost" aria-hidden="true">{{ Str::before(setting('site_name', null, false), ' ') }}</span>

      <div class="container footer__inner">

        <!-- Top band: huge CTA -->
        <div class="footer__band">
          <p class="footer__kicker eyebrow" data-reveal="up">{{ __('Have a project in mind?') }}</p>
          <a href="{{ $base }}#contact" class="footer__cta gradient-text" id="footer-cta"
             data-magnetic="0.2" data-reveal="lines">{{ __('Let’s talk →') }}</a>
          @if (setting('footer_note'))
            <p class="footer__band-sub" data-reveal="up" data-reveal-delay="0.12">{{ setting('footer_note') }}</p>
          @endif
        </div>

        <!-- Columns -->
        <div class="footer__cols" data-reveal-group data-reveal-stagger="0.08">

          <div class="footer__brand-col">
            <a href="{{ $base }}#hero" class="footer__logo mono" aria-label="{{ setting('site_name') }} — {{ __('back to top') }}">
              <img class="footer__mark" src="{{ asset('assets/brand/rakiza-mark-96.png') }}" alt="" width="48" height="48" loading="lazy" />
              <span class="brand-type"><span class="footer__brand" data-brand-type data-brand-words="{{ json_encode($brandWords, JSON_UNESCAPED_UNICODE) }}">{{ setting('site_name') }}</span><span class="footer__caret" aria-hidden="true">_</span></span>
            </a>
            @if (setting('footer_tagline'))
              <p class="footer__tagline">{{ setting('footer_tagline') }}</p>
            @endif
            @if (setting('availability'))
              <span class="status footer__status">
                <span class="dot" aria-hidden="true"></span>
                {{ setting('availability') }}
              </span>
            @endif
          </div>

          <nav class="footer__col" aria-label="{{ __('Sitemap') }}">
            <h2 class="footer__col-title">{{ __('Sitemap') }}</h2>
            <ul class="footer__links">
              <li><a class="footer__link link-underline" href="{{ $base }}#hero">{{ __('Home') }}</a></li>
              <li><a class="footer__link link-underline" href="{{ $base }}#about">{{ __('About') }}</a></li>
              <li><a class="footer__link link-underline" href="{{ $base }}#services">{{ __('Services') }}</a></li>
              <li><a class="footer__link link-underline" href="{{ localized_route('projects.index') }}">{{ __('Projects') }}</a></li>
              <li><a class="footer__link link-underline" href="{{ $base }}#stack">{{ __('Stack') }}</a></li>
              <li><a class="footer__link link-underline" href="{{ $base }}#contact">{{ __('Contact') }}</a></li>
              <li><a class="footer__link link-underline" href="{{ localized_route('privacy') }}">{{ __('Privacy') }}</a></li>
            </ul>
          </nav>

          @if ($socials = social_links())
            <nav class="footer__col" aria-label="{{ __('Social') }}">
              <h2 class="footer__col-title">{{ __('Social') }}</h2>
              <ul class="footer__links">
                @foreach ($socials as $social)
                  <li><a class="footer__link link-underline" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">{{ $social['label'] }} <span class="footer__arrow" aria-hidden="true">&#8599;</span></a></li>
                @endforeach
              </ul>
            </nav>
          @endif

          <div class="footer__col">
            <h2 class="footer__col-title">{{ __('Contact') }}</h2>
            <ul class="footer__links">
              @if (setting('contact_email'))
                <li>
                  <a class="footer__link footer__link--email link-underline"
                     href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a>
                </li>
              @endif
              @if (setting('contact_phone'))
                <li><a class="footer__link link-underline" href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></li>
              @endif
              @if ($whatsapp = whatsapp_url())
                <li><a class="footer__link link-underline" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp <span class="footer__arrow" aria-hidden="true">&#8599;</span></a></li>
              @endif
              @if (setting('location'))
                <li class="footer__meta mono">{{ setting('location') }}</li>
              @endif
              <li>@include('partials.language-switch', ['class' => 'footer__link link-underline'])</li>
            </ul>
          </div>

        </div>

        <!-- Bottom bar -->
        <div class="footer__bottom mono">
          {{-- date('Y') is PHP: the server prints the current year, so this never goes stale. --}}
          <p class="footer__copy">&copy; {{ date('Y') }} {{ setting('site_name') }} &mdash; {{ __('Built with Laravel, HTML, CSS & JS') }}</p>

          <p class="footer__time" aria-label="{{ __('Local time') }}">
            <span class="footer__time-dot" aria-hidden="true">&#9679;</span>
            <span class="footer__time-label">{{ __('local time') }}</span>
            <span id="footer-clock" class="tnum footer__clock" role="timer" aria-live="off">--:--:--</span>
          </p>

          <a href="{{ $base }}#hero" class="footer__top link-underline" data-magnetic="0.2">
            {{ __('Back to top') }} <span class="footer__top-arrow" aria-hidden="true">&uarr;</span>
          </a>
        </div>

      </div>
    </footer>
