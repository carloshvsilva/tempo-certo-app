@extends('layouts.app')

@section('title', 'Visão dos Pais — Tempo Certo App')

@section('content')
<div x-data="paisApp(@js($initialState))" x-init="init()" class="min-h-screen flex flex-col">
  <!-- Barra Superior Fixa -->
  <header class="sticky top-0 z-40 bg-slate-900 text-white shadow-lg border-b border-slate-800">
    <div class="max-w-5xl mx-auto px-3 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 flex-wrap">
        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-xl shadow-md border border-white/15" x-text="state.active_currency.emoji"></div>
        <div>
          <h1 class="text-sm sm:text-base font-extrabold tracking-tight leading-tight flex flex-wrap items-center gap-2 font-display">
            <span>Tempo Certo</span>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-600 text-white">Visão dos Pais</span>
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
        <a href="{{ route('filho') }}" class="px-3 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition-colors">
          😄 Visão do Filho
        </a>
        <button @click="toggleMute()" title="Alternar som" class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition-colors text-xs font-bold flex items-center gap-1.5">
          <span x-text="muted ? '🔇' : '🔊'"></span>
        </button>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600/90 hover:bg-rose-700 text-white text-xs font-bold transition-colors">
            Sair
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="flex-1 max-w-4xl w-full mx-auto p-3 sm:p-6">
    <section class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
      <!-- Header Pais + Sub-abas -->
      <div class="bg-slate-900 px-5 pt-4 text-white">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3">
          <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400 block">Painel dos Responsáveis</span>
            <h2 class="text-lg font-extrabold font-display">Visão dos Pais</h2>
          </div>
          <div class="text-right">
            <div class="flex items-center justify-end gap-2 mb-0.5">
              <span class="text-[10px] text-slate-400" x-text="`Saldo de ${state.child_name}`"></span>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                :class="state.is_locked ? 'bg-rose-500/25 text-rose-200 border border-rose-400/30' : 'bg-emerald-500/25 text-emerald-200 border border-emerald-400/30'"
                x-text="state.is_locked ? '🔒 Travado' : '🔓 Liberado'"></span>
            </div>
            <span class="text-base font-black" :class="state.is_negative ? 'text-rose-400' : 'text-emerald-400'"
              x-text="`${window.formatNum(state.balance_points)} ${state.active_currency.emoji} ${currencyLabel(state.balance_points)} (${state.balance_minutes} min)`"></span>
          </div>
        </div>
        <div class="flex gap-1">
          <button @click="tab = 'control'" class="px-4 py-2 rounded-t-xl text-xs font-bold transition-colors"
            :class="tab === 'control' ? 'bg-white text-slate-900' : 'text-slate-300 hover:bg-slate-800'">Controle Diário</button>
          <button @click="tab = 'settings'" class="px-4 py-2 rounded-t-xl text-xs font-bold transition-colors"
            :class="tab === 'settings' ? 'bg-white text-slate-900' : 'text-slate-300 hover:bg-slate-800'">Cadastros & Moeda</button>
        </div>
      </div>

      <!-- ABA 1: CONTROLE DIÁRIO -->
      <div x-show="tab === 'control'" class="p-4 sm:p-5 space-y-5">
        <!-- Cronômetro Ativo (se houver) -->
        <template x-if="state.timer">
          <div class="rounded-2xl border-2 p-4 text-white shadow-sm"
            :class="timerRemaining === 0 ? 'bg-rose-600 border-rose-300' : (timerRemaining <= 300 ? 'bg-amber-500 border-amber-300' : 'bg-emerald-600 border-emerald-300')">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <span class="text-3xl" x-text="state.timer.emoji"></span>
                <div>
                  <div class="font-display font-bold text-base" x-text="`Cronômetro: ${state.timer.label}`"></div>
                  <div class="text-2xl font-display font-bold tabular-nums" x-text="window.fmtMMSS(timerRemaining)"></div>
                </div>
              </div>
              <div class="flex flex-wrap gap-2">
                <template x-if="state.timer.status === 'running' && timerRemaining > 0">
                  <button @click="pauseTimer()" class="px-3 py-2 rounded-xl bg-white text-slate-900 text-xs font-black">⏸️ Pausar</button>
                </template>
                <template x-if="state.timer.status === 'paused' && timerRemaining > 0">
                  <button @click="resumeTimer()" class="px-3 py-2 rounded-xl bg-white text-slate-900 text-xs font-black">▶️ Retomar</button>
                </template>
                <template x-if="timerRemaining > 0">
                  <button @click="minusOneMinute()" class="px-3 py-2 rounded-xl bg-black/25 hover:bg-black/35 text-white text-xs font-bold">-1 min (Testar)</button>
                </template>
                <button @click="stopTimer()" class="px-3 py-2 rounded-xl bg-slate-900/80 hover:bg-slate-900 text-white text-xs font-black">⏹️ Encerrar</button>
              </div>
            </div>
          </div>
        </template>

        <!-- Seletor de Horário Simulado -->
        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-3.5">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-extrabold text-amber-950">🕒 Simulador de Horário (Trava Progressiva)</span>
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <template x-for="opt in periodOptions" :key="opt.k">
              <button @click="setPeriod(opt.k)" class="px-2.5 py-2 rounded-xl text-[11px] font-bold border transition-all"
                :class="state.simulated_period === opt.k ? 'bg-amber-600 text-white border-amber-700 shadow-xs' : 'bg-white text-amber-950 border-amber-200 hover:bg-amber-100'"
                x-text="opt.l"></button>
            </template>
          </div>
        </div>

        <!-- Infrações (Desconto Imediato) -->
        <div class="rounded-2xl border border-rose-200 bg-rose-50/40 p-4">
          <h3 class="text-sm font-extrabold text-rose-950 mb-2.5">Mau Comportamento (Desconto Imediato)</h3>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <template x-for="i in activeInfractions()" :key="i.id">
              <button @click="applyInfraction(i)" class="p-2.5 rounded-xl bg-white hover:bg-rose-100 border border-rose-200 flex items-center justify-between gap-2 text-left transition-colors active:scale-95">
                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                  <span x-text="i.emoji || '⚠️'"></span>
                  <span x-text="i.title"></span>
                </span>
                <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-extrabold shrink-0"
                  x-text="`-${window.formatNum(i.points_penalty)} ${state.active_currency.emoji}`"></span>
              </button>
            </template>
          </div>
        </div>

        <!-- Aprovação & Dispensa por Período -->
        <div class="space-y-3">
          <h3 class="text-sm font-extrabold text-slate-900">Aprovação & Dispensa por Período</h3>
          <template x-for="pKey in ['morning', 'afternoon', 'evening', 'anytime']" :key="pKey">
            <div x-show="tasksByPeriod(pKey).length > 0" class="rounded-2xl border border-slate-200 p-3 space-y-2">
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-slate-800" x-text="`${periodMeta[pKey].icon} ${periodMeta[pKey].label}`"></span>
                <template x-if="pKey !== 'anytime' && hasPendingObligation(pKey)">
                  <button @click="dismissPeriod(pKey)" class="px-2.5 py-1 rounded-lg bg-sky-100 hover:bg-sky-200 text-sky-900 text-[10px] font-bold">
                    Dispensar período
                  </button>
                </template>
              </div>
              <template x-for="t in tasksByPeriod(pKey)" :key="t.id">
                <div class="p-2.5 rounded-xl border flex flex-wrap items-center justify-between gap-2"
                  :class="t.status === 'waiting_approval' ? 'border-amber-300 bg-amber-50/50' : (t.status === 'dismissed' ? 'border-sky-200 bg-sky-50/50' : 'border-slate-100 bg-slate-50/40')">
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900">
                      <span x-text="t.emoji || '⭐'"></span>
                      <span x-text="t.title"></span>
                      <span class="text-emerald-700" x-text="`(+${window.formatNum(t.points)} ${state.active_currency.emoji})`"></span>
                      <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-slate-200/70 text-slate-700" x-text="t.type === 'obligation' ? 'Obrigação' : 'Bônus'"></span>
                    </p>
                    <p class="text-[10px] text-slate-500">
                      Status: <strong x-text="statusLabel(t.status)"></strong>
                    </p>
                  </div>
                  <div class="flex gap-1.5 shrink-0">
                    <template x-if="t.status !== 'approved'">
                      <button @click="approveTask(t)" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold">Aprovar</button>
                    </template>
                    <template x-if="t.type === 'obligation'">
                      <button @click="toggleDismissTask(t)" class="px-2.5 py-1 rounded-lg border text-[10px] font-bold"
                        :class="t.status === 'dismissed' ? 'bg-sky-600 text-white border-sky-700' : 'bg-white text-sky-800 border-sky-200 hover:bg-sky-50'"
                        x-text="t.status === 'dismissed' ? 'Desfazer dispensa' : 'Dispensar hoje'"></button>
                    </template>
                  </div>
                </div>
              </template>
            </div>
          </template>
        </div>

        <!-- Ajuste Manual Rápido + Virar o Dia -->
        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200">
          <div class="flex items-center gap-2">
            <span class="text-xs font-bold text-slate-700">Ajuste manual dos Pais:</span>
            <input x-model="manualPts" type="number" step="0.5" min="0.5" class="w-16 px-2 py-1 rounded-lg border border-slate-300 text-xs font-bold text-center" />
            <button @click="manualAdjust(1)" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">+ Dar</button>
            <button @click="manualAdjust(-1)" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">- Tirar</button>
          </div>
          <button @click="resetDay()" class="px-3 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-950 border border-amber-300 text-xs font-extrabold transition-colors">
            🌅 Virar o dia (Resetar hoje)
          </button>
        </div>

        <!-- Extrato Completo com Filtro por Data e Snapshot -->
        <div class="pt-4 border-t border-slate-200 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-extrabold text-slate-900">Extrato Completo (com Snapshot da Moeda)</h3>
            <div class="flex items-center gap-2">
              <input type="date" x-model="ledgerDate" @change="refresh()" class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs" />
              <button x-show="ledgerDate" @click="ledgerDate = ''; refresh()" class="px-2 py-1 rounded-lg bg-slate-100 text-xs font-bold text-slate-700">Limpar</button>
            </div>
          </div>

          <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto border border-slate-200 rounded-2xl bg-slate-50/40">
            <template x-for="e in state.ledger" :key="e.id">
              <div class="p-3 flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="text-xl shrink-0" x-text="e.emoji || '📌'"></span>
                  <div class="min-w-0">
                    <p class="font-bold text-slate-900 truncate" x-text="e.description"></p>
                    <p class="text-[10px] text-slate-500"
                      x-text="`${e.date} ${e.time} · Moeda da época: ${e.currency_emoji_snapshot} ${e.currency_name_snapshot} (1 = ${e.minutes_per_unit_snapshot} min)`"></p>
                  </div>
                </div>
                <div class="text-right shrink-0">
                  <template x-if="e.amount_points !== 0">
                    <div>
                      <span class="px-2 py-0.5 rounded-lg text-[11px] font-black"
                        :class="e.amount_points > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                        x-text="`${e.amount_points > 0 ? '+' : ''}${window.formatNum(e.amount_points)} ${e.currency_emoji_snapshot}`"></span>
                      <div class="text-[10px] text-slate-500 mt-0.5" x-text="`${e.total_minutes > 0 ? '+' : ''}${e.total_minutes} min`"></div>
                    </div>
                  </template>
                </div>
              </div>
            </template>
            <template x-if="state.ledger.length === 0">
              <div class="p-6 text-center text-xs text-slate-500">Nenhuma movimentação encontrada para este filtro.</div>
            </template>
          </div>
        </div>
      </div>

      <!-- ABA 2: CADASTROS & MOEDA (CRUD) -->
      <div x-show="tab === 'settings'" x-cloak class="p-4 sm:p-5 space-y-5">
        <!-- CRUD Moedas / Temporadas -->
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-4 space-y-3">
          <h3 class="text-sm font-extrabold text-indigo-950">Moedas & Temporadas (1 = X min)</h3>
          <div class="space-y-1.5">
            <template x-for="c in state.currencies" :key="c.id">
              <div class="p-2.5 rounded-xl bg-white border flex items-center justify-between gap-2"
                :class="c.is_active ? 'border-indigo-500 ring-1 ring-indigo-300' : 'border-slate-200'">
                <div class="flex items-center gap-2 text-xs font-bold">
                  <span class="text-lg" x-text="c.emoji"></span>
                  <span x-text="`${c.name} (${c.minutes_per_unit} min/unid)`"></span>
                  <template x-if="c.is_active">
                    <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px]">Ativa</span>
                  </template>
                </div>
                <div class="flex items-center gap-1.5">
                  <template x-if="!c.is_active">
                    <button @click="activateCurrency(c)" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[10px] font-bold">Ativar</button>
                  </template>
                  <button @click="editCurrency(c)" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold">Editar</button>
                </div>
              </div>
            </template>
          </div>
          <form @submit.prevent="submitCurrency()" class="grid grid-cols-2 sm:grid-cols-12 gap-2 pt-2 border-t border-indigo-200/70">
            <input x-model="curForm.emoji" placeholder="Emoji" class="col-span-2 sm:col-span-2 px-2 py-1.5 rounded-xl border border-indigo-200 bg-white text-sm text-center" />
            <input x-model="curForm.name" placeholder="Nome (ex: Ovo)" required class="col-span-2 sm:col-span-4 px-3 py-1.5 rounded-xl border border-indigo-200 bg-white text-xs" />
            <input x-model="curForm.plural" placeholder="Plural" class="col-span-2 sm:col-span-3 px-3 py-1.5 rounded-xl border border-indigo-200 bg-white text-xs" />
            <input x-model="curForm.minutes_per_unit" type="number" min="1" required class="col-span-1 sm:col-span-1 px-2 py-1.5 rounded-xl border border-indigo-200 bg-white text-xs text-center font-bold" />
            <button type="submit" class="col-span-1 sm:col-span-2 px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-xs font-bold" x-text="curForm.id ? 'Salvar' : 'Criar'"></button>
          </form>
        </div>

        <!-- CRUD Recompensas -->
        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-3">
          <h3 class="text-sm font-extrabold text-slate-900">CRUD de Recompensas (com Emoji)</h3>
          <form @submit.prevent="submitReward()" class="flex flex-wrap gap-2">
            <input x-model="rwForm.emoji" placeholder="Emoji" class="w-14 px-2 py-1.5 rounded-xl border text-base text-center" />
            <input x-model="rwForm.title" placeholder="Nome" required class="flex-1 min-w-[120px] px-3 py-1.5 rounded-xl border text-xs" />
            <input x-model="rwForm.duration_minutes" type="number" min="1" title="Duração por resgate (min)" placeholder="Min" required class="w-20 px-2 py-1.5 rounded-xl border text-xs text-center font-bold" />
            <input x-model="rwForm.daily_max_minutes" type="number" min="0" max="1440" title="Limite diário em minutos (0 = sem limite)" placeholder="Máx/dia" class="w-24 px-2 py-1.5 rounded-xl border border-violet-200 bg-violet-50/40 text-xs text-center font-bold" />
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold" x-text="rwForm.id ? 'Atualizar' : 'Adicionar'"></button>
          </form>
          <div class="divide-y divide-slate-100">
            <template x-for="r in state.rewards" :key="r.id">
              <div class="py-2 flex items-center justify-between gap-2 text-xs">
                <span :class="r.is_active ? 'font-bold text-slate-800' : 'text-slate-400 line-through'"
                  x-text="`${r.emoji} ${r.title} (${r.duration_minutes} min${r.daily_max_minutes > 0 ? ` · máx ${r.daily_max_minutes}m/dia` : ''})`"></span>
                <div class="flex gap-1">
                  <button @click="toggleReward(r)" class="px-2 py-1 rounded bg-slate-100 text-[10px] font-bold" x-text="r.is_active ? 'Ativa' : 'Inativa'"></button>
                  <button @click="editReward(r)" class="px-2 py-1 rounded bg-slate-100 text-[10px] font-bold">Editar</button>
                  <button @click="deleteReward(r)" class="px-2 py-1 rounded bg-rose-50 text-rose-700 text-[10px] font-bold">Excluir</button>
                </div>
              </div>
            </template>
          </div>
        </div>

        <!-- CRUD Tarefas & Bônus -->
        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-3">
          <h3 class="text-sm font-extrabold text-slate-900">CRUD de Tarefas & Bônus (com Emoji)</h3>
          <form @submit.prevent="submitTask()" class="flex flex-wrap gap-2">
            <input x-model="tkForm.emoji" placeholder="Emoji" class="w-14 px-2 py-1.5 rounded-xl border text-base text-center" />
            <input x-model="tkForm.title" placeholder="Título curto" required class="flex-1 min-w-[130px] px-3 py-1.5 rounded-xl border text-xs" />
            <select x-model="tkForm.type" class="px-2 py-1.5 rounded-xl border text-xs bg-white">
              <option value="obligation">Obrigação</option>
              <option value="bonus">Bônus</option>
            </select>
            <select x-model="tkForm.period" class="px-2 py-1.5 rounded-xl border text-xs bg-white">
              <option value="morning">Manhã</option>
              <option value="afternoon">Tarde</option>
              <option value="evening">Noite</option>
              <option value="anytime">Qualquer hora</option>
            </select>
            <input x-model="tkForm.points" type="number" step="0.5" min="0.5" required class="w-16 px-2 py-1.5 rounded-xl border text-xs text-center font-bold" />
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold" x-text="tkForm.id ? 'Atualizar' : 'Adicionar'"></button>
          </form>
          <div class="divide-y divide-slate-100">
            <template x-for="t in state.all_tasks" :key="t.id">
              <div class="py-2 flex items-center justify-between gap-2 text-xs">
                <span :class="t.is_active ? 'font-bold text-slate-800' : 'text-slate-400 line-through'"
                  x-text="`${t.emoji} ${t.title} · ${periodMeta[t.period]?.label} (+${window.formatNum(t.points)} pts)`"></span>
                <div class="flex gap-1 shrink-0">
                  <button @click="toggleTask(t)" class="px-2 py-1 rounded bg-slate-100 text-[10px] font-bold" x-text="t.is_active ? 'Ativa' : 'Inativa'"></button>
                  <button @click="duplicateTask(t)" class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">Duplicar</button>
                  <button @click="editTask(t)" class="px-2 py-1 rounded bg-slate-100 text-[10px] font-bold">Editar</button>
                  <button @click="deleteTask(t)" class="px-2 py-1 rounded bg-rose-50 text-rose-700 text-[10px] font-bold">Excluir</button>
                </div>
              </div>
            </template>
          </div>
        </div>

        <!-- CRUD Infrações -->
        <div class="rounded-2xl border border-rose-200 bg-white p-4 space-y-3">
          <h3 class="text-sm font-extrabold text-rose-950">CRUD de Infrações (com Emoji)</h3>
          <form @submit.prevent="submitInfraction()" class="flex flex-wrap gap-2">
            <input x-model="infForm.emoji" placeholder="Emoji" class="w-14 px-2 py-1.5 rounded-xl border border-rose-200 text-base text-center" />
            <input x-model="infForm.title" placeholder="Descrição" required class="flex-1 min-w-[130px] px-3 py-1.5 rounded-xl border border-rose-200 text-xs" />
            <input x-model="infForm.points_penalty" type="number" step="0.5" min="0.5" required class="w-20 px-2 py-1.5 rounded-xl border border-rose-200 text-xs text-center font-bold" />
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 text-white text-xs font-bold" x-text="infForm.id ? 'Atualizar' : 'Adicionar'"></button>
          </form>
          <div class="divide-y divide-slate-100">
            <template x-for="i in state.infractions" :key="i.id">
              <div class="py-2 flex items-center justify-between gap-2 text-xs">
                <span :class="i.is_active ? 'font-bold text-slate-800' : 'text-slate-400 line-through'"
                  x-text="`${i.emoji} ${i.title} (-${window.formatNum(i.points_penalty)} pts)`"></span>
                <div class="flex gap-1 shrink-0">
                  <button @click="toggleInfraction(i)" class="px-2 py-1 rounded bg-slate-100 text-[10px] font-bold" x-text="i.is_active ? 'Ativa' : 'Inativa'"></button>
                  <button @click="editInfraction(i)" class="px-2 py-1 rounded bg-slate-100 text-[10px] font-bold">Editar</button>
                  <button @click="deleteInfraction(i)" class="px-2 py-1 rounded bg-rose-50 text-rose-700 text-[10px] font-bold">Excluir</button>
                </div>
              </div>
            </template>
          </div>
        </div>

        <!-- Família & Contas dos Pais -->
        <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 space-y-4">
          <h3 class="text-sm font-extrabold text-slate-900">Família & Acesso dos Pais</h3>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <form @submit.prevent="saveChildName()" class="flex gap-2">
              <input x-model="childNameForm" placeholder="Nome do filho" required class="flex-1 px-3 py-1.5 rounded-xl border bg-white text-xs" />
              <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Salvar Nome</button>
            </form>

            <form @submit.prevent="savePassword()" class="flex gap-2">
              <input x-model="newPassword" type="password" minlength="6" placeholder="Nova senha (mín. 6)" required class="flex-1 px-3 py-1.5 rounded-xl border bg-white text-xs" />
              <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-xs font-bold">Alterar Senha</button>
            </form>
          </div>

          <div class="pt-3 border-t border-slate-200 space-y-2">
            <p class="text-xs font-bold text-slate-700">Cadastrar outro responsável (Pais):</p>
            <form @submit.prevent="addParent()" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
              <input x-model="parentForm.name" placeholder="Nome" required class="px-3 py-1.5 rounded-xl border bg-white text-xs" />
              <input x-model="parentForm.email" type="email" placeholder="E-mail" required class="px-3 py-1.5 rounded-xl border bg-white text-xs" />
              <input x-model="parentForm.password" type="password" minlength="6" placeholder="Senha" required class="px-3 py-1.5 rounded-xl border bg-white text-xs" />
              <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold">Adicionar Responsável</button>
            </form>
            <div class="flex flex-wrap gap-2 pt-1">
              <template x-for="p in (state.parents || [])" :key="p.id">
                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-bold text-slate-700" x-text="`🛡️ ${p.name} (${p.email})`"></span>
              </template>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
