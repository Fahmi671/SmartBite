<?php

namespace App\Http\Controllers;

use App\Models\QrPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class QrPaymentController extends Controller
{
    public function show()
    {
        $qrPayment = QrPayment::first();

        return view('QrCode.QrCode', compact('qrPayment'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'qr_image' => 'required|image|max:5120',
        ]);

        // QRImage stores a URL to the file, not raw binary.
        $path = $request->file('qr_image')->store('qr-codes', 'public');
        $url = Storage::url($path);

        $qrPayment = QrPayment::first();
        if ($qrPayment) {
            $qrPayment->update(['QRImage' => $url, 'Manager_User_ID' => Auth::id()]);
        } else {
            QrPayment::create(['QR_ID' => 'QR0001', 'Manager_User_ID' => Auth::id(), 'QRImage' => $url]);
        }

        return redirect('/qrimage')->with('success', 'QR Code saved successfully!');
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
