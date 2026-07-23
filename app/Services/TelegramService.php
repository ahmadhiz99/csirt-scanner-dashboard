<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    protected $client;
    protected $botToken;
    protected $chatId;

    public function __construct(string $botToken, string $chatId)
    {
        $this->botToken = $botToken;
        $this->chatId = $chatId;
        $this->client = new Client([
            'base_uri' => "https://api.telegram.org/bot{$botToken}/",
            'timeout' => 15,
        ]);
    }

    public function sendMessage(string $text)
    {
        try {
            $this->client->post('sendMessage', [
                'json' => [
                    'chat_id' => $this->chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]
            ]);
            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Gagal kirim notifikasi Telegram: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}