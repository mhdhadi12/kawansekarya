<?php

namespace App\Http\Controllers;

use App\Models\Checkout;
use App\Models\Event;
use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Transaction;

// CheckoutController adalah controller untuk mengelola proses checkout
class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        // Validasi data input
        $request->validate([
            'event_id' => 'required|exists:events,id', //validasi event id harus ada dan harus ada di tabel events
        ]);
        $event = Event::where('id', $request->event_id)->firstOrFail(); //ambil event berdasarkan id
        // Ambil pelanggan yang sedang login
        $pelanggan = Auth::guard('pelanggan')->user();
        if (!$pelanggan) {
            return redirect()->back()->with('error', 'Anda harus login sebagai pelanggan untuk melakukan checkout.');
        }
        $jumlahPesertaPaid = Checkout::where('event_id', $event->id)
            ->where('status', 'paid') // Hanya yang sudah dibayar
            ->count();

        if ($jumlahPesertaPaid >= $event->kapasitas) {
            //jika jumlah peserta yang sudah dibayar lebih dari atau sama dengan kapasitas event, maka peserta tidak dapat mendaftar dan akan diarahkan ke halaman error
            return redirect()->back()->with('error', 'Pendaftaran event gagal! Kapasitas event sudah penuh.');
        }

        // Simpan data checkout
        $checkout = Checkout::create([
            'id' => 'EVENT-' . Str::uuid(), //generate id checkout berdasarkan uuid
            'pelanggan_id' => $pelanggan->id, //simpan pelanggan id
            'event_id' => $request->event_id, //simpan event id
            'total' => $event->harga, //simpan total harga event
            'status' => 'pending', // Default status pending
        ]); //simpan data checkout

        // Set your Merchant Server Key
        Config::$serverKey = config('midtrans.serverKey'); //set server key midtrans
        // Set to Development/Sandbox Environment (default). Set to true for Production Environment (accept real transaction).
        Config::$isProduction = false; //set production environment ke false
        // Set sanitization on (default)
        Config::$isSanitized = true; //set sanitization on
        // Set 3DS transaction for credit card to true
        Config::$is3ds = true; //set 3ds transaction for credit card to true

        // Buat parameter transaksi untuk Midtrans
        $params = [
            //buat parameter transaksi untuk Midtrans
            'transaction_details' => [
                'order_id' => $checkout->id, //simpan id checkout
                'gross_amount' => $event->harga, //simpan total harga event
            ],
            'customer_details' => [
                'first_name' => $pelanggan->nama, //simpan nama pelanggan
                'email' => $pelanggan->email, //simpan email pelanggan
            ],
            'item_details' => [
                [
                    'id' => 'event-' . $event->id, //simpan id event
                    'price' => $event->harga, //simpan harga event
                    'quantity' => 1,
                    'name' => $event->nama, //simpan nama event
                ],
            ],
        ]; //simpan parameter transaksi untuk Midtrans

        $snapToken = \Midtrans\Snap::getSnapToken($params); //generate snap token
        $checkout->snap_token = $snapToken; //simpan snap token
        $checkout->save(); //simpan data checkout
        return redirect()
            ->route('checkout.show', $checkout->id) //arahkan ke halaman invoice checkout
            ->with('success', 'Checkout berhasil! Silakan lanjutkan pembayaran.');
    }
    // Menampilkan halaman invoice checkout
    public function show($id)
    {
        if (Auth::guard('pelanggan')->check()) { //jika user yang login adalah pelanggan
            $checkout = Checkout::where('id', $id)
                ->where('pelanggan_id', Auth::guard('pelanggan')->user()->id)
                ->firstOrFail(); //mengambil data checkout berdasarkan id
            $jumlahPesertaPaid = Checkout::where('event_id', $checkout->event->id)->where('status', 'paid')->count();
            return view('invoice-order', compact('checkout', 'jumlahPesertaPaid')); //menampilkan halaman invoice checkout dengan data checkout dan jumlah peserta yang sudah dibayar
        }
    }
    public function updateCheckout(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required',
            ]);
            $checkout = Checkout::find($id);
            $checkout->status = $request->status;
            $checkout->save();
            return redirect()->back()->with('success', 'Berhasil Update Status');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e);
        }
    }
    // Mengupdate status pembayaran
    public function updateStatus(Request $request)
    {
        $order_id = $request->query('order_id'); //ambil id checkout dari request
        $checkout = Checkout::where('id', $order_id)->first(); //ambil data checkout berdasarkan id
        if (!$checkout) {
            //jika data checkout tidak ditemukan,jika tidak ada data checkout maka ambil data reservasi berdasarkan id
            $checkout = Reservasi::where('id', $order_id)->first(); //ambil data reservasi berdasarkan id
        }
        // Konfigurasi Midtrans
        Config::$serverKey = config('midtrans.serverKey'); //set server key midtrans
        Config::$clientKey = config('midtrans.clientKey'); //set client key midtrans
        Config::$isProduction = config('midtrans.isProduction'); //set production environment ke false
        Config::$is3ds = config('midtrans.is3ds'); //set 3ds transaction for credit card to true
        Config::$isSanitized = config('midtrans.isSanitized'); //set sanitization on
        // Periksa apakah tidak login
        if (!Auth::guard('pelanggan')->check()) {
            return redirect()->route('login'); //arahkan ke halaman login
        }
        // mengambil transaksi dari midtrans berdasarkan id checkout
        try {
            // Verifikasi status transaksi menggunakan Transaction::status
            $transaction = Transaction::status($checkout->id); // Mengambil status transaksi berdasarkan ID yg ada di midtrans
            // Periksa jika $transaction adalah objek
            if (is_object($transaction)) {
                // Cek status transaksi di midtrans apakah settlement atau tidak
                if ($transaction->transaction_status == 'settlement') {
                    // Update status checkout menjadi 'paid'
                    if ($checkout instanceof Checkout) {
                        $checkout->status = 'paid';
                        $checkout->save();
                        return redirect()->route('checkout.show', ['id' => $checkout->id]);
                    } else {
                        if ($checkout->status == 'pending') {
                            $checkout->status = 'booking';
                        } elseif ($checkout->status == 'pending-paid') {
                            $checkout->status = 'paid';
                        }
                        $checkout->save();
                        return redirect()->route('reservasi.show', ['id' => $checkout->id]);
                    }
                    // Redirect ke halaman checkout untuk melihat detail pembayaran
                } elseif ($transaction->transaction_status == 'expire') {
                    $checkout->status = 'failed';
                    $checkout->save();
                    if ($checkout instanceof Checkout) {
                        return redirect()
                            ->route('checkout.show', ['id' => $checkout->id])
                            ->with('error', 'Pembayaran Kedaluwarsa');
                    } else {
                        return redirect()
                            ->route('reservasi.show', ['id' => $checkout->id])
                            ->with('error', 'Pembayaran Kedaluwarsa');
                    }
                } else {
                    if ($checkout instanceof Checkout) {
                        return redirect()
                            ->route('checkout.show', ['id' => $checkout->id])
                            ->with('error', 'Pembayaran gagal atau belum dikonfirmasi.');
                    } else {
                        return redirect()
                            ->route('reservasi.show', ['id' => $checkout->id])
                            ->with('error', 'Pembayaran gagal atau belum dikonfirmasi.');
                    }
                }
            } else {
                // Jika $transaction di midtrans tidak ditemukan, maka akan diarahkan ke halaman error
                return redirect()->back()->with('error', 'Data transaksi tidak valid.');
            }
        } catch (\Exception $e) {
            // Tangani error jika terjadi kegagalan di try
            return redirect()
                ->back()
                ->with('error', 'Terjadi kesalahan dalam verifikasi pembayaran. Error: ' . $e->getMessage());
        }
    }
    // Menangani status pembayaran gagal
    public function failedStatus(Request $request)
    {
        try {
            if (!Auth::guard('pelanggan')->check()) {
                return redirect()->route('login');
            }
            $order_id = $request->query('order_id'); //ambil id checkout dari request
            if ($checkout = Checkout::where('id', $order_id)->first()) {
                $checkout->status = 'failed';
                $checkout->save();
            } elseif ($reservasi = Reservasi::where('id', $order_id)->first()) {
                $reservasi->status = 'failed';
                $reservasi->save();
            } else {
                return redirect()
                    ->route('checkout.show', ['id' => $order_id])
                    ->with('error', 'Order tidak ditemukan.');
            }
        } catch (\Exception $e) {
            // Tangani error jika terjadi kegagalan
            return redirect()
                ->route('checkout.show', ['id' => $checkout->id])
                ->with('error', 'Terjadi kesalahan dalam verifikasi pembayaran.');
        }
    }
    // Menangani status pembayaran dibatalkan
    public function cancelStatus($id)
    {
        try {
            if ($checkout = Checkout::find($id)) {
                $checkout->status = 'cancelled';
                $checkout->save();
            } elseif ($reservasi = Reservasi::find($id)) {
                $reservasi->status = 'cancelled';
                $reservasi->save();
            } else {
                return redirect()->back()->with('error', 'Order tidak ditemukan.');
            }
            return redirect()->back()->with('success', 'Order berhasil dibatalkan');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan dalam verifikasi pembayaran.');
        }
    }
}
