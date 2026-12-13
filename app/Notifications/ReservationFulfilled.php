<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationFulfilled extends Notification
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
        $reservation = $this->reservation->loadMissing(['book', 'student', 'transaction']);
        $transaction = $reservation->transaction;

        $message = (new MailMessage)
            ->subject('Checked out: '.$reservation->book->name.' — Keats Library')
            ->greeting('Hello, '.$reservation->student->firstname.'!')
            ->line('Your reservation has been verified at the desk and the book is now checked out to you.')
            ->line('Book: '.$reservation->book->name.' by '.$reservation->book->author)
            ->line('Transaction no.: '.($transaction->txn_no ?? '—'))
            ->line('Due date: '.($transaction?->due_date?->format('M d, Y') ?? '—'));

        if ($transaction) {
            $message->line('Overdue loans are charged ₱'.number_format(\App\Models\Transaction::FINE_PER_DAY, 2).' per day.')
                ->action('View your checkout receipt', route('student.reservation.receipt', $reservation->id));
        }

        return $message->line('Thank you for using Keats Library Collection.');
    }
}
