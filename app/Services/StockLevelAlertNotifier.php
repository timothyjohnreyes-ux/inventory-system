<?php

namespace App\Services;

use App\Mail\StockLevelAlertMail;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class StockLevelAlertNotifier
{
    public function notifyIfStatusWorsened(
        Product $product,
        ?int $previousQuantity = null,
        ?int $previousReorderLevel = null
    ): void {
        if (! $product->is_active) {
            return;
        }

        $previousStatus = $previousQuantity === null
            ? 'in_stock'
            : $this->statusFor($previousQuantity, $previousReorderLevel ?? (int) $product->reorder_level);
        $currentStatus = $this->statusFor((int) $product->quantity, (int) $product->reorder_level);
        $severity = ['in_stock' => 0, 'low_stock' => 1, 'out_of_stock' => 2];

        if ($severity[$currentStatus] <= $severity[$previousStatus]) {
            return;
        }

        $admins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->get(['id', 'email']);

        foreach ($admins as $admin) {
            try {
                Mail::to($admin->email)->queue(new StockLevelAlertMail(
                    $product->name,
                    $product->sku,
                    (int) $product->quantity,
                    (int) $product->reorder_level,
                    $currentStatus
                ));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function statusFor(int $quantity, int $reorderLevel): string
    {
        if ($quantity <= 0) {
            return 'out_of_stock';
        }

        return $quantity <= $reorderLevel ? 'low_stock' : 'in_stock';
    }
}
