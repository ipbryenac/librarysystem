<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationCancelled extends Notification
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
            ->subject('Reservation cancelled: '.$reservation->res_no.' — Keats Library')
            ->greeting('Hello, '.$reservation->student->firstname.'!')
            ->line('Your reservation for "'.$reservation->book->name.'" has been cancelled by the librarian.')
            ->line('Reservation no.: '.$reservation->res_no)
            ->line('If you believe this was a mistake, please visit the library desk or submit a new request.')
            ->action('Browse the catalog', route('student.dashboard'))
            ->line('Thank you for using Keats Library Collection.');
    }
}
