<?php

namespace Tests\Feature;

use App\Models\Post\Post;
use App\Models\Post\PostChannel;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use NotificationChannels\Telegram\Telegram;
use Tests\TestCase;

class TelegramPostChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_text_posts_keep_the_message_id_for_edits_and_deletion(): void
    {
        $http = $this->fakeTelegram(3);
        $channel = PostChannel::create(['channel_identifier' => '@news', 'language' => 'en']);
        $post = Post::create(['text' => 'Hallo', 'text_en' => 'Hello']);

        $channel->sendMessage($post);

        $this->assertSame('/botexample/sendMessage', $http->getLastRequest()->getUri()->getPath());
        parse_str((string) $http->getLastRequest()->getBody(), $params);
        $this->assertSame('@news', $params['chat_id']);
        $this->assertSame('Hello', $params['text']);
        $message = $post->messages()->sole();
        $this->assertSame('42', $message->message_id);

        $message->updateMessage();
        $this->assertSame('/botexample/editMessageText', $http->getLastRequest()->getUri()->getPath());
        $message->delete();
        $this->assertSame('/botexample/deleteMessage', $http->getLastRequest()->getUri()->getPath());
        parse_str((string) $http->getLastRequest()->getBody(), $params);
        $this->assertSame('42', $params['message_id']);
    }

    public function test_photo_preview_uses_the_test_channel_without_publishing(): void
    {
        $http = $this->fakeTelegram(1);
        Storage::fake('public')->put('posts/post.jpg', 'photo contents');
        $channel = PostChannel::create([
            'channel_identifier' => '@news',
            'test_channel_identifier' => '@preview',
            'language' => 'de',
        ]);
        $post = Post::create(['text' => 'Hallo', 'image' => 'posts/post.jpg']);

        $channel->sendTestMessage($post);

        $request = $http->getLastRequest();
        $this->assertSame('/botexample/sendPhoto', $request->getUri()->getPath());
        $body = (string) $request->getBody();
        $this->assertStringContainsString('@preview', $body);
        $this->assertStringContainsString('filename="post.jpg"', $body);
        $this->assertStringContainsString('photo contents', $body);
        $this->assertStringContainsString('Hallo', $body);
        $this->assertFalse($post->messages()->exists());
    }

    private function fakeTelegram(int $requests): MockHandler
    {
        $http = new MockHandler();
        for ($i = 0; $i < $requests; $i++) {
            $http->append(new Response(200, [], '{"ok":true,"result":{"message_id":42}}'));
        }
        $this->app->instance(Telegram::class, new Telegram('example', new Client(['handler' => $http])));

        return $http;
    }
}
