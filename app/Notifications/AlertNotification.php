<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AlertNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, string>  $context
     */
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $message,
        public readonly ?string $actionUrl = null,
        public readonly array $context = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subjectLine)
            ->greeting('PulseWatch alert')
            ->line($this->message);

        foreach ($this->context as $label => $value) {
            $mail->line("{$label}: {$value}");
        }

        if ($this->actionUrl) {
            $mail->action('Open PulseWatch', $this->actionUrl);
        }

        return $mail->salutation('— The PulseWatch team');
    }
}