</div>
@endsection

@push('scripts')
<script>
function paisApp(initial) {
  return {
    state: initial,
    tab: 'control',
    muted: false,
    manualPts: 1,
    ledgerDate: '',
    timerRemaining: initial.timer ? initial.timer.remaining_seconds : 0,
    periodMeta: {
      morning: { label: 'Manhã', icon: '🌅' },
      afternoon: { label: 'Tarde', icon: '☀️' },
      evening: { label: 'Noite', icon: '🌙' },
      anytime: { label: 'Qualquer hora', icon: '⭐' },
    },
    periodOptions: [
      { k: 'real', l: 'Horário Real' },
      { k: 'morning', l: '🌅 Manhã (09:00)' },
      { k: 'afternoon', l: '☀️ Tarde (15:00)' },
      { k: 'evening', l: '🌙 Noite (20:00)' },
    ],
    curForm: { id: null, emoji: '🪙', name: '', plural: '', minutes_per_unit: 5 },
    rwForm: { id: null, emoji: '🎁', title: '', duration_minutes: 30, daily_max_minutes: 0 },
    tkForm: { id: null, emoji: '⭐', title: '', type: 'obligation', period: 'morning', points: 2 },
    infForm: { id: null, emoji: '⚠️', title: '', points_penalty: 2 },
    childNameForm: initial.child_name || 'Lucas',
    dailyMaxRewardForm: initial.daily_max_reward_minutes ?? 0,
    newPassword: '',
    parentForm: { name: '', email: '', password: '' },

    init() {
      this.syncTimerFromState();
      setInterval(() => this.tickTimer(), 1000);
      setInterval(() => this.refresh(), 5000);
    },

    async refresh() {
      try {
        const qs = this.ledgerDate ? `?ledger_date=${encodeURIComponent(this.ledgerDate)}` : '';
        const res = await fetch(`/api/pais/state${qs}`, { headers: { 'Accept': 'application/json' } });
        if (res.ok) {
          this.state = await res.json();
          this.syncTimerFromState();
        }
      } catch (e) {}
    },

    syncTimerFromState() {
      const t = this.state.timer;
      if (!t) { this.timerRemaining = 0; return; }
      if (t.status === 'paused') { this.timerRemaining = t.remaining_seconds; return; }
      if (t.ends_at) {
        this.timerRemaining = Math.max(0, Math.floor((new Date(t.ends_at).getTime() - Date.now()) / 1000));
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
    },

    toggleMute() {
      this.muted = !this.muted;
      window.SoundEngine.muted = this.muted;
      window.SpeechEngine.muted = this.muted;
      if (!this.muted) window.SoundEngine.playClick();
    },

    currencyLabel(amount) {
      const c = this.state.active_currency;
      return Math.abs(amount) === 1 ? c.name : (c.plural || c.name);
    },

    activeInfractions() {
      return (this.state.infractions || []).filter(i => i.is_active);
    },

    tasksByPeriod(pKey) {
      return (this.state.tasks || []).filter(t => t.period === pKey);
    },

    hasPendingObligation(pKey) {
      return this.tasksByPeriod(pKey).some(t => t.type === 'obligation' && t.status !== 'approved' && t.status !== 'dismissed');
    },

    statusLabel(s) {
      if (s === 'approved') return 'Aprovada';
      if (s === 'waiting_approval') return 'Aguardando aprovação';
      if (s === 'dismissed') return 'Dispensada hoje';
      return 'Pendente';
    },

    async setPeriod(p) {
      this.state = await window.apiRequest('/api/pais/period', 'POST', { period: p });
      window.SoundEngine.playClick();
      window.showToast(`Período atualizado: ${this.state.period_info.icon} ${this.state.period_info.label}`, 'info');
    },

    async approveTask(t) {
      this.state = await window.apiRequest(`/api/pais/tasks/${t.id}/approve`, 'POST');
      window.SoundEngine.playPositive();
      window.showToast(`Aprovado: "${t.title}" (+${window.formatNum(t.points)} ${this.state.active_currency.emoji})`, 'success');
    },

    async toggleDismissTask(t) {
      this.state = await window.apiRequest(`/api/pais/tasks/${t.id}/dismiss`, 'POST');
      window.SoundEngine.playClick();
      window.showToast(`Dispensa atualizada para "${t.title}".`, 'info');
    },

    async dismissPeriod(pKey) {
      this.state = await window.apiRequest(`/api/pais/periods/${pKey}/dismiss`, 'POST');
      window.SoundEngine.playClick();
      window.showToast(`Período ${this.periodMeta[pKey].label} dispensado hoje!`, 'info');
    },

    async applyInfraction(inf) {
      this.state = await window.apiRequest(`/api/pais/infractions/${inf.id}/apply`, 'POST');
      window.SoundEngine.playPenalty();
      window.showToast(`-${window.formatNum(inf.points_penalty)} ${this.state.active_currency.emoji}: ${inf.title}`, 'danger');
    },

    async manualAdjust(sign) {
      const pts = parseFloat(this.manualPts);
      if (isNaN(pts) || pts <= 0) return;
      this.state = await window.apiRequest('/api/pais/adjust', 'POST', { points: pts, sign });
      if (sign > 0) window.SoundEngine.playPositive(); else window.SoundEngine.playPenalty();
      window.showToast('Saldo ajustado!', sign > 0 ? 'success' : 'danger');
    },

    async resetDay() {
      if (!confirm('Virar o dia? Todas as tarefas e limites diários de hoje serão rearmados, mantendo o saldo acumulado.')) return;
      this.state = await window.apiRequest('/api/pais/reset-day', 'POST');
      window.SoundEngine.playPositive();
      window.showToast('Dia virado! Tarefas e limites diários rearmados.', 'success');
    },

    async pauseTimer() {
      this.state = await window.apiRequest('/api/pais/timer/pause', 'POST');
      this.syncTimerFromState();
    },

    async resumeTimer() {
      this.state = await window.apiRequest('/api/pais/timer/resume', 'POST');
      this.syncTimerFromState();
    },

    async minusOneMinute() {
      this.state = await window.apiRequest('/api/pais/timer/minus-one', 'POST');
      this.syncTimerFromState();
    },

    async stopTimer() {
      this.state = await window.apiRequest('/api/pais/timer/stop', 'POST');
      this.syncTimerFromState();
    },

    async activateCurrency(c) {
      this.state = await window.apiRequest(`/api/pais/currencies/${c.id}/activate`, 'POST');
      window.SoundEngine.playPositive();
      window.showToast(`Moeda ativa: ${c.emoji} ${c.name}`, 'success');
    },

    editCurrency(c) {
      this.curForm = { id: c.id, emoji: c.emoji, name: c.name, plural: c.plural || '', minutes_per_unit: c.minutes_per_unit };
    },

    async submitCurrency() {
      if (this.curForm.id) {
        this.state = await window.apiRequest(`/api/pais/currencies/${this.curForm.id}`, 'PUT', this.curForm);
        window.showToast('Moeda atualizada!', 'success');
      } else {
        this.state = await window.apiRequest('/api/pais/currencies', 'POST', this.curForm);
        window.showToast('Moeda criada!', 'success');
      }
      this.curForm = { id: null, emoji: '🪙', name: '', plural: '', minutes_per_unit: 5 };
    },

    editReward(r) {
      this.rwForm = { id: r.id, emoji: r.emoji, title: r.title, duration_minutes: r.duration_minutes, daily_max_minutes: r.daily_max_minutes ?? 0 };
    },

    async submitReward() {
      if (this.rwForm.id) {
        this.state = await window.apiRequest(`/api/pais/rewards/${this.rwForm.id}`, 'PUT', this.rwForm);
        window.showToast('Recompensa atualizada!', 'success');
      } else {
        this.state = await window.apiRequest('/api/pais/rewards', 'POST', this.rwForm);
        window.showToast('Recompensa criada!', 'success');
      }
      this.rwForm = { id: null, emoji: '🎁', title: '', duration_minutes: 30, daily_max_minutes: 0 };
    },

    async toggleReward(r) {
      this.state = await window.apiRequest(`/api/pais/rewards/${r.id}/toggle`, 'POST');
    },

    async deleteReward(r) {
      this.state = await window.apiRequest(`/api/pais/rewards/${r.id}`, 'DELETE');
    },

    editTask(t) {
      this.tkForm = { id: t.id, emoji: t.emoji, title: t.title, type: t.type, period: t.period, points: t.points };
    },

    async submitTask() {
      if (this.tkForm.id) {
        this.state = await window.apiRequest(`/api/pais/tasks/${this.tkForm.id}`, 'PUT', this.tkForm);
        window.showToast('Tarefa atualizada!', 'success');
      } else {
        this.state = await window.apiRequest('/api/pais/tasks', 'POST', this.tkForm);
        window.showToast('Tarefa criada!', 'success');
      }
      this.tkForm = { id: null, emoji: '⭐', title: '', type: 'obligation', period: 'morning', points: 2 };
    },

    async toggleTask(t) {
      this.state = await window.apiRequest(`/api/pais/tasks/${t.id}/toggle`, 'POST');
    },

    async duplicateTask(t) {
      this.state = await window.apiRequest(`/api/pais/tasks/${t.id}/duplicate`, 'POST');
      window.showToast(`"${t.title}" duplicada!`, 'success');
    },

    async deleteTask(t) {
      this.state = await window.apiRequest(`/api/pais/tasks/${t.id}`, 'DELETE');
    },

    editInfraction(i) {
      this.infForm = { id: i.id, emoji: i.emoji, title: i.title, points_penalty: i.points_penalty };
    },

    async submitInfraction() {
      if (this.infForm.id) {
        this.state = await window.apiRequest(`/api/pais/infractions/${this.infForm.id}`, 'PUT', this.infForm);
        window.showToast('Infração atualizada!', 'success');
      } else {
        this.state = await window.apiRequest('/api/pais/infractions', 'POST', this.infForm);
        window.showToast('Infração criada!', 'success');
      }
      this.infForm = { id: null, emoji: '⚠️', title: '', points_penalty: 2 };
    },

    async toggleInfraction(i) {
      this.state = await window.apiRequest(`/api/pais/infractions/${i.id}/toggle`, 'POST');
    },

    async deleteInfraction(i) {
      this.state = await window.apiRequest(`/api/pais/infractions/${i.id}`, 'DELETE');
    },

    async saveChildName() {
      this.state = await window.apiRequest('/api/pais/settings/child-name', 'POST', { child_name: this.childNameForm });
      window.showToast('Nome atualizado!', 'success');
    },

    async saveDailyMaxReward() {
      this.state = await window.apiRequest('/api/pais/settings/daily-max-reward', 'POST', {
        daily_max_reward_minutes: parseInt(this.dailyMaxRewardForm || 0, 10),
      });
      const lim = this.state.daily_max_reward_minutes;
      window.showToast(lim > 0 ? `Limite diário definido: ${lim} min/dia` : 'Limite diário removido!', 'success');
    },

    async savePassword() {
      try {
        await window.apiRequest('/api/pais/settings/password', 'POST', { password: this.newPassword });
        this.newPassword = '';
        window.showToast('Senha atualizada com sucesso!', 'success');
      } catch (e) {
        window.showToast(e.message, 'danger');
      }
    },

    async addParent() {
      try {
        this.state = await window.apiRequest('/api/pais/parents', 'POST', this.parentForm);
        this.parentForm = { name: '', email: '', password: '' };
        window.showToast('Novo responsável cadastrado!', 'success');
      } catch (e) {
        window.showToast(e.message, 'danger');
      }
    },
  };
}
</script>
@endpush
