<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="theme-color" content="#0f172a" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent" />
  <link rel="manifest" href="/manifest.json" />
  <link rel="icon" type="image/svg+xml" href="/icons/icon.svg" />
  <link rel="apple-touch-icon" href="/icons/icon-192.png" />
  <title>@yield('title', 'Tempo Certo App — Banco de Tempo Familiar')</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet" />
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['Nunito', 'system-ui', 'sans-serif'],
            display: ['Fredoka', 'Nunito', 'system-ui', 'sans-serif'],
          },
        },
      },
    };
  </script>
  <style>
    body {
      font-family: 'Nunito', system-ui, sans-serif;
      background-color: #f0f4f8;
      color: #0f172a;
    }
    .font-display { font-family: 'Fredoka', 'Nunito', system-ui, sans-serif; }
    [x-cloak] { display: none !important; }
    @keyframes pulse-amber {
      0%, 100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.55); }
      50% { box-shadow: 0 0 0 12px rgba(245, 158, 11, 0); }
    }
    @keyframes pulse-red {
      0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.65); }
      50% { box-shadow: 0 0 0 14px rgba(239, 68, 68, 0); }
    }
    @keyframes bounce-soft {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-3px); }
    }
    .timer-warning { animation: pulse-amber 1.6s infinite; }
    .timer-expired { animation: pulse-red 1.05s infinite; }
    .bounce-soft { animation: bounce-soft 2.2s ease-in-out infinite; }
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
  </style>
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-indigo-100 selection:text-indigo-900">
  <div id="toast-container" class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-[calc(100%-2rem)] pointer-events-none"></div>

  @yield('content')

  <script>
    window.SpeechEngine = {
      muted: false,
      speak(text) {
        if (this.muted || !text) return;
        try {
          if (!('speechSynthesis' in window)) {
            window.showToast('Seu navegador não suporta leitura em voz alta.', 'warning');
            return;
          }
          window.speechSynthesis.cancel();
          const utter = new SpeechSynthesisUtterance(text);
          utter.lang = 'pt-BR';
          utter.rate = 0.95;
          utter.pitch = 1.05;
          const voices = window.speechSynthesis.getVoices();
          const ptVoice = voices.find(v => v.lang && v.lang.toLowerCase().startsWith('pt-br'))
            || voices.find(v => v.lang && v.lang.toLowerCase().startsWith('pt'));
          if (ptVoice) utter.voice = ptVoice;
          window.speechSynthesis.speak(utter);
        } catch (e) {
          console.warn('Falha ao sintetizar voz:', e);
        }
      },
      stop() {
        try {
          if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        } catch (e) {}
      }
    };

    window.SoundEngine = {
      ctx: null,
      muted: false,
      init() {
        if (!this.ctx) {
          const AudioCtx = window.AudioContext || window.webkitAudioContext;
          if (AudioCtx) this.ctx = new AudioCtx();
        }
        if (this.ctx && this.ctx.state === 'suspended') this.ctx.resume();
      },
      tone(freq, type = 'sine', duration = 0.16, delay = 0, vol = 0.12) {
        if (this.muted) return;
        try {
          this.init();
          if (!this.ctx) return;
          const osc = this.ctx.createOscillator();
          const gain = this.ctx.createGain();
          osc.type = type;
          osc.frequency.setValueAtTime(freq, this.ctx.currentTime + delay);
          gain.gain.setValueAtTime(vol, this.ctx.currentTime + delay);
          gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + delay + duration);
          osc.connect(gain);
          gain.connect(this.ctx.destination);
          osc.start(this.ctx.currentTime + delay);
          osc.stop(this.ctx.currentTime + delay + duration);
        } catch (e) {}
      },
      playClick() { this.tone(600, 'sine', 0.05, 0, 0.05); },
      playPositive() {
        this.tone(523.25, 'triangle', 0.13, 0, 0.13);
        this.tone(659.25, 'triangle', 0.13, 0.09, 0.13);
        this.tone(783.99, 'triangle', 0.22, 0.18, 0.14);
      },
      playPenalty() {
        this.tone(280, 'sawtooth', 0.18, 0, 0.12);
        this.tone(195, 'sawtooth', 0.30, 0.16, 0.13);
      },
      playWarning() {
        this.tone(440, 'sawtooth', 0.14, 0, 0.1);
        this.tone(392, 'sawtooth', 0.20, 0.14, 0.1);
      },
      playTimer5Min() {
        this.tone(880, 'sine', 0.16, 0, 0.14);
        this.tone(880, 'sine', 0.16, 0.22, 0.14);
      },
      playTimerEnded() {
        for (let i = 0; i < 4; i++) {
          this.tone(987.77, 'square', 0.16, i * 0.24, 0.12);
        }
      }
    };

    window.speakText = function (text) {
      window.SoundEngine.playClick();
      window.SpeechEngine.speak(text);
    };

    window.formatNum = function (val) {
      const r = Math.round(Number(val || 0) * 10) / 10;
      return Number.isInteger(r) ? String(r) : r.toFixed(1).replace('.', ',');
    };

    window.fmtMMSS = function (sec) {
      const s = Math.max(0, Math.floor(Number(sec || 0)));
      return `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    };

    window.showToast = function (msg, variant = 'info') {
      const container = document.getElementById('toast-container');
      if (!container) return;
      const styles = {
        success: 'bg-emerald-900 text-white border-emerald-700',
        warning: 'bg-amber-900 text-white border-amber-700',
        danger: 'bg-rose-950 text-white border-rose-800',
        info: 'bg-slate-900 text-white border-slate-700'
      };
      const el = document.createElement('div');
      el.className = `pointer-events-auto px-4 py-3 rounded-2xl shadow-xl border text-xs font-bold transition-all duration-300 translate-y-2 opacity-0 ${styles[variant] || styles.info}`;
      el.textContent = msg;
      container.appendChild(el);
      requestAnimationFrame(() => el.classList.remove('translate-y-2', 'opacity-0'));
      setTimeout(() => {
        el.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => el.remove(), 280);
      }, 3300);
    };

    window.apiRequest = async function (url, method = 'POST', body = null) {
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const opts = {
        method,
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
        },
      };
      if (body !== null) {
        opts.body = JSON.stringify(body);
      }
      const res = await fetch(url, opts);
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        throw new Error(data.message || 'Erro ao comunicar com o servidor.');
      }
      return data;
    };

    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
      });
    }
  </script>
  @stack('scripts')
</body>
</html>
