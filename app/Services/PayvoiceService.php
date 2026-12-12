<?php

namespace App\Services;

use App\Data\Payvoice\PayvoiceChartData;
use App\Http\Resources\Payvoice\PayvoiceCollection;
use App\Models\Payvoice;
use App\Support\WebResponse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class PayvoiceService
{
    public static function new()
    {
        return app(self::class);
    }

    protected function getPayvoiceQuery(int $blogId)
    {
        return Payvoice::query()->where('blog_id', $blogId);
    }

    public function getLatestPayvoices(int $blogId, ?int $page = null, ?int $perPage = 30)
    {
        $payvoices = $this->getPayvoiceQuery($blogId)->latest()->page($page, $perPage);

        return WebResponse::new()->data([
            'payvoices' => (new PayvoiceCollection($payvoices))->toArray(request()),
        ])->paginator($payvoices);
    }

    public function getPayvoiceChart(PayvoiceChartData $chartData): WebResponse
    {
        $days = $chartData->range->days();
        $endDate = Carbon::today()->endOfDay();
        $startDate = $endDate->copy()->subDays($days - 1)->startOfDay();

        $query = $this->getPayvoiceQuery($chartData->blog_id)
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<=', $endDate);

        if ($chartData->hide_bots) {
            $query->where(function (Builder $botQuery) {
                $botQuery->whereNull('useragent_robot')
                    ->orWhere('useragent_robot', '');
            });
        }

        if ($chartData->unique_ip) {
            $query->whereNotNull('ip')
                ->where('ip', '!=', '')
                ->selectRaw('DATE(created_at) as visit_date, COUNT(DISTINCT ip) as aggregate');
        } else {
            $query->selectRaw('DATE(created_at) as visit_date, COUNT(*) as aggregate');
        }

        $countsByDate = $query
            ->groupByRaw('DATE(created_at)')
            ->orderBy('visit_date')
            ->pluck('aggregate', 'visit_date');

        $labels = [];
        $values = [];
        $cursor = $startDate->copy();

        for ($i = 0; $i < $days; $i++) {
            $dateKey = $cursor->format('Y-m-d');
            $labels[] = $dateKey;
            $values[] = (int) ($countsByDate[$dateKey] ?? 0);
            $cursor->addDay();
        }

        return WebResponse::new()->data([
            'chart' => [
                'labels' => $labels,
                'values' => $values,
                'range_label' => $chartData->range->trans(),
                'series_label' => $chartData->unique_ip ? __('Unique IPs') : __('Visits'),
                'filters' => [
                    'range' => $chartData->range->value,
                    'hide_bots' => $chartData->hide_bots,
                    'unique_ip' => $chartData->unique_ip,
                ],
            ],
        ]);
    }

    public function storePayvoice(int $blogId, Request $request)
    {
        $agent = new Agent([], request()->userAgent());

        Payvoice::create([
            'ip' => $request->ip() ?: null,
            'method' => $request->method() ?: null,
            'controller' => ($request->route() && $request->route()->action['controller'] ? $request->route()->action['controller'] : null),
            'useragent_device' => $agent->deviceType() ?: null,
            'useragent_browser' => $agent->browser() ?: null,
            'useragent_platform' => $agent->platform() ?: null,
            'useragent_robot' => $agent->robot() ?: null,
            'useragent' => $request->userAgent() ?: null,
            'blog_id' => $blogId,
        ]);
    }
}
