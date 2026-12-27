@extends('child.layout')

@section('title', 'Session Room')
@section('body-class', 'memo-specialist')

@section('head')
<link rel="stylesheet" href="{{ asset('css/specialist.css') }}">
    @vite('resources/js/memo-realtime.js')
@endsection

@section('content')

@include('child.navbar', ['child' => $session->child, 'familyMode' => auth()->user()->role === 'parent'])
<main class="sp-main">
    <a href="{{ route('child.sessions') }}">← My Sessions</a>
    <div class="sp-page-heading"><div><h1>Session Room</h1><p>Learn and draw together with your specialist.</p></div></div>
    @include('specialist.shared-room', ['canControlRoom' => false])
</main>
@endsection
