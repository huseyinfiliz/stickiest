<?php

namespace HuseyinFiliz\Stickiest\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;

class StickyOrderTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags');
        $this->extension('huseyinfiliz-stickiest');

        $this->prepareDatabase([
            'users' => [
                $this->normalUser(),
            ],
            'tags' => [
                [
                    'id' => 1,
                    'name' => 'General',
                    'slug' => 'general',
                    'color' => '#888',
                    'position' => 1,
                    'is_restricted' => 0,
                    'is_hidden' => 0,
                ],
            ],
            'discussions' => [
                [
                    'id' => 1,
                    'title' => 'Regular Discussion',
                    'slug' => 'regular-discussion',
                    'created_at' => Carbon::now()->subDays(3)->toDateTimeString(),
                    'last_posted_at' => Carbon::now()->subDays(3)->toDateTimeString(),
                    'user_id' => 1,
                    'first_post_id' => 1,
                    'comment_count' => 1,
                    'is_stickiest' => false,
                    'is_tag_sticky' => false,
                ],
                [
                    'id' => 2,
                    'title' => 'Tag Sticky Discussion',
                    'slug' => 'tag-sticky-discussion',
                    'created_at' => Carbon::now()->subDays(2)->toDateTimeString(),
                    'last_posted_at' => Carbon::now()->subDays(2)->toDateTimeString(),
                    'user_id' => 1,
                    'first_post_id' => 2,
                    'comment_count' => 1,
                    'is_stickiest' => false,
                    'is_tag_sticky' => true,
                ],
                [
                    'id' => 3,
                    'title' => 'Super Sticky Discussion',
                    'slug' => 'super-sticky-discussion',
                    'created_at' => Carbon::now()->subDays(1)->toDateTimeString(),
                    'last_posted_at' => Carbon::now()->subDays(1)->toDateTimeString(),
                    'user_id' => 1,
                    'first_post_id' => 3,
                    'comment_count' => 1,
                    'is_stickiest' => true,
                    'is_tag_sticky' => false,
                ],
            ],
            'posts' => [
                ['id' => 1, 'number' => 1, 'discussion_id' => 1, 'created_at' => Carbon::now()->subDays(3)->toDateTimeString(), 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>p1</p></t>'],
                ['id' => 2, 'number' => 1, 'discussion_id' => 2, 'created_at' => Carbon::now()->subDays(2)->toDateTimeString(), 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>p2</p></t>'],
                ['id' => 3, 'number' => 1, 'discussion_id' => 3, 'created_at' => Carbon::now()->subDays(1)->toDateTimeString(), 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>p3</p></t>'],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
                ['discussion_id' => 2, 'tag_id' => 1],
                ['discussion_id' => 3, 'tag_id' => 1],
            ],
            'discussion_sticky_tag' => [
                ['discussion_id' => 2, 'tag_id' => 1],
            ],
        ]);
    }

    /** @test */
    public function test_super_sticky_appears_first_in_all_discussions(): void
    {
        $response = $this->send(
            $this->request('GET', '/api/discussions')
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $ids = array_column($body['data'], 'id');

        $this->assertEquals(3, (int) $ids[0], 'Super sticky should be first');
    }

    /** @test */
    public function test_tag_sticky_hidden_in_all_discussions_when_setting_off(): void
    {
        $this->setting('huseyinfiliz-stickiest.show_tag_sticky_in_all', '0');

        $response = $this->send(
            $this->request('GET', '/api/discussions')
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $ids = array_column($body['data'], 'id');

        $this->assertNotContains('2', $ids, 'Tag sticky should be hidden in All Discussions when setting is off');
    }

    /** @test */
    public function test_tag_sticky_shown_in_all_discussions_when_setting_on(): void
    {
        $this->setting('huseyinfiliz-stickiest.show_tag_sticky_in_all', '1');

        $response = $this->send(
            $this->request('GET', '/api/discussions')
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $ids = array_column($body['data'], 'id');

        $this->assertContains('2', $ids, 'Tag sticky should appear in All Discussions when setting is on');
    }

    /** @test */
    public function test_super_sticky_always_shown_even_when_tag_sticky_filter_is_on(): void
    {
        $this->setting('huseyinfiliz-stickiest.show_tag_sticky_in_all', '0');

        $response = $this->send(
            $this->request('GET', '/api/discussions')
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $ids = array_column($body['data'], 'id');

        $this->assertContains('3', $ids, 'Super sticky must always appear');
        $this->assertEquals(3, (int) $ids[0], 'Super sticky must be first');
    }

    /** @test */
    public function test_stickiest_filter_returns_only_super_sticky_discussions(): void
    {
        $response = $this->send(
            $this->request('GET', '/api/discussions')->withQueryParams([
                'filter' => ['stickiest' => '1'],
            ])
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $ids = array_column($body['data'], 'id');

        $this->assertSame(['3'], $ids);
    }

    /** @test */
    public function test_negated_stickiest_filter_excludes_super_sticky_discussions(): void
    {
        $this->setting('huseyinfiliz-stickiest.show_tag_sticky_in_all', '1');

        $response = $this->send(
            $this->request('GET', '/api/discussions')->withQueryParams([
                'filter' => ['-stickiest' => '1'],
            ])
        );

        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $ids = array_column($body['data'], 'id');

        $this->assertNotContains('3', $ids);
        $this->assertContains('1', $ids);
        $this->assertContains('2', $ids);
    }
}
