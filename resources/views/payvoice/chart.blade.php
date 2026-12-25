@extends('layouts.app')

@section('header', __('Visits Chart'))

@section('content')
    <form action="{{ route('payvoices.chart') }}" method="GET" class="row row-cols-lg-auto g-3 align-items-center mb-3">
        <x-input :md="12" :mt="3" :row="false" :errors="$errors" name="range"
            label="{{ __('Time Range') }}" :value="$chart['filters']['range']" type="select"
            :options="\App\Enums\PayvoiceRangeEnum::toArray()" />
        <x-input :md="12" :mt="3" :row="false" :errors="$errors" name="hide_bots"
            label="{{ __('Bots Filter') }}" :value="$chart['filters']['hide_bots'] ? '1' : '0'" type="select"
            :options="['1' => __('Without Bots'), '0' => __('Include Bots')]" />
        <x-input :md="12" :mt="3" :row="false" :errors="$errors" name="unique_ip"
            label="{{ __('Counting Mode') }}" :value="$chart['filters']['unique_ip'] ? '1' : '0'" type="select"
            :options="['0' => __('Total Visits'), '1' => __('Unique IPs (Daily)')]" />
        <div class="col-12">
            <button type="submit" class="btn btn-primary" title="{{ __('Apply') }}">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </form>

    <div class="card mb-4" x-data="payvoiceChart(@js($chart))">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-graph-up"></i>
                <span class="fw-semibold">{{ __('Visits Chart') }}</span>
                <span class="text-muted small">({{ $chart['range_label'] }} - {{ $chart['series_label'] }})</span>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Visits Chart') }}">
                <button type="button" class="btn"
                    :class="chartType === 'line' ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="setChartType('line')">
                    {{ __('Line Chart') }}
                </button>
                <button type="button" class="btn"
                    :class="chartType === 'bar' ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="setChartType('bar')">
                    {{ __('Bar Chart') }}
                </button>
            </div>
        </div>
        <div class="card-body" dir="ltr">
            <div class="payvoice-chart-container" x-ref="container">
                <canvas x-ref="canvas" class="d-block w-100 h-100"
                    @mousemove="handlePointerMove($event)"
                    @mouseleave="clearHover()"
                    @touchstart.passive="handlePointerMove($event)"
                    @touchmove.passive="handlePointerMove($event)"
                    @touchend="clearHover()"></canvas>
                <div x-show="tooltip.visible" x-cloak dir="rtl"
                    class="payvoice-chart-tooltip text-center"
                    :style="`left: ${tooltip.x}px; top: ${tooltip.y}px;`">
                    <div class="fw-semibold" dir="ltr" x-text="tooltip.label"></div>
                    <div x-text="tooltip.valueText"></div>
                </div>
            </div>
        </div>
    </div>
@endsection
