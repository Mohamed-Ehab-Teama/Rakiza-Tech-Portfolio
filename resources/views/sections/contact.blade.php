      <section class="contact section section--alt" id="contact" aria-labelledby="contact-title">
        <span class="ghost-index contact__ghost" aria-hidden="true">05</span>

        <div class="container contact__grid">
          <!-- LEFT — closing CTA -->
          <div class="contact__lead">
            <header class="section-head">
              <span class="section-label"><span class="idx">05</span> {{ __('CONTACT') }}</span>
              <h2 class="section-title contact__title" id="contact-title" data-reveal="lines">
                {{ setting('contact_title') }}
              </h2>
              @if (setting('contact_intro'))
                <p class="section-intro contact__say" data-reveal="up" data-reveal-delay="0.1">{{ setting('contact_intro') }}</p>
              @endif
            </header>

            @if (setting('contact_email'))
              <a class="contact__email link-underline mono"
                 href="mailto:{{ setting('contact_email') }}"
                 data-reveal="up" data-reveal-delay="0.16"
                 data-magnetic="0.2">{{ setting('contact_email') }}</a>
            @endif

            @if ($whatsapp = whatsapp_url())
              <p data-reveal="up" data-reveal-delay="0.18">
                <a class="btn btn--whatsapp contact__whatsapp" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">
                  @include('partials.whatsapp-icon') {{ __('Chat on WhatsApp') }}
                </a>
              </p>
            @endif

            @if (setting('contact_phone') || setting('contact_email_alt'))
              <p class="contact__alt mono" data-reveal="up" data-reveal-delay="0.2">
                @if (setting('contact_phone'))
                  <a class="link-underline" href="tel:{{ preg_replace('/[^0-9+]/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a>
                @endif
                @if (setting('contact_phone') && setting('contact_email_alt'))
                  <span class="text-faint" aria-hidden="true"> · </span>
                @endif
                @if (setting('contact_email_alt'))
                  <a class="link-underline" href="mailto:{{ setting('contact_email_alt') }}">{{ setting('contact_email_alt') }}</a>
                @endif
              </p>
            @endif

            @if (setting('availability') || setting('location'))
              <p class="contact__avail" data-reveal="up" data-reveal-delay="0.22">
                <span class="status">
                  <span class="dot" aria-hidden="true"></span>
                  {{ collect([setting('availability'), setting('location')])->filter()->implode(' · ') }}
                </span>
              </p>
            @endif

            @if ($socials = social_links())
              <nav class="contact__socials" aria-label="{{ __('Social profiles') }}"
                   data-reveal="up" data-reveal-delay="0.28">
                @foreach ($socials as $social)
                  <a class="contact__social" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                    @include('partials.social-icon', ['network' => $social['key']])
                    <span>{{ $social['label'] }}</span>
                  </a>
                @endforeach
              </nav>
            @endif
          </div>

          <!-- RIGHT — contact form: saved to Dashboard → Messages (ContactController) -->
          <div class="contact__panel" data-reveal="scale" data-reveal-delay="0.12">
            <form class="contact__form" method="POST" action="{{ localized_route('contact.store') }}" novalidate aria-describedby="contact-status">
              @csrf
              <div class="contact__form-head mono" aria-hidden="true">
                <span class="term-prompt">~/contact</span>
                <span class="term-out">{{ __('new message') }}</span>
              </div>

              {{-- Honeypot: hidden from people, but spam bots fill it in. --}}
              <div class="contact__hp" aria-hidden="true">
                <label for="contact-website">{{ __('Leave this field empty') }}</label>
                <input type="text" id="contact-website" name="website" tabindex="-1" autocomplete="off">
              </div>

              <div class="field contact__field">
                <input type="text" id="contact-name" name="name" value="{{ old('name') }}"
                       placeholder=" " autocomplete="name" maxlength="100"
                       aria-describedby="contact-status" required>
                <label for="contact-name">{{ __('Name') }}</label>
              </div>

              <div class="field contact__field">
                <input type="email" id="contact-email" name="email" value="{{ old('email') }}"
                       placeholder=" " autocomplete="email" inputmode="email" maxlength="150"
                       aria-describedby="contact-status" required>
                <label for="contact-email">{{ __('Email') }}</label>
              </div>

              {{-- Optional project details. A link like /?service=Web%20Apps#contact pre-selects the service. --}}
              <div class="contact__row">
                <div class="field contact__field">
                  <input type="tel" id="contact-phone" name="phone" value="{{ old('phone') }}"
                         placeholder=" " autocomplete="tel" inputmode="tel" maxlength="40"
                         aria-describedby="contact-status">
                  <label for="contact-phone">{{ __('Phone / WhatsApp') }} <span class="contact__optional">({{ __('optional') }})</span></label>
                </div>

                <div class="field field--select contact__field">
                  @php($chosenService = old('service', request()->query('service')))
                  <select id="contact-service" name="service" aria-describedby="contact-status">
                    <option value="">{{ __('Not sure yet') }}</option>
                    @foreach ($contactServices as $choice)
                      <option value="{{ $choice }}" @selected($chosenService === $choice)>{{ $choice === \App\Models\ContactMessage::OTHER_SERVICE ? __($choice) : $choice }}</option>
                    @endforeach
                  </select>
                  <label for="contact-service">{{ __('What do you need?') }}</label>
                </div>
              </div>

              @if (setting('contact_budgets') || setting('contact_timelines'))
                <div class="contact__row">
                  @if (setting('contact_budgets'))
                    <div class="field field--select contact__field">
                      <select id="contact-budget" name="budget" aria-describedby="contact-status">
                        <option value="">{{ __('Prefer not to say') }}</option>
                        @foreach (setting('contact_budgets') as $choice)
                          <option value="{{ $choice }}" @selected(old('budget') === $choice)>{{ $choice }}</option>
                        @endforeach
                      </select>
                      <label for="contact-budget">{{ __('Budget') }}</label>
                    </div>
                  @endif
                  @if (setting('contact_timelines'))
                    <div class="field field--select contact__field">
                      <select id="contact-timeline" name="timeline" aria-describedby="contact-status">
                        <option value="">{{ __('No date yet') }}</option>
                        @foreach (setting('contact_timelines') as $choice)
                          <option value="{{ $choice }}" @selected(old('timeline') === $choice)>{{ $choice }}</option>
                        @endforeach
                      </select>
                      <label for="contact-timeline">{{ __('When?') }}</label>
                    </div>
                  @endif
                </div>
              @endif

              <div class="field contact__field">
                <textarea id="contact-message" name="message"
                          placeholder=" " rows="5" maxlength="5000"
                          aria-describedby="contact-status" required>{{ old('message') }}</textarea>
                <label for="contact-message">{{ __('Message') }}</label>
              </div>

              <button type="submit" class="contact__submit btn btn--primary" data-magnetic="0.25" aria-label="{{ __('Send message') }}">
                $ send --message <span class="arrow" aria-hidden="true">&rarr;</span>
              </button>

              <p class="contact__note">
                {{ __('We only use your details to reply to you.') }}
                <a class="link-underline" href="{{ localized_route('privacy') }}">{{ __('Privacy policy') }}</a>
              </p>

              {{-- Result of a form sent without JavaScript (after the page reloads) --}}
              <div class="contact__status{{ session('contact_status') || $errors->any() ? ' is-visible' : '' }}{{ $errors->any() ? ' is-error' : '' }}{{ session('contact_status') ? ' is-ok' : '' }}" id="contact-status" role="status" aria-live="polite">
                @if (session('contact_status'))
                  <span class="contact__line term-ok">✓ {{ session('contact_status') }}</span>
                @endif
                @foreach ($errors->all() as $error)
                  <span class="contact__line term-err">✗ {{ $error }}</span>
                @endforeach
              </div>
            </form>
          </div>
        </div>
      </section>
