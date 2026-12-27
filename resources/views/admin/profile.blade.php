@extends('admin.layout')
@section('content')
@php($user = auth()->user())
<main class="dashboard">
    <h1>My Profile</h1>
    <section class="dashboard-panel">
        <h2><span class="avatar">{{ mb_substr($user->full_name,0,1) }}</span> {{ $user->full_name }}</h2>
        <dl class="facts">
            @foreach(['Email'=>$user->email,'Role'=>$user->role,'Phone'=>$user->phone,'Status'=>$user->status,'Member since'=>$user->created_at?->toFormattedDateString()] as $label=>$value)
                <div><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
            @endforeach
        </dl>
    </section>
</main>
@endsection
