<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Log;

//lanaZ
class PaymentController extends Controller
{
    public function depositToWallet(Request $request)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);
    
        $user = $request->user();
        $amountInCents = $data['amount'] * 100;
    
        // We add the user_id AND amount to the success URL for our demo mock
        $successUrl = route('wallet.deposit.success') . '?user_id=' . $user->id . '&amount=' . $data['amount'];
    
        $checkoutSession = $user->checkout([], [
            'mode' => 'payment',
            'success_url' => $successUrl,
            'cancel_url' => 'http://localhost:3000/cancel',
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Wallet Top-up',
                        ],
                        'unit_amount' => $amountInCents,
                    ],
                    'quantity' => 1,
                ],
            ],
        ]);
    
        return response()->json(['url' => $checkoutSession->url]);
    }
        public function createCheckoutSession(Request $request)
    {
        $user = $request->user();

        // The checkout method takes two arrays. The first is for existing products,
        // which we leave empty. The second is for options, where we build the payment.
        $checkoutSession = $user->checkout([], [
            'mode' => 'payment',
            'success_url' => route('success'), // Use the new named route
            'cancel_url' => route('cancel'),   // Use the new named route
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Beauty Service Payment',
                        ],
                        'unit_amount' => 5000, // 5000 cents = $50.00
                    ],
                    'quantity' => 1,
                ],
            ],
        ]);

        return response()->json(['url' => $checkoutSession->url]);
    }

    // handling the succes response form Stripe + updating the wallet for the user 
    // does not rely on the logged-in user ( takes the id from stripe by itself)
    public function handleDepositSuccess(Request $request)
    {
        $userId = $request->get('user_id');
        $amount = $request->get('amount'); // <-- Get the dynamic amount from the URL
    
        if (!$userId || !$amount) {
            return '<h1>Error</h1><p>Required information is missing.</p>';
        }
    
        $user = User::find($userId);
    
        if (!$user) {
            return '<h1>Error</h1><p>User not found.</p>';
        }
    
        // This is our "mock". We trust the amount from the URL because this is a demo.
        $user->wallet += $amount;
        $user->save();
    
        Log::info('DEMO: User ' . $user->id . ' successfully deposited ' . $amount . ' to their wallet.');
    
        // Return a success message with the new, correct balance.
        return '<h1>Payment Successful!</h1><p>Your new wallet balance is: $' . number_format($user->wallet, 2) . '</p>';
    }
}

// lanaZ