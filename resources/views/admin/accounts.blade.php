@extends('admin.layout')

@section('content')
<div data-account-directory data-url="{{ route('api.admin.accounts.index', [], false) }}"></div>
@vite('resources/js/admin/Accounts.jsx')
@endsection
