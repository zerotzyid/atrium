@extends('layouts.admin')
@section('title') New Package @endsection
@section('content-header')
    <h1>Billing <small>New Package</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.billing') }}">Billing</a></li>
        <li class="active">New</li>
    </ol>
@endsection
@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="box">
            <div class="box-body">
                <form action="{{ route('admin.billing.store') }}" method="POST">
                    @csrf
                    @include('admin.billing._form', ['package' => null])
                    <button type="submit" class="btn btn-primary">Create</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection