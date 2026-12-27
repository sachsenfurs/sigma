<?php

namespace App\Services\PostChannels;

use App\Models\Post\Post;
use App\Models\Post\PostChannel;
use App\Models\Post\PostChannelMessage;
use Illuminate\Support\Facades\Storage;
use NotificationChannels\Telegram\Exceptions\CouldNotSendNotification;
use NotificationChannels\Telegram\Telegram;

class TelegramPostChannel implements PostChannelImplementation
{
    public function __construct(private readonly Telegram $telegram) {}

    public function send(PostChannel $channel, Post $post): void {
        if($messageId = $this->sendPost($channel, $post)) {
            $post->channels()->attach([
                [
                    'post_channel_id' => $channel->id,
                    'message_id' => $messageId,
                ]
            ]);
        }
    }

    public function sendTest(PostChannel $channel, Post $post): void {
        if($channel->test_channel_identifier) {
            $this->sendPost($channel, $post, true);
        }
    }

    public function update(PostChannelMessage $message): void {
        try {
            if($message->post->image) {
                $this->telegram->editMessageCaption([
                    'chat_id' => $message->postChannel->channel_identifier,
                    'message_id' => $message->message_id,
                    'caption' => $message->post->getTranslatedText($message->postChannel->language),
                    'parse_mode' => Post::$parseMode,
                ]);
            } else {
                $this->telegram->editMessageText([
                    'chat_id' => $message->postChannel->channel_identifier,
                    'message_id' => $message->message_id,
                    'parse_mode' => Post::$parseMode,
                    'text' => $message->post->getTranslatedText($message->postChannel->language),
                ]);
            }
        } catch(CouldNotSendNotification $e) {
            // Message not found or no longer editable.
            report($e);
        }
    }

    public function delete(PostChannelMessage $message): void {
        try {
            $this->telegram->deleteMessage([
                'chat_id' => $message->postChannel->channel_identifier,
                'message_id' => $message->message_id,
            ]);
        } catch(CouldNotSendNotification $e) {
            // Message was already deleted or is no longer reachable.
            report($e);
        }
    }

    private function sendPost(PostChannel $channel, Post $post, bool $test = false): string|false {
        $text = $post->getTranslatedText($channel->language);
        $targetChatId = $test ? $channel->test_channel_identifier : $channel->channel_identifier;

        if(!$targetChatId) {
            return false;
        }

        if($post->image) {
            $response = $this->telegram->sendFile([
                'chat_id' => $targetChatId,
                'photo' => [
                    'name' => 'photo',
                    'contents' => Storage::disk('public')->readStream($post->image),
                    'filename' => basename($post->image),
                ],
                'caption' => $text,
                'parse_mode' => Post::$parseMode
            ], 'photo', multipart: true);
        } else {
            $response = $this->telegram->sendMessage([
                'chat_id' => $targetChatId,
                'text' => $text,
                'parse_mode' => Post::$parseMode
            ]);
        }

        $result = Telegram::decodeResponse($response);

        return isset($result['result']['message_id']) ? (string) $result['result']['message_id'] : false;
    }
}
