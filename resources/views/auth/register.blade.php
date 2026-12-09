@extends('layouts.app')

@section('title', 'Daftar Akun — AntarRasa')
@section('hideChrome', true)

@section('content')
    @include('auth.partials.split-auth', [
        'initialMode' => 'register',
        'defaultRole' => $defaultRole,
        'categories' => $categories,
    ])
@endsection
