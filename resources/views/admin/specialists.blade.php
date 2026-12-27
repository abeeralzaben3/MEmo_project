@extends('admin.layout')
@section('content')
<div data-specialist-directory data-children="{{ request()->routeIs('admin.children') ? 1 : 0 }}"></div>
@vite('resources/js/admin/Specialists.jsx')
@endsection
