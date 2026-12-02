@extends('admin.layout')

@section('title', 'Couleurs')

@section('content')
    <form method="post" action="{{ route('admin.setup.colors.save') }}" class="card">
        @csrf
        <p class="step">Étape 2 sur 2</p>
        <h1>Couleurs du site</h1>
        <p class="muted">Club : <strong>{{ $clubName }}</strong> · <a href="{{ route('admin.setup.club') }}">changer</a></p>

        @include('admin.partials.colors')

        <button class="primary">Terminer</button>
    </form>
@endsection
