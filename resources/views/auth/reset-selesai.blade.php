@extends('layouts.public')

@section('title', 'Password diganti · Mawra POS')

@section('head')
    @include('auth._styles')
@endsection

@section('content')
    <div class="wrap">
        <div class="card" style="text-align:center">
            <h1>Password sudah diganti</h1>
            <p class="sub">Silakan masuk dengan password barumu.</p>
            <a class="btn primary submit" href="/admin/login" style="display:block;text-align:center">Masuk</a>
        </div>
    </div>
@endsection
