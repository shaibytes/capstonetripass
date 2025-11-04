<?php

namespace App\Notifications;

use App\Models\InspectionSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Broadcasting\PrivateChannel;

class InspectorAssignmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public InspectionSchedule $schedule, // Pass the whole schedule model
        public string $title,
        public string $message
    ) {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Store in DB and broadcast in real-time
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification for the database.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            // Link to the specific inspection form for the inspector
            'url' => route('inspector.inspection.show', $this->schedule->id),
            'schedule_id' => $this->schedule->id, // Store schedule ID for context
            'driver_name' => $this->schedule->driver->first_name . ' ' . $this->schedule->driver->last_name,
            'scheduled_at' => $this->schedule->scheduled_at->toIso8601String(),
            'place' => $this->schedule->place,
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        // Data for real-time toast/popup
        return new BroadcastMessage([
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('inspector.inspection.show', $this->schedule->id),
            'icon' => 'fa-calendar-check', // Specific icon for assignments
        ]);
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Use the notifiable (User model) to get the associated Inspector ID
        return [
            new PrivateChannel('inspector.' . $this->notifiable->inspector->id),
        ];
    }

    /**
     * Define the event name for the broadcast.
     */
    public function broadcastAs(): string
    {
        return 'inspector.notification'; // Specific event name for frontend
    }
}