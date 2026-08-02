<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use App\Models\Payout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayoutController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isDoctor(), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:500'],
            'method' => ['required', Rule::in(['bkash', 'nagad', 'bank'])],
            'account_reference' => ['required', 'string', 'max:100'],
        ]);

        $earned = (float) LedgerEntry::where('user_id', $request->user()->id)->where('type', 'doctor_earning')->sum('amount');
        $reserved = (float) Payout::where('doctor_id', $request->user()->id)->whereIn('status', ['pending', 'paid'])->sum('amount');

        if ((float) $data['amount'] > $earned - $reserved) {
            return back()->withErrors(['amount' => 'The requested amount is more than your available balance.']);
        }

        Payout::create($data + ['doctor_id' => $request->user()->id, 'currency' => 'BDT', 'status' => 'pending']);

        return back()->with('success', 'Payout request submitted for admin review.');
    }
}
