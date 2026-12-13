<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationRequested extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing(['book', 'student']);

        return (new MailMessage)
            ->subject('Reservation received: '.$reservation->res_no.' — Keats Library')
            ->greeting('Hello, '.$reservation->student->firstname.'!')
            ->line('Your request to borrow "'.$reservation->book->name.'" has been received.')
            ->line('Reservation no.: '.$reservation->res_no)
            ->line('Pickup slot: '.$reservation->pickup_label)
            ->line('Loan length: '.$reservation->loan_length_label)
            ->line('Please present your claim slip at the library desk to collect the book. The hold expires on '.$reservation->expires_at->format('M d, Y h:i A').'.')
            ->action('View your claim slip', route('student.reservation.slip', $reservation->id))
            ->line('Thank you for using Keats Library Collection.');
    }
}
