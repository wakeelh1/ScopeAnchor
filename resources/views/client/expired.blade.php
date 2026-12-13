@extends('layouts.client')

@section('title', 'Link not valid')

@section('content')
    <div class="card py-10 text-center">
        <h1 class="text-lg font-semibold">This link is not valid</h1>
        <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
            It may have expired or been replaced by a newer link.
            Please ask your freelancer to send you a new one.
        </p>
    </div>
@endsection
