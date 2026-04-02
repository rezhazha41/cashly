<?php

namespace App\Observers;

use App\Models\OrderItem;
use App\Models\RecipeItem;
use App\Models\StockMovement;

class OrderItemObserver
{
    /**
     * Handle the OrderItem "created" event.
     */
    public function created(OrderItem $orderItem): void
    {
        // Only deduct stock if order is completed/paid
        if ($orderItem->order && $orderItem->order->status === 'completed') {
            $this->deductStock($orderItem);
        }
    }

    /**
     * Handle the OrderItem "updated" event.
     */
    public function updated(OrderItem $orderItem): void
    {
        // Handle logic if an order status changes later
        if ($orderItem->order && $orderItem->order->status === 'completed' 
            && $orderItem->order->getOriginal('status') !== 'completed') {
            
            // Determine if it was already deducted? For now, we assume Orders are 'completed' directly
            // from POS, so 'created' handles it. This is a placeholder for async status updates.
        }
    }

    private function deductStock(OrderItem $orderItem)
    {
        // Get product recipe
        $recipes = RecipeItem::with('ingredient')->where('product_id', $orderItem->product_id)->get();
        
        foreach ($recipes as $recipe) {
            $ingredient = $recipe->ingredient;
            if (!$ingredient || !$ingredient->is_active) continue;
            
            // Calculate total deduction
            $qtyToDeduct = $recipe->quantity_used * $orderItem->quantity;
            
            // Deduct from current_stock
            $ingredient->current_stock -= $qtyToDeduct;
            $ingredient->save();
            
            // Log Stock Movement Ledger
            StockMovement::create([
                'ingredient_id' => $ingredient->id,
                'type' => 'sale',
                'quantity_changed' => -$qtyToDeduct,
                'balance_after' => $ingredient->current_stock,
                'reference_id' => 'order_item_' . $orderItem->id . '_ord_' . $orderItem->order->order_number,
                'notes' => 'Penjualan produk: ' . $orderItem->product_name . ' (' . $orderItem->quantity . ' px)',
                'user_id' => auth()->id() ?? null,
            ]);
        }
    }
}
