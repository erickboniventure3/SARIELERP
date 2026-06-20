@extends('adminlte::page')

@section('title', $title)

@section('content_header')
    <h1 class="m-0">{{ $title }}</h1>
@stop

@section('content')
    <x-adminlte-card :title="$title" :icon="$icon" theme="primary">
        <p class="lead mb-2">{{ $subtitle }}</p>
        <p class="text-muted mb-0">
            This AdminLTE page is ready for the module workflow. The existing API endpoints and Vue pages can be connected here next.
        </p>
    </x-adminlte-card>
@stop
