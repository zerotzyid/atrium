@extends('layouts.admin')
@section('title') Edit Package @endsection
@section('content-header')
    <h1>Billing <small>Edit Package</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.billing') }}">Billing</a></li>
        <li class="active">Edit</li>
    </ol>
@endsection
@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="box">
            <div class="box-body">
                <form action="{{ route('admin.billing.update', $package) }}" method="POST">
                    @csrf @method('PATCH')
                    @include('admin.billing._form', ['package' => $package])
                    <button type="submit" class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection