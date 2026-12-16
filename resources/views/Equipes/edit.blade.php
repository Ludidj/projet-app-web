
@extends('layouts.app')

@section('title', __('interface.team_edit_title'))

@section('content')
    <h1>{{ __('interface.team_edit_title') }}</h1>

    <form method="POST" action="{{ route('equipe.update', $equipe) }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')

        @include('Equipes._form')
    </form>

    <p>
        <a href="{{ route('equipe.show', $equipe) }}">{{ __('interface.return_team') }}</a>
    </p>
@endsection
