<?php

namespace App\Livewire\Admin;

use App\Enums\CustomRequestStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin', ['title' => 'Dashboard'])]
class DashboardIndex extends Component
{
    public function render()
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        $monthlyOrdersCount = Order::query()
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->whereNotIn('status', [OrderStatus::Dibatalkan, OrderStatus::Kedaluwarsa])
            ->count();

        $monthlyRevenue = (int) Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $waitingDpCount = Order::query()
            ->where('status', OrderStatus::MenungguDp)
            ->count();

        $waitingFullReadyCount = Order::query()
            ->where('status', OrderStatus::MenungguPembayaran)
            ->count();

        $inProductionCount = Order::query()
            ->where('status', OrderStatus::Diproduksi)
            ->count();

        $weeklyQuotaLimit = max(1, (int) setting('weekly_preorder_quota', 20));
        $weeklyPreorderUsed = Order::query()
            ->where('type', ProductType::Preorder)
            ->whereBetween('created_at', [$weekStart, $weekEnd])
            ->whereNotIn('status', [OrderStatus::Dibatalkan, OrderStatus::Kedaluwarsa])
            ->count();

        $quotaPercentage = min(100, (int) round(($weeklyPreorderUsed / $weeklyQuotaLimit) * 100));
        $quotaRemaining = max(0, $weeklyQuotaLimit - $weeklyPreorderUsed);

        $newCustomRequestsCount = CustomRequest::query()
            ->where('status', CustomRequestStatus::Diajukan)
            ->count();

        $reviewingCustomRequestsCount = CustomRequest::query()
            ->where('status', CustomRequestStatus::Ditinjau)
            ->count();

        // Bagikan badge menu admin ketika route Request Custom sudah tersedia (F12).
        View::share('adminBadges', [
            'admin.custom-requests.index' => $newCustomRequestsCount,
        ]);

        $recentOrders = Order::query()
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'monthlyOrdersCount' => $monthlyOrdersCount,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyRevenueCompact' => $this->formatCompactRupiah($monthlyRevenue),
            'waitingDpCount' => $waitingDpCount,
            'waitingFullReadyCount' => $waitingFullReadyCount,
            'inProductionCount' => $inProductionCount,
            'weeklyQuotaLimit' => $weeklyQuotaLimit,
            'weeklyPreorderUsed' => $weeklyPreorderUsed,
            'quotaPercentage' => $quotaPercentage,
            'quotaRemaining' => $quotaRemaining,
            'newCustomRequestsCount' => $newCustomRequestsCount,
            'reviewingCustomRequestsCount' => $reviewingCustomRequestsCount,
            'recentOrders' => $recentOrders,
        ]);
    }

    /** Ringkas nominal besar di kartu statistik (mis. Rp8,45 jt) agar tidak patah di kartu sempit. */
    private function formatCompactRupiah(int $amount): string
    {
        if ($amount >= 1_000_000) {
            return 'Rp'.rtrim(rtrim(number_format($amount / 1_000_000, 2, ',', '.'), '0'), ',').' jt';
        }

        return rupiah($amount);
    }
}
