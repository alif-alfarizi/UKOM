<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ShippingService;
use Illuminate\Http\Request;

class ShippingApiController extends Controller
{
    public function __construct(
        private ShippingService $shippingService
    ) {}

    public function rates()
    {
        return response()->json($this->shippingService->getActiveRates());
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'courier'     => 'required|string',
            'service'     => 'nullable|string',
            'weight_gram' => 'nullable|integer|min:1',
        ]);

        $service = $validated['service'] ?? 'Regular';
        $weight = (int) ($validated['weight_gram'] ?? 1000);

        $result = $this->shippingService->calculate($validated['courier'], $service, $weight);

        return response()->json($result);
    }
}
