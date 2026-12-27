@extends('admin.layout')
@section('content')
<main id="records" data-resource="learning-domains" data-url="{{ route('api.admin.learning-domains.index') }}"
    data-categories="{{ route('api.admin.skill-categories.index') }}"
    data-skills="{{ route('api.admin.sub-skills.index') }}"
    data-objectives="{{ route('api.admin.learning-objectives.index') }}">
    <h1>Administration</h1>
    <div id="tabs" class="row"></div>
    <form id="filters" class="row"></form>
    <p role="status">Loading…</p>
    <div class="sheet"><table></table></div>
    <div id="paging" class="row"></div>
    <dialog><form id="editor"></form></dialog>
</main>
@endsection
