<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class NotificationController extends Controller

{
    protected $messaging;

    public function __construct(\Kreait\Firebase\Contract\Messaging $messaging)
    {
        $this->messaging = $messaging;
    }

    public function sendTestNotification($userId)
    {
        $user = User::find($userId);
    
        if (!$user || !$user->fcm_token) {
            return response()->json(['message' => 'User not found or has no FCM token.'], 404);
        }
    
        // This is the updated, modern way to create a message
        $message = CloudMessage::withTarget('token', $user->fcm_token)
            ->withNotification(Notification::create('Hello from Laravel!', 'This is your test notification.'))
            ->withData(['key' => 'value']); // Optional: send extra data to the app
    
        try {
            $this->messaging->send($message);
            return response()->json(['message' => 'Notification sent successfully!']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to send notification: ' . $e->getMessage()], 500);
        }
    }
}


// lanaZ