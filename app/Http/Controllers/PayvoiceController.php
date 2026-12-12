<?php

namespace App\Http\Controllers;

use App\Data\Payvoice\PayvoiceChartData;
use App\Services\PayvoiceService;
use Illuminate\Http\Request;

class PayvoiceController extends Controller
{
    public function __construct(
        protected PayvoiceService $payvoiceService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $blogId = $this->blogId();

        $response = $this->payvoiceService->getLatestPayvoices(
            $blogId,
            $request->get('page')
        );

        $chartData = PayvoiceChartData::fromQuery($blogId, $request->query());
        $chartResponse = $this->payvoiceService->getPayvoiceChart($chartData);

        $paginator = $response->getPaginator(route('payvoices.index'), 'payvoices');
        $paginator?->appends($request->only(['range', 'hide_bots', 'unique_ip']));

        return view('payvoice.index', [
            'payvoices' => $response->getData('payvoices'),
            'paginator' => $paginator,
            'chart' => $chartResponse->getData('chart'),
        ]);
    }
}
