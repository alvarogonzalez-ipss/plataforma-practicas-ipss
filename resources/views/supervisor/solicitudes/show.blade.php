@extends('layouts.app')

@section('title', "Supervisión Solicitud #{$solicitud->id} — IPSS")

@section('content')
    <div style="margin-bottom:1rem;">
        <a href="{{ route('supervisor.panel') }}" class="btn btn-secondary btn-sm">&larr; Volver a Supervisiones</a>
    </div>

    @include('partials.detalle-solicitud-info', ['solicitud' => $solicitud])
@endsection
