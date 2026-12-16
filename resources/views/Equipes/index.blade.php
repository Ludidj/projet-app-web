@extends('layouts.app')

@section('title', __('interface.teams'))

@section('content')
    <h1>{{ __('interface.teams') }}</h1>

    @auth
        @if (auth()->user()->role === \App\Models\User::ROLE_ADMIN)
            <a href="{{ route('sports.create') }}">{{ __('interface.add_sport') }}</a>
        @endif

        @if (auth()->user()->role === \App\Models\User::ROLE_MANAGER)
            <a href="{{ route('equipe.create') }}">{{ __('interface.team_create_title') }}</a>
        @endif

        @if (auth()->user()->role === \App\Models\User::ROLE_MEMBER)
            <p>{{ __('interface.welcome_user', ['name' => auth()->user()->name]) }}</p>
        @endif
    @endauth

    <label for="search">{{ __('interface.search') }}</label>
    <input id="search" type="search" autocomplete="off"
           data-search-url="{{ route('recherche.equipes') }}"
           data-searching="{{ __('interface.searching') }}"
           data-empty="{{ __('interface.no_results') }}"
           data-count="{{ __('interface.results') }}"
           data-error="{{ __('interface.search_error') }}">

    <p id="search-status" role="status" aria-live="polite"></p>
    <ul id="search-results"></ul>

    @forelse ($equipes as $equipe)
        <article>
            <h2>
                <a href="{{ route('equipe.show', $equipe) }}">
                    {{ $equipe->nom }}
                </a>
            </h2>
        </article>
    @empty
        <p>{{ __('interface.teams_empty') }}</p>
    @endforelse

    <div class="pagination">
        {{ $equipes->links('pagination.simple') }}
    </div>

    <form method="post" action="{{ route('locale.update') }}">
        @csrf
        <label for="locale">{{ __('interface.language') }}</label>
        <select id="locale" name="locale">
            <option value="fr" @selected(app()->getLocale() === 'fr')>{{ __('interface.french') }}</option>
            <option value="en" @selected(app()->getLocale() === 'en')>{{ __('interface.english') }}</option>
        </select>
        <button type="submit">{{ __('interface.apply') }}</button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/recherche.js') }}" defer></script>
@endpush
