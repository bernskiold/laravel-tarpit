<?php

namespace Bernskiold\LaravelTarpit\Notifications;

use Bernskiold\LaravelTarpit\CaughtAgent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AgentCaughtNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly CaughtAgent $agent,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('['.config('app.name').'] The tarpit caught a probable AI agent')
            ->greeting('The tarpit caught a probable AI agent')
            ->line($this->agent->trap->description())
            ->line('IP address: '.$this->code($this->agent->ip))
            ->line('Request: '.$this->code($this->agent->method.' '.$this->agent->url))
            ->line('User agent: '.$this->code($this->agent->userAgent ?: 'none'))
            ->line('Time: '.$this->agent->caughtAt->toDayDateTimeString().' ('.$this->agent->caughtAt->tzName.')')
            ->line('The package did not block the IP address.');
    }

    /**
     * The agent controls the value. As code, it cannot become a link.
     */
    private function code(string $value): string
    {
        return '`'.str_replace('`', "'", $value).'`';
    }
}
