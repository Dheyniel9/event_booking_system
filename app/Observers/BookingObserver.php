<?php

namespace App\Observers;

use App\Models\Booking;
use App\Notifications\BookingConfirmedNotification;

class BookingObserver
{
    public function updated(Booking $booking): void
    {
        if ($this->bookingWasConfirmed($booking)) {
            $this->notifyCustomer($booking);
        }
    }

    private function bookingWasConfirmed(Booking $booking): bool
    {
        return $booking->isDirty('status')
            && $booking->status === 'confirmed'
            && $booking->getOriginal('status') !== 'confirmed';
    }

    private function notifyCustomer(Booking $booking): void
    {
        $booking->load('user');
        $booking->user->notify(new BookingConfirmedNotification($booking));
    }
}
