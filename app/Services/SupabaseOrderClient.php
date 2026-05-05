<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseOrderClient
{
    public function create(array $order): array
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $anonKey = (string) config('services.supabase.anon_key');
        $table = trim((string) config('services.supabase.orders_table', 'orders'), '/');

        if ($url === '' || $anonKey === '' || $table === '') {
            throw new RuntimeException('Supabase order sync is not configured.');
        }

        $response = Http::timeout(8)
            ->withOptions([
                'verify' => (bool) config('services.supabase.verify_ssl', true),
            ])
            ->retry(2, 250, throw: false)
            ->withHeaders([
                'apikey' => $anonKey,
                'Authorization' => "Bearer {$anonKey}",
                'Prefer' => 'return=representation',
            ])
            ->acceptJson()
            ->asJson()
            ->post("{$url}/rest/v1/{$table}", $this->payload($order));

        if ($response->failed()) {
            throw new RequestException($response);
        }

        return $response->json()[0] ?? [];
    }

    private function payload(array $order): array
    {
        $totalUnits = (int) $order['total_units'];
        $productSubtotal = (int) $order['product_subtotal'];
        $unitPrice = max(1, (int) round($productSubtotal / max(1, $totalUnits)));
        $productName = 'NikoStop Natural Quit Smoking Inhaler';

        $payload = [
            'id' => $order['external_order_id'],
            'customer_name' => $order['name'],
            'phone' => $order['phone'],
            'address' => $order['address'],
            'product_name' => $productName,
            'quantity' => $totalUnits,
            'source' => 'Website',
            'status' => 'Pending',
            'amount' => (int) $order['total'],
            'items' => $totalUnits,
            'payment_status' => 'Unpaid',
            'shipping_zone' => $this->shippingZoneLabel($order['shipping_zone'], (int) $order['shipping_cost']),
            'ordered_items' => collect($order['flavors'])
                ->map(fn (int $quantity, string $flavor) => [
                    'name' => "{$productName} - {$flavor}",
                    'image' => 'assets/nikostop-variants.jpg',
                    'price' => $unitPrice,
                    'quantity' => $quantity,
                ])
                ->values()
                ->all(),
            'traffic_source' => 'Landing Page',
            'notes' => sprintf(
                'Package: %s | District: %s | Product subtotal: %s | Shipping: %s',
                $order['quantity'],
                $order['district'],
                $order['product_subtotal'],
                $order['shipping_cost'],
            ),
        ];

        $ipAddress = $this->publicIpAddress($order['ip'] ?? null);

        if ($ipAddress !== null) {
            $payload['ip_address'] = $ipAddress;
        }

        return $payload;
    }

    private function shippingZoneLabel(string $zone, int $cost): string
    {
        return match ($zone) {
            'Inside dhaka' => "ঢাকার মধ্যে ডেলিভারি চার্জ (৳{$cost})",
            'Outside dhaka' => "ঢাকার বাইরে ডেলিভারি চার্জ (৳{$cost})",
            default => "{$zone} (৳{$cost})",
        };
    }

    private function publicIpAddress(?string $ipAddress): ?string
    {
        if ($ipAddress === null) {
            return null;
        }

        return filter_var(
            $ipAddress,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) ?: null;
    }
}
