@extends('admin.layout')

@section('content')
    <main data-admin-dashboard
          data-dashboard-url="{{ route('api.admin.dashboard', [], false) }}"
          data-specialists-url="{{ route('admin.specialists', [], false) }}"
          data-assignments-url="{{ route('admin.assignment-review', [], false) }}"
          data-summary-url="{{ route('api.admin.dashboard.summary', [], false) }}"
          data-login-url="{{ route('admin.login', [], false) }}">
        <p role="status">Loading dashboard…</p>
    </main>
@endsection
