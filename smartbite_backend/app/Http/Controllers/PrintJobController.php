<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PrintJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.modifiers' => 'array',
            'items.*.modifiers.*' => 'string',
            'items.*.remark' => 'nullable|string|max:255',
            'items.*.label' => 'nullable|string|max:20',
        ]);

        // Confirms the requesting Waiter owns this order.
        Order::where('Order_ID', $validated['order_id'])->where('Waiter_User_ID', Auth::id())->firstOrFail();

        $printJob = PrintJob::create([
            'Print_ID' => $this->nextPrintJobId(),
            'Order_ID' => $validated['order_id'],
            'JobType' => $validated['job_type'],
            'Title' => $validated['title'],
            'Subtitle' => $validated['subtitle'] ?? null,
            'ItemsJson' => json_encode($validated['items']),
            'Printed' => false,
            'CreatedAt' => now(),
        ]);

        return response()->json($this->format($printJob), 201);
    }

    // Returns all unprinted jobs, oldest first, for the Kitchen Staff device to poll.
    public function pending()
    {
        $jobs = PrintJob::where('Printed', false)->orderBy('CreatedAt')->get();

        return response()->json($jobs->map(fn ($job) => $this->format($job)));
    }

    public function markPrinted(string $id)
    {
        $job = PrintJob::findOrFail($id);
        $job->update(['Printed' => true, 'PrintedAt' => now()]);

        return response()->json(['message' => 'Marked as printed.']);
    }

    private function nextPrintJobId(): string
    {
        $number = DB::table('PrintJob')
            ->whereRaw('"Print_ID" ~ ?', ['^PRN[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("Print_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'PRN' . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    private function format(PrintJob $job): array
    {
        return [
            'Print_ID' => $job->Print_ID,
            'Order_ID' => $job->Order_ID,
            'JobType' => $job->JobType,
            'Title' => $job->Title,
            'Subtitle' => $job->Subtitle,
            'Items' => json_decode($job->ItemsJson, true),
        ];
    }
}
