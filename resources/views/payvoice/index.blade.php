@extends('layouts.app')

@section('header', __('Payvoices'))

@section('content')
    <form action="{{ route('payvoices.index') }}" method="GET" class="row row-cols-lg-auto g-3 align-items-center mb-3">
        @if ((int) request('page') > 1)
            <input type="hidden" name="page" value="{{ (int) request('page') }}">
        @endif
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

    {{ $paginator->links() }}
    <div class="row">
        <div class="col-md-12 table-responsive">
            <table class="table table-striped table-hover table-bordered align-middle rounded-3 text-center">
                <thead class="table-dark">
                    <tr>
                        <th scope="col">IP</th>
                        <th scope="col">Device</th>
                        <th scope="col">Platform</th>
                        <th scope="col">Browser</th>
                        <th scope="col">Robot</th>
                        <th scope="col">Created At</th>
                        <th scope="col">User Agent</th>
                    </tr>
                </thead>
                <tbody dir="ltr">
                    @forelse ($payvoices as $payvoice)
                        <tr dir="ltr">
                            <td scope="col">{{ $payvoice['ip'] }}</td>
                            <td scope="col">
                                @if ($src = $payvoice['useragent_device']['icon'])
                                    <img class="max-height-24-px" src="{{ $src }}">
                                    <br>
                                @endif
                                <p class="m-0">{{ $payvoice['useragent_device']['text'] }}</p>
                            </td>
                            <td scope="col">
                                @if ($src = $payvoice['useragent_platform']['icon'])
                                    <img class="max-height-24-px" src="{{ $src }}">
                                    <br>
                                @endif
                                <p class="m-0">{{ $payvoice['useragent_platform']['text'] }}</p>
                            </td>
                            <td scope="col">
                                @if ($src = $payvoice['useragent_browser']['icon'])
                                    <img class="max-height-24-px" src="{{ $src }}">
                                    <br>
                                @endif
                                <p class="m-0">{{ $payvoice['useragent_browser']['text'] }}</p>
                            </td>
                            <td scope="col">
                                @if ($src = $payvoice['useragent_robot']['icon'])
                                    <img class="max-height-24-px" src="{{ $src }}">
                                    <br>
                                @endif
                                <p class="m-0">{{ $payvoice['useragent_robot']['text'] }}</p>
                            </td>
                            <td scope="col">{{ $payvoice['created_at']['fa'] }}</td>
                            <td scope="col" class="font-monospace-small">{{ $payvoice['useragent'] }}</td>
                        </tr>
                    @empty
                        <tr class="table-warning">
                            <td colspan="99">
                                @lang('Not Found')
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
