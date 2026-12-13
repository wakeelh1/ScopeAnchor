@extends('layouts.app')

@section('title', 'New project')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 text-xl font-semibold">New project</h1>
        @include('projects._form')
    </div>
@endsection
