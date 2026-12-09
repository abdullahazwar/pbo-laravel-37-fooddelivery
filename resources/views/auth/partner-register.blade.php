@extends('layouts.app')

@section('title', 'Daftar Mitra Kurir & Restoran — AntarRasa')
@section('hideChrome', true)

@section('content')
    @include('auth.partials.split-auth', [
        'initialMode' => 'register',
        'registerType' => 'partner',
        'defaultRole' => $defaultRole,
        'categories' => $categories,
    ])
@endsection
