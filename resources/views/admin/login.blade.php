@extends('admin.layout')

@section('title', 'Connexion')

@section('content')
    <form method="post" action="{{ route('admin.login.attempt') }}" class="card narrow">
        @csrf
        <h1>Connexion</h1>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">

        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">

        <label class="inline"><input type="checkbox" name="remember" value="1"> Rester connecté</label>

        @error('email') <p class="error">{{ $message }}</p> @enderror

        <button class="primary">Se connecter</button>
    </form>
@endsection
