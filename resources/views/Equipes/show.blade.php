@extends('layouts.app')

@section('title', __('interface.team_details_title'))

@section('content')
    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

<article>
    <h1>{{ $equipe->nom }}</h1>
    <p>{{ __('interface.sport') }} : {{ $equipe->sport->nomSport }}</p>
    <p>{{ __('interface.division_number', ['division' => $equipe->Division]) }}</p>
</article>

@can('update', $equipe)
    <p><a href="{{ route('equipe.edit', $equipe) }}">{{ __('interface.edit') }}</a></p>
@endcan

@can('delete', $equipe)
    <form method="post" action="{{ route('equipe.destroy', $equipe) }}">
        @csrf
        @method('DELETE')
        <button type="submit">{{ __('interface.delete') }}</button>
    </form>
@endcan

@if ($equipe->image_path)
    <img
        src="{{ asset('storage/' . $equipe->image_path) }}"
        alt="{{ $equipe->nom }}"
        style="max-width: 300px; height: auto;"
    >
@endif

<h2>{{ __('interface.players') }}</h2>

@forelse ($equipe->joueurs as $joueur)
    <article>
        <h3>{{ $joueur->nom }} {{ $joueur->{'prénom'} }}</h3>
        <p>{{ __('interface.number') }} : {{ $joueur->numero }}</p>
        <p>{{ __('interface.age_years', ['age' => $joueur->age]) }}</p>
        <p>{{ __('interface.sex') }} : {{ $joueur->sexe }}</p>

        @can('update', $joueur)
            <form method="POST" action="{{ route('joueurs.retirer', $joueur) }}">
                @csrf
                @method('PATCH')
                <button type="submit">{{ __('interface.remove_from_team') }}</button>
            </form>
        @endcan
    </article>
@empty
    <p>{{ __('interface.players_empty') }}</p>
@endforelse

@if (auth()->check() && auth()->user()->role === \App\Models\User::ROLE_MANAGER)
    <h2>{{ __('interface.add_player_to_team') }}</h2>

    <form method="POST" action="{{ route('joueurs.ajouter', $equipe->idEquipe) }}">
        @csrf
        <label for="idJoueur">{{ __('interface.available_player') }} :</label>
        <select name="idJoueur" id="idJoueur" required>
            <option value="">{{ __('interface.select_player') }}</option>
            @foreach ($joueursDisponibles as $joueur) 
                <option value="{{ $joueur->idJoueurs }}">
                    {{ $joueur->nom }} {{ $joueur->{'prénom'} }}
                </option>
            @endforeach
        </select>
        <button type="submit">{{ __('interface.add_to_team') }}</button>
    </form>
@endif

<p>
    <a href="{{ route('equipe.index') }}">{{ __('interface.return_teams') }}</a>
</p>
@endsection
