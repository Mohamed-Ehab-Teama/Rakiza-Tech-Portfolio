      <section class="terminal section" id="terminal" aria-labelledby="terminal-title">
        <span class="ghost-index terminal__ghost" aria-hidden="true">//</span>

        <div class="container container--narrow">
          <header class="section-head section-head--center">
            <span class="section-label"><span class="idx">//</span> {{ __('PLAYGROUND') }}</span>
            <h2 class="section-title" id="terminal-title" data-reveal="lines">{{ __('Talk to our terminal.') }}</h2>
            <p class="section-intro" data-reveal="up" data-reveal-delay="0.1">
              {!! __('A real, interactive shell — no smoke and mirrors. Type a command (try :help) and explore the portfolio the way we would.', ['help' => '<span class="mono text-accent" dir="ltr">help</span>']) !!}
            </p>
          </header>

          <div class="term-window terminal__window" data-reveal="scale" data-reveal-delay="0.05">
            <div class="term-bar">
              <span class="term-dots" aria-hidden="true">
                <span class="term-dot term-dot--r"></span>
                <span class="term-dot term-dot--y"></span>
                <span class="term-dot term-dot--g"></span>
              </span>
              <span class="term-title mono">visitor@rakiza: ~</span>
            </div>

            <div class="term-body terminal__body" id="term-output" aria-label="{{ __('Terminal output') }}" tabindex="0">
              <!-- Static fallback (no-JS / pre-demo). JS clears this on first run. -->
              <div class="term-line" data-static>
                <span class="term-out">Welcome to <span class="text-accent">rakiza</span> shell. Type</span>
                <span class="term-path">help</span>
                <span class="term-out">to get started.</span>
              </div>
              <div class="term-line" data-static>
                <span class="term-out">Available:</span>
                <span class="term-path">help about skills services projects contact ls cat date echo banner clear</span>
              </div>
            </div>

            <div class="terminal__inputline">
              <span class="term-prompt">visitor@rakiza</span><span class="term-path">:~$</span>
              <input
                id="term-input"
                class="terminal__input mono"
                type="text"
                autocomplete="off"
                autocapitalize="off"
                autocorrect="off"
                spellcheck="false"
                aria-label="{{ __('Terminal input') }}"
                placeholder="">
              <span class="caret terminal__caret" aria-hidden="true"></span>
            </div>
          </div>

          <p class="terminal__hint mono" data-reveal="fade" data-reveal-delay="0.15">
            <span class="terminal__hint-key">&uarr; &darr;</span> history
            <span class="terminal__hint-sep">&middot;</span>
            <span class="terminal__hint-key">Enter</span> run
            <span class="terminal__hint-sep">&middot;</span>
            <span class="terminal__hint-key">clear</span> reset
          </p>
        </div>

        {{-- What the terminal answers with (projects, skills, contact…), built by
             HomeController::terminalData() and read by public/js/sections/terminal.js.
             JSON_HEX_TAG keeps "</script>" inside the data from closing this tag. --}}
        <script type="application/json" id="terminal-data">@json($terminal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)</script>
      </section>
