@extends('layouts.app')

@section('content')
    @include('partials.event-header')

    <div class="mb-3 pt-3 pb-2">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center">
            <h2 class="h4">Room Capacity</h2>
        </div>
    </div>

    @if($chart->isEmpty())
        <p class="text-muted">No sessions yet.</p>
    @else
        <canvas id="roomCapacityChart" height="120"></canvas>
    @endif
@endsection

@push('scripts')
<script src="{{ asset('assets/js/Chart.min.js') }}"></script>
<script>
    (function () {
        var data = @json($chart);
        if (!data.length) return;

        var BLUE = 'rgba(54, 162, 235, 0.8)';
        var RED = 'rgba(220, 53, 69, 0.9)';   // A7b — превышение вместимости
        var GREY = 'rgba(160, 160, 160, 0.6)';

        new Chart(document.getElementById('roomCapacityChart'), {
            type: 'bar',
            data: {
                labels: data.map(function (d) { return d.title; }),   // ось X — сессии
                datasets: [
                    {
                        label: 'Attendees',
                        data: data.map(function (d) { return d.attendees; }),
                        backgroundColor: data.map(function (d) { return d.over ? RED : BLUE; })
                    },
                    {
                        label: 'Capacity',
                        data: data.map(function (d) { return d.capacity; }),
                        backgroundColor: GREY
                    }
                ]
            },
            options: {
                scales: {
                    yAxes: [{ ticks: { beginAtZero: true } }],
                    xAxes: [{ ticks: { autoSkip: false } }]
                }
            }
        });
    })();
</script>
@endpush
