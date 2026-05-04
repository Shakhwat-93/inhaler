<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/orders', function (Request $request) {
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:80'],
        'phone' => ['required', 'string', 'regex:/^(?:\+?88)?01[3-9]\d{8}$/'],
        'address' => ['required', 'string', 'max:220'],
        'district' => ['required', 'string', 'max:40'],
        'quantity' => ['required', 'string', 'max:80'],
        'flavors' => ['required', 'array'],
        'flavors.Mint' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Grape' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Watermelon' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Peach' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.Lemon' => ['nullable', 'integer', 'min:0', 'max:3'],
        'flavors.RedBull' => ['nullable', 'integer', 'min:0', 'max:3'],
    ], [
        'phone.regex' => 'একটি সঠিক বাংলাদেশি মোবাইল নম্বর দিন।',
    ]);

    $flavors = collect($validated['flavors'])
        ->map(fn ($quantity) => (int) $quantity)
        ->filter(fn ($quantity) => $quantity > 0);

    if ($flavors->sum() < 1 || $flavors->sum() > 3) {
        return back()
            ->withErrors(['flavors' => 'কমপক্ষে ১টি এবং সর্বোচ্চ ৩টি ফ্লেভার নির্বাচন করুন।'])
            ->withInput();
    }

    $order = [
        ...$validated,
        'flavors' => $flavors->all(),
        'total_units' => $flavors->sum(),
        'created_at' => now()->toDateTimeString(),
        'ip' => $request->ip(),
    ];

    $path = storage_path('app/orders.jsonl');
    file_put_contents($path, json_encode($order, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

    return back()->with('success', 'আপনার অর্ডার রিকোয়েস্ট গ্রহণ করা হয়েছে। আমাদের টিম দ্রুত কল করে কনফার্ম করবে।');
})->name('orders.store');
