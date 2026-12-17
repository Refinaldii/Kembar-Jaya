<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class SalesChartWidget extends ChartWidget
{
    protected ?string $heading = 'Grafik Penjualan';

    protected ?string $description = 'Total penjualan dari pesanan yang sudah dibayar, dikirim, atau selesai.';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected string $color = 'success';

    public ?string $filter = '30';

    protected function getFilters(): ?array
    {
        return [
            '7' => '7 Hari Terakhir',
            '30' => '30 Hari Terakhir',
            '365' => '12 Bulan Terakhir',
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $isMonthly = $this->filter === '365';
        $steps = $isMonthly ? 12 : ($this->filter === '7' ? 7 : 30);
        $start = $isMonthly
            ? Carbon::now()->startOfMonth()->subMonths($steps - 1)
            : Carbon::today()->subDays($steps - 1);
        $keyFormat = $isMonthly ? 'Y-m' : 'Y-m-d';
        $labelFormat = $isMonthly ? 'M Y' : 'd M';

        $buckets = [];
        $labels = [];
        for ($i = 0; $i < $steps; $i++) {
            $cursor = $isMonthly ? $start->copy()->addMonths($i) : $start->copy()->addDays($i);
            $key = $cursor->format($keyFormat);
            $buckets[$key] = 0.0;
            $labels[$key] = $isMonthly ? $cursor->translatedFormat($labelFormat) : $cursor->format($labelFormat);
        }

        $orders = Order::query()
            ->whereIn('status', ['paid', 'shipped', 'completed'])
            ->where('created_at', '>=', $start)
            ->get(['total_amount', 'created_at']);

        foreach ($orders as $order) {
            $key = $order->created_at?->format($keyFormat);
            if ($key && array_key_exists($key, $buckets)) {
                $buckets[$key] += (float) $order->total_amount;
            }
        }

        return [
            'datasets' => [[
                'label' => 'Penjualan (Rp)',
                'data' => array_values($buckets),
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => array_values($labels),
        ];
    }
}
