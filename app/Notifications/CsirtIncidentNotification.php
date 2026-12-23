<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramMessage;

class CsirtIncidentNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $severity = 'warning', // critical, warning, info
        public ?string $url = null
    ) {}

    public function via($notifiable): array
    {
        if (empty(config('services.telegram-bot-api.token')) || empty(config('services.telegram-bot-api.chat_id'))) {
            return [];
        }

        return ['telegram'];
    }

    public function toTelegram($notifiable): TelegramMessage
    {
        $emoji = match ($this->severity) {
            'critical' => '🚨',
            'warning' => '⚠️',
            'success' => '✅',
            default => 'ℹ️',
        };

        $witaTime = now()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA';
        $appName = config('app.name', 'WebMon Sinjai');

        $safeTitle = e($this->title);
        $safeMessage = e($this->message);
        $safeAppName = e($appName);

        $content = "{$emoji} <b>{$safeTitle}</b>\n\n";
        $content .= "{$safeMessage}\n\n";
        $content .= "🏛️ <b>{$safeAppName}</b>\n";
        $content .= "<i>🕒 {$witaTime}</i>";

        $telegramMessage = TelegramMessage::create()
            ->to(config('services.telegram-bot-api.chat_id'))
            ->options(['parse_mode' => 'HTML'])
            ->content($content);

        if ($this->url && filter_var($this->url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $this->url) === 1) {
            $telegramMessage->button('Kunjungi Website', $this->url);
        }

        return $telegramMessage;
    }
}
