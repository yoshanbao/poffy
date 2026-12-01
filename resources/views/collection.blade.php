@extends('layouts.app')
@section('title', 'My buddies')
@section('page-class', 'buddy-collection')
@section('content')
    <div class="page-heading">
        <div><h1>My buddies</h1><p>Meet a cat when you finish a trail. Familiar faces count as another visit.</p></div>
        <span class="daily-tag">{{ $counts->except('aaron')->count() }} / 5 cats discovered · {{ $total }} {{ Str::plural('reward', $total) }}</span>
    </div>
    @if($total === 0)
        <div class="notice empty-note"><span>Finish your first trail to add a buddy here.</span><a href="{{ route('home') }}#play">Choose a town →</a></div>
    @endif
    <div class="cat-shelf">
        @foreach($rewards as $key => $reward)
            @continue($key === 'aaron')
            @php($count = $counts->get($key, 0))
            <article @class(['cat-slot', 'found' => $count > 0])>
                <div class="cat-perch"><x-cat :kind="$key" :locked="$count === 0" /></div>
                <div class="cat-info">
                    <h2>{{ $reward['name'] }}</h2>
                    <p>{{ $count ? $count.' '.Str::plural('visit', $count) : 'Undiscovered' }}</p>
                    <small>{{ $reward['rarity'] }} · {{ $reward['chance'] }}</small>
                </div>
            </article>
        @endforeach
    </div>
    <details class="bonus-buddy"><summary>Bonus guest {{ $counts->get('aaron') ? '· Discovered' : '' }}</summary>
        <div><x-cat kind="aaron" /><p><strong>{{ $rewards['aaron']['name'] }}</strong><br>A human cameo with a {{ $rewards['aaron']['chance'] }} chance per draw. This reward is possible. Each draw has the same odds.</p></div>
    </details>
    <p class="collection-note">Each player gets one draw when the trail ends. Party buddies stay in the host’s collection.</p>
    @guest
        <p class="center small muted"><a href="{{ route('register') }}">Create an account</a> or <a href="{{ route('login') }}">log in</a> to choose which guest trails to save.</p>
    @endguest
@endsection
