<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\MenuItem;
use App\Models\PrintJob;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Backs the kitchen-printer queue: Waiter actions queue jobs here, Kitchen Staff device polls and prints them.
class PrintJobController extends Controller
{
    // Queues a new print job for an order.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|exists:Order,Order_ID',
            'job_type' => 'required|in:New Order,Add-On,Correction,Update,Reprint',
            'title' => 'required|string|max:100',
            'subtitle' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            // Validate items here so a bad one can't jam the print queue.
            'items.*.name' => 'required|string|max:100',
            'items.*.category' => 'nullable|string|max:100',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.modifiers' => 'array',
            'items.*.modifiers.*' => 'string',
            'items.*.remark' => 'nullable|string|max:255',
            'items.*.label' => 'nullable|string|max:20',
        ]);

        // Confirms the requesting Waiter owns this order.
        Order::where('Order_ID', $validated['order_id'])->where('Waiter_User_ID', Auth::id())->firstOrFail();

        $printJob = PrintJob::create([
            'Print_ID' => Ids::make('print_job_id_seq', 'PRN', 5),
            'Order_ID' => $validated['order_id'],
            'JobType' => $validated['job_type'],
            'Title' => $validated['title'],
            'Subtitle' => $validated['subtitle'] ?? null,
            'ItemsJson' => json_encode($this->withMenuCategories($validated['items'])),
            'Printed' => false,
            'CreatedAt' => now(),
        ]);

        return response()->json($this->format($printJob), 201);
    }

    // Returns all unprinted jobs, oldest first, for the Kitchen Staff device to poll.
    public function pending()
    {
        $jobs = PrintJob::with('order')->where('Printed', false)->orderBy('CreatedAt')->get();

        return response()->json($jobs->map(fn ($job) => $this->format($job)));
    }

    public function markPrinted(string $id)
    {
        $job = PrintJob::findOrFail($id);
        $job->update(['Printed' => true, 'PrintedAt' => now()]);

        return response()->json(['message' => 'Marked as printed.']);
    }

    private function format(PrintJob $job): array
    {
        $items = json_decode($job->ItemsJson, true) ?? [];
        if (collect($items)->contains(fn ($item) => empty($item['category']))) {
            $items = $this->withMenuCategories($items);
        }

        return [
            'Print_ID' => $job->Print_ID,
            'Order_ID' => $job->Order_ID,
            'JobType' => $job->JobType,
            'Title' => $job->Title,
            'Subtitle' => $job->Subtitle,
            // The remark for the whole order. Tickets with only the changes do not repeat it.
            'Remark' => in_array($job->JobType, ['New Order', 'Reprint']) ? $job->order?->SpecialRemark : null,
            'Items' => $items,
        ];
    }

    private function withMenuCategories(array $items): array
    {
        $names = array_values(array_unique(array_column($items, 'name')));
        $menuItems = MenuItem::with('category')->whereIn('ItemName', $names)->get();
        $byName = $menuItems->keyBy(fn ($item) => mb_strtolower($item->ItemName));

        return array_map(function ($item) use ($byName) {
            $menuItem = $byName->get(mb_strtolower($item['name']));
            if ($menuItem) {
                $item['category'] = $menuItem->category->CategoryName ?? null;
            }
            return $item;
        }, $items);
    }
}
