@extends('layouts.app')

@section('title', 'Acesso dos Pais — Tempo Certo App')

@section('content')
<div class="flex-1 flex items-center justify-center p-4 sm:p-6 bg-slate-900">
  <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 sm:p-8 space-y-6">
    <div class="text-center space-y-2">
      <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-indigo-600 text-3xl text-white shadow-md">
        🛡️
      </div>
      <h1 class="font-display text-2xl font-bold text-slate-900">Área dos Pais</h1>
      <p class="text-xs text-slate-500 font-semibold">
        Acesso exclusivo para responsáveis — Tempo Certo App
      </p>
    </div>

    @if ($errors->any())
      <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
        {{ $errors->first() }}
      </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
      @csrf
      <div>
        <label for="email" class="block text-xs font-extrabold text-slate-700 mb-1">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
          placeholder="pais@tempocerto.app"
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
      </div>

      <div>
        <label for="password" class="block text-xs font-extrabold text-slate-700 mb-1">Senha</label>
        <input id="password" name="password" type="password" required
          placeholder="••••••"
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" />
      </div>

      <label class="flex items-center gap-2 text-xs font-semibold text-slate-600">
        <input type="checkbox" name="remember" checked class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
        <span>Manter conectado neste aparelho</span>
      </label>

      <button type="submit" class="w-full py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-black shadow-md transition-colors">
        Entrar na Visão dos Pais
      </button>
    </form>
  </div>
</div>
@endsection
