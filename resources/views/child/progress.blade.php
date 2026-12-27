@extends('child.layout')

@section('title', 'My Progress')
@section('body-class', 'child-home memo-child-dashboard')

@section('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&amp;family=Nunito:wght@400;600;700;800&amp;display=swap">
    <link rel="stylesheet" href="{{ asset('css/child-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/child-tasks.css') }}">
    @vite('resources/js/child-progress.js')
@endsection

@section('content')
@include('child.navbar')
<main class="memo-dashboard child-progress" data-child-progress>
    <header class="progress-heading">
        <div><h1>My Progress</h1><p>See your learning journey and achievements</p></div>
    </header>
    <p class="progress-status" data-progress-status role="status"></p>
    <div data-progress-content>
        @include('child.progress-content')
    </div>
</main>
@endsection
