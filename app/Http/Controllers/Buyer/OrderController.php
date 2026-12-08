<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Jobs\KirimEmailPesanan;
use App\Models\Car;
use App\Models\Order;
use App\Models\User;
use App\Notifications\PesananBaruNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// Sisi BUYER: memesan mobil (BAB 11) dan menerima email (BAB 13)
class OrderController extends Controller
{
    // Riwayat pesanan + notifikasi milik buyer yang login
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with('car.brand')->latest()->paginate(10);
        $notifikasi = $request->user()->notifications()->latest()->take(5)->get();

        return view('buyer.orders', compact('orders', 'notifikasi'));
    }

    public function store(Request $request, Car $car)
    {
        if (! $car->isTersedia()) {
            return back()->with('error', 'Maaf, mobil ini sudah tidak tersedia.');
        }

        if ($car->orders()->where('user_id', $request->user()->id)->exists()) {
            return back()->with('error', 'Anda sudah pernah memesan mobil ini.');
        }

        // BAB 6: validasi input, BAB 11: upload file
        $data = $request->validate([
            'phone'    => 'required|string|max:20',
            'note'     => 'nullable|string|max:500',
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        // Disimpan di disk "local" (storage/app/private), bukan public,
        // karena KTP adalah data pribadi
        $data['document'] = $request->file('document')->store('ktp', 'local');


        $order = $car->orders()->create($data + ['user_id' => $request->user()->id]);

        if (! $request->user()->phone) {
            $request->user()->update(['phone' => $data['phone']]);
        }


        // BAB 13: email ke buyer lewat queue, notifikasi (email + database) ke semua admin
        KirimEmailPesanan::dispatch($order);
        Notification::send(User::where('role', 'admin')->get(), new PesananBaruNotification($order));

        return redirect()->route('buyer.orders.index')
            ->with('success', 'Pesanan berhasil dikirim! Cek email Anda untuk konfirmasi.');
    }

    // Buyer hanya boleh membatalkan pesanan miliknya yang masih Pending
    public function destroy(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status !== 'Pending') {
            return back()->with('error', 'Pesanan yang sudah diproses tidak bisa dibatalkan.');
        }

        Storage::disk('local')->delete($order->document);
        $order->delete();

        return back()->with('success', 'Pesanan dibatalkan.');
    }
}
