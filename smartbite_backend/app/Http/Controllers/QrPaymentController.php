<?php

namespace App\Http\Controllers;

use App\Models\QrPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Manages the QR code that customers scan to pay.
class QrPaymentController extends Controller
{
    // Shows the QR Payment page to the manager.
    public function show()
    {
        $qrPayment = QrPayment::first();

        return view('QrCode.QrCode', compact('qrPayment'));
    }

    // Saves the uploaded QR image. There is only one, so a new image replaces the old one.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'qr_image' => 'required|image|max:5120',
        ]);

        // Stored without a host so it loads from any address, including phones.
        $path = $request->file('qr_image')->store('qr-codes', 'public');
        $url = '/storage/'.$path;

        $qrPayment = QrPayment::first();
        if ($qrPayment) {
            $qrPayment->update(['QRImage' => $url, 'Manager_User_ID' => Auth::id()]);
        } else {
            QrPayment::create(['QR_ID' => 'QR0001', 'Manager_User_ID' => Auth::id(), 'QRImage' => $url]);
        }

        return redirect('/qr-payment')->with('success', 'QR Code saved successfully!');
    }

    /**
     * API: Waiter reads the current QR image to display during QR Pay checkout.
     */
    public function apiShow()
    {
        $qrPayment = QrPayment::first();

        return response()->json(['QRImage' => $qrPayment->QRImage ?? null]);
    }
}
