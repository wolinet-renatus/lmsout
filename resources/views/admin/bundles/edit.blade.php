@extends('layouts.admin')

@section('title', 'Edit Bundle')
@section('breadcrumb')
    <div class="section-header-breadcrumb">
        <div class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></div>
        <div class="breadcrumb-item"><a href="{{ route('admin.bundles.index') }}">Bundles</a></div>
        <div class="breadcrumb-item active">Edit</div>
    </div>
@endsection

@section('main-content')
    @include('admin.bundles.partials.form', [
        'action' => route('admin.bundles.update', $bundle->id),
        'method' => 'PUT',
        'submitLabel' => 'Update Bundle',
        'bundle' => $bundle,
    ])
@endsection
