@extends('layouts.app')

@section('title', 'Masuk — AntarRasa')
@section('hideChrome', true)

@section('content')
    @include('auth.partials.split-auth', ['initialMode' => 'login'])
@endsection
