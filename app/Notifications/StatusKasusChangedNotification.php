<?php

namespace App\Notifications;

use App\Models\Laporan;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StatusKasusChangedNotification extends Notification
{
    public function __construct(
        public readonly Laporan $laporan,
        public readonly string $judul,
        public readonly string $pesan,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Komdis POLBAN] {$this->judul}")
            ->line($this->pesan)
            ->line("Nomor Laporan: {$this->laporan->nomor_laporan}")
            ->line("Status Saat Ini: {$this->laporan->status->label()}")
            ->action('Buka Portal Internal', url('/dashboard'));
    }
}
