<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\Notification;

class SendAppointmentReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-appointment-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sends reminders to users for appointments scheduled for the next day.';

    /**
     * Execute the console command.
     */
    public function handle(Messaging $messaging)
    {
        $this->info('Starting to send appointment reminders...');
        Log::info('Scheduler: Running SendAppointmentReminders command.');

        // Get tomorrow's date
        $tomorrow = Carbon::tomorrow()->toDateString();

        // Find all reservations for tomorrow that are still 'current'
        $reservations = Reservation::where('date', $tomorrow)
            ->where('status', 'current')
            ->get();

        if ($reservations->isEmpty()) {
            $this->info('No appointments scheduled for tomorrow.');
            Log::info('Scheduler: No appointments found for tomorrow.');
            return;
        }

        foreach ($reservations as $reservation) {
            $customer = $reservation->user;

            if ($customer && $customer->fcm_token) {
                $notification = Notification::create(
                    'Appointment Reminder',
                    'Just a reminder that you have an appointment for ' . $reservation->service->name . ' tomorrow at ' . $reservation->time . '.'
                );

                $message = CloudMessage::withTarget('token', $customer->fcm_token)
                    ->withNotification($notification);

                try {
                    $messaging->send($message);
                    $this->info('Reminder sent to user ID: ' . $customer->id);
                    Log::info('Scheduler: Reminder sent to user ID: ' . $customer->id);
                } catch (\Exception $e) {
                    $this->error('Failed to send reminder to user ID ' . $customer->id . ': ' . $e->getMessage());
                    Log::error('Scheduler: Failed to send reminder to user ID ' . $customer->id . ': ' . $e->getMessage());
                }
            }
        }

        $this->info('Finished sending appointment reminders.');
        Log::info('Scheduler: Finished SendAppointmentReminders command.');
    }
}