<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $bookingId;
    public $newStatus;
    public $timestampField; // e.g., 'en_route_pickup_at'
    public $timestampValue; // e.g., 2025-10-27 09:00:00

    /**
     * Create a new event instance.
     * @param \App\Models\Booking $booking The booking model that was updated
     * @param string|null $timestampField The name of the timestamp field that was just set
     */
    public function __construct(Booking $booking, ?string $timestampField = null)
    {
        $this->bookingId = $booking->id;
        $this->newStatus = $booking->status;
        
        if ($timestampField && $booking->$timestampField) {
            $this->timestampField = $timestampField;
            // Ensure it's sent in a consistent format
            $this->timestampValue = $booking->$timestampField->toIso8601String(); 
        }
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('booking.' . $this->bookingId),
        ];
    }
}