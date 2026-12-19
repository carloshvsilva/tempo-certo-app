@extends('layouts.app')

@section('title', 'Visão do Filho — Tempo Certo App')

@section('content')
<div x-data="filhoApp(@js($initialState))" x-init="init()" class="min-h-screen flex flex-col">
  <!-- Barra Superior Fixa -->
  <header class="sticky top-0 z-40 bg-slate-900 text-white shadow-lg border-b border-slate-800">
    <div class="max-w-3xl mx-auto px-3 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 flex-wrap">
        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-xl shadow-md border border-white/15" x-text="state.active_currency.emoji"></div>
        <div>
          <h1 class="text-sm sm:text-base font-extrabold tracking-tight leading-tight flex flex-wrap items-center gap-2 font-display">
            <span>Tempo Certo</span>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-600 text-white">Visão do Filho</span>
          </h1>
          <div class="flex flex-wrap items-center gap-1.5 mt-1">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/25 text-indigo-200 border border-indigo-400/30"
              x-text="`${state.active_currency.emoji} ${state.active_currency.name} · 1 = ${state.active_currency.minutes_per_unit} min`"></span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-200 border border-amber-400/30"
              x-text="`${state.period_info.icon} ${state.period_info.label} • ${state.period_info.timeStr}`"></span>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <button @click="toggleMute()" title="Alternar som e voz" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors text-xs font-bold flex items-center gap-1.5">
          <span x-text="muted ? '🔇' : '🔊'"></span>
          <span class="hidden sm:inline" x-text="muted ? 'Silenciado' : 'Som + Voz'"></span>
        </button>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-2xl w-full mx-auto p-3 sm:p-6">
    <section class="bg-[#fdfefe] rounded-[2rem] shadow-lg border-4 border-sky-100 overflow-hidden flex flex-col">

      <!-- 1. Semáforo Gigante no Topo -->
      <div class="p-5 sm:p-6 text-white transition-colors"
        :class="state.is_locked ? 'bg-gradient-to-br from-rose-500 via-red-500 to-orange-500' : 'bg-gradient-to-br from-emerald-500 via-green-500 to-teal-500'">
        <div class="flex items-center justify-between gap-4">
          <div class="flex items-center gap-4">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-white/25 flex items-center justify-center text-5xl sm:text-6xl shadow-inner"
              :class="!state.is_locked ? 'bounce-soft' : ''"
              x-text="state.is_locked ? '🔒' : '😄'"></div>
            <div>
              <div class="font-display text-3xl sm:text-4xl font-bold tracking-wide leading-none drop-shadow-sm"
                x-text="state.is_locked ? 'FALTA TAREFA' : 'LIBERADO'"></div>

              <template x-if="state.is_locked && state.blocking_tasks.length > 0">
                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                  <template x-for="b in state.blocking_tasks" :key="b.id">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/25 text-lg font-bold" :title="b.title" x-text="b.emoji || '⭐'"></span>
                  </template>
                </div>
              </template>

              <template x-if="state.is_locked && state.blocking_tasks.length === 0 && state.is_negative">
                <div class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/25 text-sm font-extrabold">
                  ⚠️ Saldo negativo
                </div>
              </template>

              <template x-if="!state.is_locked">
                <div class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/25 text-sm font-extrabold">
                  🔓 Tudo certo!
                </div>
              </template>
            </div>
          </div>

          <button @click="speakTraffic()" class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white/25 hover:bg-white/35 active:scale-95 transition-all flex items-center justify-center text-3xl shrink-0 shadow-md border-2 border-white/40" title="Ouvir status">
            🔊
          </button>
        </div>
      </div>

      <div class="p-4 sm:p-6 space-y-6">
        <!-- 2. Saldo Super Visual -->
        <div class="rounded-3xl p-4 sm:p-5 border-4 flex items-center justify-between gap-3"
          :class="state.is_negative ? 'bg-rose-50 border-rose-300 text-rose-800' : 'bg-gradient-to-r from-indigo-50 via-purple-50 to-sky-50 border-indigo-200 text-indigo-950'">
          <div class="flex items-center gap-3.5">
            <div class="w-16 h-16 rounded-2xl bg-white shadow-sm flex items-center justify-center text-4xl sm:text-5xl border border-slate-100"
              x-text="state.is_negative ? '⚠️' : state.active_currency.emoji"></div>
            <div>
              <div class="flex items-baseline gap-2 leading-none">
                <span class="font-display text-4xl sm:text-5xl font-bold tabular-nums" x-text="window.formatNum(state.balance_points)"></span>
                <span class="text-2xl sm:text-3xl" x-text="state.active_currency.emoji"></span>
              </div>
              <div class="mt-1.5 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-extrabold"
                :class="state.is_negative ? 'bg-rose-200/80 text-rose-900' : 'bg-white text-slate-600 border border-slate-200'"
                x-text="`⏱ ${state.balance_minutes}m`"></div>
            </div>
          </div>
          <button @click="speakBalance()" class="w-14 h-14 rounded-2xl bg-white hover:bg-indigo-50 border-2 shadow-sm flex items-center justify-center text-2xl active:scale-95 transition-transform shrink-0"
            :class="state.is_negative ? 'border-rose-300' : 'border-indigo-200'" title="Ouvir saldo">
            🔊
          </button>
        </div>

        <!-- 3. Cronômetro Ativo -->
        <template x-if="state.timer">
          <div class="rounded-3xl p-5 border-4 text-white shadow-xl"
            :class="timerRemaining === 0 ? 'bg-rose-600 border-rose-300 timer-expired' : (timerRemaining <= 300 ? 'bg-amber-500 border-amber-200 timer-warning' : 'bg-emerald-600 border-emerald-300')">
            <div class="flex items-center justify-between gap-2 mb-2">
              <div class="flex items-center gap-2.5">
                <span class="text-4xl" x-text="state.timer.emoji"></span>
                <span class="text-2xl font-display font-bold" x-text="state.timer.label"></span>
              </div>
              <button @click="speakTimer()" class="w-12 h-12 rounded-2xl bg-white/25 hover:bg-white/35 flex items-center justify-center text-2xl active:scale-95 transition-transform" title="Ouvir tempo">
                🔊
              </button>
            </div>

            <div class="text-center my-2">
              <div class="text-6xl sm:text-7xl font-display font-bold tabular-nums tracking-tight drop-shadow-sm" x-text="window.fmtMMSS(timerRemaining)"></div>
              <template x-if="state.timer.status === 'paused'">
                <span class="inline-block mt-1 px-3 py-0.5 rounded-full bg-white/25 text-xs font-black uppercase">Pausado pelos Pais</span>
              </template>
            </div>

            <div class="w-full h-5 bg-black/25 rounded-full overflow-hidden p-1">
              <div class="h-full rounded-full transition-all duration-300"
                :class="timerRemaining === 0 ? 'bg-rose-200' : (timerRemaining <= 300 ? 'bg-yellow-200' : 'bg-white')"
                :style="`width: ${timerPct()}%`"></div>
            </div>
          </div>
        </template>

        <!-- 4. Cards de Tarefas Agrupados por Período -->
        <div class="space-y-4">
          <div class="flex items-center justify-between">
            <h3 class="font-display text-xl font-bold text-slate-800 flex items-center gap-2">
              <span>✅</span>
              <span>Tarefas</span>
            </h3>
            <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-900"
              x-text="`${state.period_info.icon} ${state.period_info.label}`"></span>
          </div>

          <template x-for="grp in periodGroups" :key="grp.key">
            <div x-show="tasksByPeriod(grp.key).length > 0"
              class="rounded-3xl border-2 p-3 sm:p-4 space-y-3 transition-all"
              :class="state.period_info.key === grp.key ? 'border-amber-300 bg-amber-50/40 shadow-xs' : 'border-slate-200 bg-slate-50/50'">
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                  <span class="text-xl" x-text="grp.icon"></span>
                  <span class="font-display text-base font-bold text-slate-800" x-text="grp.label"></span>
                </div>
                <template x-if="state.period_info.key === grp.key">
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-amber-950 uppercase">Agora</span>
                </template>
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <template x-for="task in tasksByPeriod(grp.key)" :key="task.id">
                  <div class="rounded-3xl border-4 p-3 flex flex-col items-center text-center gap-2 relative"
                    :class="taskCardClass(task)">
                    <button @click="speakTask(task)" class="absolute top-2 right-2 w-9 h-9 rounded-full bg-white/90 hover:bg-white border border-slate-200 shadow-xs flex items-center justify-center text-base active:scale-90 transition-transform" title="Ouvir tarefa">
                      🔊
                    </button>

                    <div class="text-5xl mt-1" x-text="task.emoji || '⭐'"></div>
                    <div class="font-display text-sm sm:text-base font-bold text-slate-900 leading-tight line-clamp-2 min-h-[2.4rem] flex items-center" x-text="task.title"></div>
                    <div class="flex flex-wrap items-center justify-center gap-1">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-black"
                        :class="task.type === 'obligation' ? 'bg-rose-100 text-rose-800' : 'bg-sky-100 text-sky-800'"
                        x-text="task.type === 'obligation' ? '🔒 Obrigatória' : '⭐ Bônus'"></span>
                      <span class="px-2 py-0.5 rounded-full text-xs font-black bg-emerald-100 text-emerald-800"
                        x-text="`+${window.formatNum(task.points)} ${state.active_currency.emoji}`"></span>
                    </div>

                    <div class="w-full mt-auto pt-1">
                      <template x-if="task.status === 'approved'">
                        <div class="w-full py-2.5 rounded-2xl bg-emerald-500 text-white text-center text-sm font-black">PRONTO ✅</div>
                      </template>
                      <template x-if="task.status === 'dismissed'">
                        <div class="w-full py-2.5 rounded-2xl bg-sky-200 text-sky-900 text-center text-xs font-black">LIVRE ☁️</div>
                      </template>
                      <template x-if="task.status === 'waiting_approval'">
                        <div class="w-full py-2.5 rounded-2xl bg-amber-400 text-amber-950 text-center text-xs font-black">⏳ ESPERANDO</div>
                      </template>
                      <template x-if="task.status === 'pending' && task.temporal === 'future'">
                        <button @click="markTaskDone(task)" class="w-full py-2.5 rounded-2xl bg-slate-200 hover:bg-indigo-100 text-slate-700 text-xs font-black transition-colors">
                          🕒 MAIS TARDE
                        </button>
                      </template>
                      <template x-if="task.status === 'pending' && task.temporal !== 'future'">
                        <button @click="markTaskDone(task)" class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-base font-black shadow-md active:scale-95 transition-all">
                          FIZ! ✅
                        </button>
                      </template>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </template>
        </div>

        <!-- 5. Vitrine de Recompensas -->
        <div>
          <h3 class="font-display text-xl font-bold text-slate-800 flex items-center gap-2 mb-3">
            <span>🎁</span>
            <span>Brincar</span>
          </h3>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <template x-for="r in activeRewards()" :key="r.id">
              <div class="rounded-3xl border-4 p-3 flex flex-col items-center text-center gap-2 relative transition-all"
                :class="isRewardDisabled(r) ? 'bg-slate-100 border-slate-200 opacity-70' : 'bg-gradient-to-b from-white to-violet-50 border-violet-300 shadow-sm'">
                <button @click="speakReward(r)" class="absolute top-2 right-2 w-9 h-9 rounded-full bg-white/90 hover:bg-white border border-slate-200 shadow-xs flex items-center justify-center text-base active:scale-90 transition-transform" title="Ouvir recompensa">
                  🔊
                </button>

                <div class="text-5xl mt-1 relative">
                  <span x-text="r.emoji"></span>
                  <template x-if="isRewardDisabled(r)">
                    <span class="absolute -bottom-1 -right-2 text-2xl">🔒</span>
                  </template>
                </div>
                <div class="font-display text-base font-bold text-slate-900 leading-tight" x-text="r.title"></div>
                <div class="px-2.5 py-0.5 rounded-full text-xs font-black bg-violet-100 text-violet-800"
                  x-text="`${window.formatNum(rewardCostPts(r))} ${state.active_currency.emoji} · ${r.duration_minutes}m`"></div>
                <template x-if="r.daily_max_minutes > 0">
                  <div class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                    :class="r.remaining_daily_minutes === 0 ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700'"
                    x-text="`Hoje: ${r.used_minutes_today}/${r.daily_max_minutes}m`"></div>
                </template>
                <button @click="redeemReward(r)" :disabled="isRewardDisabled(r)"
                  class="w-full py-2.5 rounded-2xl text-sm font-black mt-auto transition-all"
                  :class="isRewardDisabled(r) ? 'bg-slate-300 text-slate-600 cursor-not-allowed' : 'bg-violet-600 hover:bg-violet-700 text-white shadow-md active:scale-95'"
                  x-text="isRewardDisabled(r) ? '🔒 TRAVADO' : 'USAR ▶️'"></button>
              </div>
            </template>
          </div>
        </div>

        <!-- 6. Histórico Super Simples ("O que aconteceu") -->
        <div>
          <h3 class="font-display text-xl font-bold text-slate-800 flex items-center gap-2 mb-3">
            <span>📜</span>
            <span>O que aconteceu</span>
          </h3>
          <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
            <template x-for="e in state.ledger.slice(0, 15)" :key="e.id">
              <div class="p-3 rounded-2xl border-2 flex items-center justify-between gap-2.5" :class="ledgerCardClass(e)">
                <div class="flex items-center gap-3 min-w-0">
                  <span class="text-3xl shrink-0" x-text="e.emoji || '📌'"></span>
                  <span class="font-display text-sm sm:text-base font-bold truncate" x-text="e.short_label || e.description"></span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <template x-if="e.amount_points !== 0">
                    <span class="px-2.5 py-1 rounded-xl text-white text-sm font-black whitespace-nowrap"
                      :class="e.amount_points > 0 ? 'bg-emerald-500' : (e.entry_type === 'reward_redeemed' ? 'bg-sky-500' : 'bg-rose-500')"
                      x-text="`${e.amount_points > 0 ? '+' : ''}${window.formatNum(e.amount_points)} ${e.currency_emoji_snapshot}`"></span>
                  </template>
                  <button @click="speakLedger(e)" class="w-10 h-10 rounded-xl bg-white border border-slate-200 shadow-xs flex items-center justify-center text-lg active:scale-90 transition-transform" title="Ouvir">
                    🔊
                  </button>
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>
    </section>
  </main>
