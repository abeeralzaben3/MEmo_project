@extends('admin.layout')
@section('content')
<main class="signin dashboard-panel">
    <div class="admin-brand"><i></i>Memo</div>
    <h1>Admin sign in</h1>
    <form data-session="login" action="{{ route('login', [], false) }}" method="post" data-next="{{ route('admin.dashboard', [], false) }}">
        @csrf
        <label>Email<input type="email" name="email" autocomplete="username" required></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button>Sign in</button>
        <span role="alert"></span>
    </form>
</main>
@endsection
