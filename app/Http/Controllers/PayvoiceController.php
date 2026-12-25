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

        $paginator = $response->getPaginator(route('payvoices.index'), 'payvoices');

        return view('payvoice.index', [
            'payvoices' => $response->getData('payvoices'),
            'paginator' => $paginator,
        ]);
    }

    public function chart(Request $request)
    {
        $chartData = PayvoiceChartData::fromQuery($this->blogId(), $request->query());
        $chartResponse = $this->payvoiceService->getPayvoiceChart($chartData);

        return view('payvoice.chart', [
            'chart' => $chartResponse->getData('chart'),
        ]);
    }
}
