@extends('layouts.app')

@section('title', 'Tempo Certo App — Banco de Tempo Familiar')

@section('content')
<div class="flex-1 flex items-center justify-center p-4 sm:p-8">
  <div class="max-w-3xl w-full space-y-6">
    <div class="text-center space-y-2">
      <div class="inline-flex items-center justify-center w-20 h-20 rounded-3xl bg-gradient-to-br from-indigo-500 to-violet-600 text-5xl shadow-lg border-4 border-white">
        {{ $initialState['active_currency']['emoji'] }}
      </div>
      <h1 class="font-display text-3xl sm:text-4xl font-bold text-slate-900">
        Tempo Certo App
      </h1>
      <p class="text-slate-600 text-sm sm:text-base font-semibold">
        Banco de Tempo Familiar • Escolha qual interface deseja abrir neste aparelho
      </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <a href="{{ route('filho') }}" class="group rounded-[2rem] bg-gradient-to-br from-sky-500 via-indigo-500 to-violet-600 p-6 sm:p-8 text-white shadow-xl hover:scale-[1.02] transition-transform border-4 border-white">
        <div class="text-6xl mb-4">😄</div>
        <h2 class="font-display text-2xl sm:text-3xl font-bold mb-1">Visão do Filho</h2>
        <p class="text-sky-100 text-sm font-semibold mb-4">
          Semáforo gigante, emojis grandes, leitura em voz alta e vitrine de recompensas.
        </p>
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-white text-indigo-700 text-sm font-black shadow-sm">
          Abrir /filho →
        </span>
      </a>

      <a href="{{ route('pais') }}" class="group rounded-[2rem] bg-slate-900 p-6 sm:p-8 text-white shadow-xl hover:scale-[1.02] transition-transform border-4 border-slate-800">
        <div class="text-6xl mb-4">🛡️</div>
        <h2 class="font-display text-2xl sm:text-3xl font-bold mb-1">Visão dos Pais</h2>
        <p class="text-slate-300 text-sm font-semibold mb-4">
          Aprovar tarefas, dispensar períodos, aplicar infrações, trocar moeda e gerenciar cadastros.
        </p>
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-indigo-600 text-white text-sm font-black shadow-sm">
          Abrir /pais →
        </span>
      </a>
    </div>
  </div>
</div>
@endsection
