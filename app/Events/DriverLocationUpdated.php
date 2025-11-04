<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DriverLocationUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $bookingId;
    public $driverId;
    public $latitude;
    public $longitude;
    public $etaText; // e.g., "5 mins"
    public $distanceText; // e.g., "2.1 km"

    /**
     * Create a new event instance.
     */
    public function __construct($bookingId, $driverId, $latitude, $longitude, $etaText = null, $distanceText = null)
    {
        $this->bookingId = $bookingId;
        $this->driverId = $driverId;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->etaText = $etaText ?? '...';
        $this->distanceText = $distanceText ?? '...';
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        // Broadcast only on the channel for the active booking
        return [
            new PrivateChannel('booking.' . $this->bookingId),
        ];
    }
}