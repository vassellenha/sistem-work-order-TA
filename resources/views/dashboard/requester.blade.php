@extends('layouts.requester')

@section('title', 'Dashboard')

@section('content')
<div
    data-react="RequesterDashboard"
    data-props="{{ json_encode([
        'user' => $currentUser,
        'stats' => $stats,
        'chart' => $chart,
        'periods' => $periods,
        'slaDonut' => $slaDonut,
        'slaRows' => $slaRows,
        'catalogUrl' => route('catalog.tree'),
        'verificatorsUrl' => route('verificators.index'),
        'submitUrl' => route('tickets.store'),
        'ticketsUrl' => route('requester.tickets'),
    ]) }}"
></div>
@endsection
