@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="page-heading">
        <div><p class="eyebrow">AKUN SISTEM</p><h1>Tambah Pengguna</h1></div>
        <a class="button button-outline" href="{{ route('users.index') }}">Kembali</a>
    </div>
    @include('users.form', ['user' => null])
@endsection
