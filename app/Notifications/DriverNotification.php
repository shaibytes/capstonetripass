<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Broadcasting\PrivateChannel;

class DriverNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     * Use named arguments for flexibility.
     */
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null, // URL is optional
        public string $icon = 'fa-bell', // Default icon
        public ?array $additionalData = [] // For extra context if needed
    ) {
        //
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation for the database.
     */
    public function toDatabase(object $notifiable): array
    {
        return array_merge([
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'icon' => $this->icon,
        ], $this->additionalData); // Merge additional data
    }

    /**
     * Get the broadcastable representation.
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        // Only essential data for toast/popup
        return new BroadcastMessage([
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'icon' => $this->icon,
        ]);
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        // Use the notifiable (User model) to get the associated Driver ID
        // Ensure the user being notified *has* a driver relationship
        if ($this->notifiable->driver) {
            return [
                new PrivateChannel('driver.' . $this->notifiable->driver->id),
            ];
        }
        // If for some reason the user isn't a driver, don't broadcast
        return [];
    }

    /**
     * Define the event name for the broadcast.
     */
    public function broadcastAs(): string
    {
        return 'driver.notification'; // Specific event name for frontend
    }
}