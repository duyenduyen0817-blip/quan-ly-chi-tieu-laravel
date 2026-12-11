<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WalletController extends Controller
{
    // Hien thi danh sach vi
    public function index()
    {
        $wallets = Wallet::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        $totalBalance = $wallets->sum('balance');

        return view('wallets.index', compact(
            'wallets',
            'totalBalance'
        ));
    }

    // Them vi moi
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:cash,bank,e_wallet,other',
            'balance' => 'required|numeric|min:0',
        ]);

        $data['user_id'] = Auth::id();

        $wallet = Wallet::create($data);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $wallet,
                'id' => $wallet->id,
                'name' => $wallet->name,
                'message' => 'Them vi thanh cong!',
            ], 201);
        }

        return redirect()->back()
            ->with('success', 'Them vi thanh cong!');
    }

    // Cap nhat thong tin vi
    public function update(Request $request, $id)
    {
        $wallet = Wallet::where('user_id', Auth::id())
            ->findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:cash,bank,e_wallet,other',
        ]);

        $wallet->update($data);

        return redirect()->back()
            ->with('success', 'Cap nhat vi thanh cong!');
    }

    // Xoa vi neu chua co giao dich
    public function destroy($id)
    {
        $wallet = Wallet::where('user_id', Auth::id())
            ->findOrFail($id);

        if ($wallet->transactions()->exists()
            || $wallet->receivedTransfers()->exists()) {
            return redirect()->back()
                ->with('error', 'Vi da co giao dich, khong the xoa!');
        }

        $wallet->delete();

        return redirect()->back()
            ->with('success', 'Xoa vi thanh cong!');
    }
}
