<?php

use App\Services\SupabaseOrderClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/thank-you', function () {
    if (! session()->has('order_id')) {
        return redirect('/#order');
    }

    session()->keep(['order_id', 'order_total', 'supabase_synced']);

    return view('thank-you', [
        'orderId' => session('order_id'),
        'total' => session('order_total'),
    ]);
})->name('orders.thank-you');

$writeOrderBackup = function (array $order): void {
    try {
        $writeOrderBackup($order);
    } catch (\Throwable $exception) {
        Log::warning('Local order backup failed', [
            'order_id' => $order['external_order_id'] ?? null,
            'error' => $exception->getMessage(),
        ]);
    }
};

Route::post('/orders', function (Request $request) use ($writeOrderBackup) {
    $unitPrices = [
        1 => 850,
        2 => 1600,
        3 => 2400,
    ];
    $shippingCosts = [
        'Inside dhaka' => 60,
        'Outside dhaka' => 130,
    ];

    $validated = $request->validate([
        'name' => ['required', 'string', 'max:80'],
        'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/'],
        'address' => ['required', 'string', 'max:220'],
        'district' => ['required', 'string', 'max:40'],
        'quantity' => ['required', 'string', 'max:80'],
        'shipping_zone' => ['required', 'string', 'in:Inside dhaka,Outside dhaka'],
        'flavors' => ['required', 'array'],
        'flavors.Mint' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Grape' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Watermelon' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Peach' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Lemon' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.RedBull' => ['nullable', 'integer', 'min:0', 'max:3'],
    ], [
        'phone.regex' => 'সঠিক বাংলাদেশি মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)।',
        'shipping_zone.in' => 'ডেলিভারি এরিয়া নির্বাচন করুন।',
    ]);

    $flavors = collect($validated['flavors'])
        ->map(fn ($quantity) => (int) $quantity)
        ->filter(fn ($quantity) => $quantity > 0);

    if ($flavors->sum() < 1 || $flavors->sum() > 3) {
        return redirect('/#order')
            ->withErrors(['flavors' => 'কমপক্ষে ১টি এবং সর্বোচ্চ ৩টি ফ্লেভার নির্বাচন করুন।'])
            ->withInput();
    }

    $totalUnits = $flavors->sum();
    $productSubtotal = $unitPrices[$totalUnits];
    $shippingCost = $shippingCosts[$validated['shipping_zone']];

    $order = [
        ...$validated,
        'external_order_id' => 'ORD-'.strtoupper(bin2hex(random_bytes(4))),
        'flavors' => $flavors->all(),
        'total_units' => $totalUnits,
        'product_subtotal' => $productSubtotal,
        'shipping_cost' => $shippingCost,
        'total' => $productSubtotal + $shippingCost,
        'created_at' => now()->toDateTimeString(),
        'ip' => $request->ip(),
    ];

    try {
        app(SupabaseOrderClient::class)->create($order);
        $order['supabase_synced'] = true;
        $order['supabase_error'] = null;
    } catch (\Throwable $exception) {
        $order['supabase_synced'] = false;
        $order['supabase_error'] = $exception->getMessage();

        Log::warning('Supabase order sync failed', [
            'order_id' => $order['external_order_id'],
            'error' => $exception->getMessage(),
        ]);

        $path = storage_path('app/orders.jsonl');
        file_put_contents($path, json_encode($order, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

        return redirect('/#order')
            ->withInput()
            ->with('order_error', 'দুঃখিত, অর্ডারটি DB-তে সংরক্ষণ হয়নি। অনুগ্রহ করে আবার চেষ্টা করুন বা সাপোর্টে যোগাযোগ করুন।');
    }

    $writeOrderBackup($order);

    return redirect()
        ->route('orders.thank-you')
        ->with('order_id', $order['external_order_id'])
        ->with('order_total', $order['total']);
})->name('orders.store');
