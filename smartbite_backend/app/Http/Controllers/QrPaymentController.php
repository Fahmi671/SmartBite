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
        $request->validate([
            'qr_image' => 'required|image|max:5120',
        ]);

        // The picture itself is kept in the database as text, so it is not lost when the server restarts.
        $file = $request->file('qr_image');
        QrPayment::updateOrCreate(['QR_ID' => 'QR0001'], [
            'Manager_User_ID' => Auth::id(),
            'QRImage' => 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get()),
        ]);

        return redirect('/qr-payment')->with('success', 'QR Code saved successfully!');
    }

    /**
     * API: Waiter reads the address of the current QR image to display during QR Pay checkout.
     * The address changes with every new picture, so a phone never shows an old one.
     */
    public function apiShow()
    {
        // The database works out this short code itself, so the whole picture is not sent just for its address.
        $version = QrPayment::selectRaw('md5("QRImage") as version')->value('version');

        return response()->json(['QRImage' => $version ? '/api/qr-image?v='.$version : null]);
    }

    // API: the picture itself. It needs no login, because every customer may scan it.
    public function image()
    {
        $image = QrPayment::value('QRImage') ?? abort(404);
        [$type, $data] = explode(';base64,', substr($image, strlen('data:')), 2);

        return response(base64_decode($data), 200, ['Content-Type' => $type]);
    }
}