</div>
@endsection

@push('scripts')
<script>
function filhoApp(initial) {
  return {
    state: initial,
    muted: false,
    timerRemaining: initial.timer ? initial.timer.remaining_seconds : 0,
    fiveMinAlertTimerId: null,
    expiredAlertTimerId: null,
    periodGroups: [
      { key: 'morning', label: 'Manhã', icon: '🌅' },
      { key: 'afternoon', label: 'Tarde', icon: '☀️' },
      { key: 'evening', label: 'Noite', icon: '🌙' },
      { key: 'anytime', label: 'Bônus / Qualquer hora', icon: '⭐' },
    ],

    init() {
      this.syncTimerFromState();
      setInterval(() => this.tickTimer(), 1000);
      setInterval(() => this.refresh(), 5000);
    },

    async refresh() {
      try {
        const res = await fetch('/api/filho/state', { headers: { 'Accept': 'application/json' } });
        if (res.ok) {
          this.state = await res.json();
          this.syncTimerFromState();
        }
      } catch (e) {}
    },

    syncTimerFromState() {
      const t = this.state.timer;
      if (!t) {
        this.timerRemaining = 0;
        return;
      }
      if (t.status === 'paused') {
        this.timerRemaining = t.remaining_seconds;
        return;
      }
      if (t.ends_at) {
        const diff = Math.max(0, Math.floor((new Date(t.ends_at).getTime() - Date.now()) / 1000));
        this.timerRemaining = diff;
      } else {
        this.timerRemaining = t.remaining_seconds;
      }
    },

    tickTimer() {
      const t = this.state.timer;
      if (!t || t.status !== 'running') return;
      if (t.ends_at) {
        this.timerRemaining = Math.max(0, Math.floor((new Date(t.ends_at).getTime() - Date.now()) / 1000));
      } else if (this.timerRemaining > 0) {
        this.timerRemaining -= 1;
      }

      if (this.timerRemaining <= 300 && this.timerRemaining > 0 && this.fiveMinAlertTimerId !== t.id) {
        this.fiveMinAlertTimerId = t.id;
        window.SoundEngine.playTimer5Min();
        window.SpeechEngine.speak('Atenção! Faltam cinco minutos para acabar.');
        window.showToast('⏰ Últimos 5 minutos!', 'warning');
      }

      if (this.timerRemaining === 0 && this.expiredAlertTimerId !== t.id) {
        this.expiredAlertTimerId = t.id;
        window.SoundEngine.playTimerEnded();
        window.SpeechEngine.speak('Acabou o tempo! Hora de desligar.');
        window.showToast('🚨 TEMPO ESGOTADO!', 'danger');
      }
    },

    timerPct() {
      const t = this.state.timer;
      if (!t || !t.total_seconds) return 0;
      return Math.min(100, Math.max(0, (this.timerRemaining / t.total_seconds) * 100));
    },

    toggleMute() {
      this.muted = !this.muted;
      window.SoundEngine.muted = this.muted;
      window.SpeechEngine.muted = this.muted;
      if (this.muted) window.SpeechEngine.stop();
      else window.SoundEngine.playClick();
    },

    currencyLabel(amount, cur = this.state.active_currency) {
      return Math.abs(amount) === 1 ? cur.name : (cur.plural || cur.name);
    },

    tasksByPeriod(periodKey) {
      return this.sortedTasks().filter(t => t.period === periodKey);
    },

    sortedTasks() {
      const score = (t) => {
        if (t.status === 'approved' || t.status === 'dismissed') return 5;
        if (t.temporal === 'overdue') return 1;
        if (t.temporal === 'current') return 2;
        if (t.temporal === 'anytime') return 3;
        return 4;
      };
      return [...(this.state.tasks || [])].sort((a, b) => score(a) - score(b));
    },

    taskCardClass(t) {
      if (t.status === 'approved') return 'bg-emerald-50 border-emerald-300';
      if (t.status === 'dismissed') return 'bg-sky-50 border-sky-200 opacity-75';
      if (t.status === 'waiting_approval') return 'bg-amber-50 border-amber-300';
      if (t.is_overdue) return 'bg-rose-50 border-rose-400 ring-2 ring-rose-200';
      if (t.temporal === 'future') return 'bg-slate-50 border-slate-200 opacity-80';
      return 'bg-white border-sky-200 shadow-sm';
    },

    activeRewards() {
      return (this.state.rewards || []).filter(r => r.is_active);
    },

    rewardCostPts(r) {
      const rate = Math.max(1, this.state.active_currency.minutes_per_unit || 5);
      return r.duration_minutes / rate;
    },

    isRewardDisabled(r) {
      if (this.state.is_negative) return true;
      if ((this.state.blocking_tasks || []).length > 0) return true;
      if (this.state.balance_minutes < r.duration_minutes) return true;
      if (r.daily_max_minutes > 0 && r.duration_minutes > (r.remaining_daily_minutes ?? 0)) return true;
      if (this.state.timer && this.timerRemaining > 0) return true;
      return false;
    },

    ledgerCardClass(e) {
      if (e.amount_points > 0) return 'bg-emerald-50 border-emerald-200 text-emerald-950';
      if (e.entry_type === 'reward_redeemed') return 'bg-sky-50 border-sky-200 text-sky-950';
      if (e.amount_points < 0) return 'bg-rose-50 border-rose-200 text-rose-950';
      return 'bg-slate-50 border-slate-200 text-slate-800';
    },

    speakTraffic() {
      const cur = this.state.active_currency;
      const pts = this.state.balance_points;
      const blocking = this.state.blocking_tasks || [];
      let msg = 'Tudo liberado! Pode escolher uma atividade.';
      if (this.state.is_negative) {
        msg = `Falta ganhar pontos. Você está com menos ${window.formatNum(Math.abs(pts))} ${this.currencyLabel(pts, cur)}.`;
      } else if (blocking.length > 0) {
        msg = `Falta ${blocking.map(b => b.title).join(' e ')} para liberar os jogos.`;
      }
      window.speakText(msg);
    },

    speakBalance() {
      const cur = this.state.active_currency;
      const pts = this.state.balance_points;
      const msg = this.state.is_negative
        ? `Você deve ${window.formatNum(Math.abs(pts))} ${this.currencyLabel(pts, cur)}, que são menos ${Math.abs(this.state.balance_minutes)} minutos.`
        : `Você tem ${window.formatNum(pts)} ${this.currencyLabel(pts, cur)}, que são ${this.state.balance_minutes} minutos.`;
      window.speakText(msg);
    },

    speakTimer() {
      if (!this.state.timer) return;
      const msg = this.timerRemaining === 0
        ? 'Acabou o tempo! Hora de desligar.'
        : `Faltam ${Math.ceil(this.timerRemaining / 60)} minutos de ${this.state.timer.label}.`;
      window.speakText(msg);
    },

    speakTask(t) {
      const cur = this.state.active_currency;
      window.speakText(`${t.title}. Ganha ${window.formatNum(t.points)} ${this.currencyLabel(t.points, cur)}.`);
    },

    speakReward(r) {
      const cur = this.state.active_currency;
      const cost = this.rewardCostPts(r);
      const blocking = this.state.blocking_tasks || [];
      let msg = `${r.title}. Custa ${window.formatNum(cost)} ${this.currencyLabel(cost, cur)}.`;
      if (this.isRewardDisabled(r)) {
        if (this.state.is_negative) msg = `${r.title}. Saldo negativo.`;
        else if (blocking.length > 0) msg = `${r.title}. Falta ${blocking[0].title}.`;
        else if (r.daily_max_minutes > 0 && r.duration_minutes > (r.remaining_daily_minutes ?? 0)) msg = `${r.title}. Limite de hoje atingido.`;
        else msg = `${r.title}. Faltam pontos.`;
      }
      window.speakText(msg);
    },

    speakLedger(e) {
      const pts = e.amount_points || 0;
      const label = Math.abs(pts) === 1 ? e.currency_name_snapshot : (e.currency_plural_snapshot || e.currency_name_snapshot);
      if (pts > 0) {
        window.speakText(`${e.short_label}. Ganhou ${window.formatNum(pts)} ${label}.`);
      } else if (e.entry_type === 'reward_redeemed') {
        window.speakText(`Usou ${e.short_label}. Gastou ${window.formatNum(Math.abs(pts))} ${label}.`);
      } else if (pts < 0) {
        window.speakText(`${e.short_label}. Perdeu ${window.formatNum(Math.abs(pts))} ${label}.`);
      } else {
        window.speakText(e.short_label || e.description);
      }
    },

    async markTaskDone(task) {
      try {
        this.state = await window.apiRequest(`/api/filho/tasks/${task.id}/done`, 'POST');
        window.SoundEngine.playPositive();
        window.SpeechEngine.speak(`Muito bem! Esperando os pais confirmarem ${task.title}.`);
        window.showToast(`Enviado para aprovação: "${task.title}"`, 'info');
      } catch (e) {
        window.showToast(e.message, 'danger');
      }
    },

    async redeemReward(reward) {
      try {
        this.state = await window.apiRequest(`/api/filho/rewards/${reward.id}/redeem`, 'POST');
        this.syncTimerFromState();
        window.SoundEngine.playPositive();
        window.SpeechEngine.speak(`Começou ${reward.title}! Você tem ${reward.duration_minutes} minutos.`);
        window.showToast(`${reward.emoji} ${reward.title} iniciado!`, 'success');
      } catch (e) {
        window.SoundEngine.playWarning();
        window.SpeechEngine.speak(e.message);
        window.showToast(e.message, 'danger');
      }
    },
  };
}
</script>
@endpush
