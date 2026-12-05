@extends('layouts.admin')

@section('title')
    About
@endsection

@section('content-header')
    <h1>About<small>Informasi tentang panel ini.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">About</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">{{ $panelName }}</h3>
                </div>
                <div class="box-body">
                    <p>Panel ini menggunakan <b>Atrium</b> dari <b>ZeroTzyID</b>.</p>
                </div>
            </div>
        </div>
    </div>
@endsection