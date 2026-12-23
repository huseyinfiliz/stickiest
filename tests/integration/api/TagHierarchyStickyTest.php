<?php

namespace HuseyinFiliz\Stickiest\Tests\integration\api;

use Flarum\Audit\AuditLog;
use Flarum\Testing\integration\TestCase;

class TagHierarchyStickyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'flarum-audit', 'huseyinfiliz-stickiest');

        $discussions = $posts = $discussionTags = [];

        foreach ([1 => '2026-01-10 00:00:00', 2 => '2026-01-11 00:00:00', 3 => '2026-01-12 00:00:00'] as $id => $date) {
            $discussions[] = [
                'id' => $id,
                'title' => 'Plain Discussion '.$id,
                'slug' => 'plain-discussion-'.$id,
                'created_at' => $date,
                'last_posted_at' => $date,
                'user_id' => 1,
                'first_post_id' => $id,
                'last_post_id' => $id,
                'last_post_number' => 1,
                'comment_count' => 1,
                'is_stickiest' => false,
                'is_tag_sticky' => false,
            ];
            $posts[] = [
                'id' => $id,
                'number' => 1,
                'discussion_id' => $id,
                'created_at' => $date,
                'user_id' => 1,
                'type' => 'comment',
                'content' => '<t><p>Plain content.</p></t>',
            ];
            foreach ([1, 2, 3] as $tagId) {
                $discussionTags[] = ['discussion_id' => $id, 'tag_id' => $tagId];
            }
        }

        // Older discussions so they only appear first when pinned in the active tag.
        foreach ([
            10 => ['date' => '2026-01-01 00:00:00', 'tags' => [1, 2]],
            11 => ['date' => '2026-01-02 00:00:00', 'tags' => [1, 3]],
        ] as $id => $meta) {
            $discussions[] = [
                'id' => $id,
                'title' => 'Target Discussion '.$id,
                'slug' => 'target-discussion-'.$id,
                'created_at' => $meta['date'],
                'last_posted_at' => $meta['date'],
                'user_id' => 1,
                'first_post_id' => $id,
                'last_post_id' => $id,
                'last_post_number' => 1,
                'comment_count' => 1,
                'is_stickiest' => false,
                'is_tag_sticky' => false,
            ];
            $posts[] = [
                'id' => $id,
                'number' => 1,
                'discussion_id' => $id,
                'created_at' => $meta['date'],
                'user_id' => 1,
                'type' => 'comment',
                'content' => '<t><p>Target content.</p></t>',
            ];
            foreach ($meta['tags'] as $tagId) {
                $discussionTags[] = ['discussion_id' => $id, 'tag_id' => $tagId];
            }
        }

        $this->prepareDatabase([
            'tags' => [
                [
                    'id' => 1,
                    'name' => 'Primary A',
                    'slug' => 'primary-a',
                    'position' => 0,
                    'parent_id' => null,
                    'is_restricted' => 0,
                    'is_hidden' => 0,
                ],
                [
                    'id' => 2,
                    'name' => 'Child A',
                    'slug' => 'child-a',
                    'position' => 0,
                    'parent_id' => 1,
                    'is_restricted' => 0,
                    'is_hidden' => 0,
                ],
                [
                    'id' => 3,
                    'name' => 'Secondary X',
                    'slug' => 'secondary-x',
                    'position' => null,
                    'parent_id' => null,
                    'is_restricted' => 0,
                    'is_hidden' => 0,
                ],
            ],
            'discussions' => $discussions,
            'posts' => $posts,
            'discussion_tag' => $discussionTags,
        ]);
    }

    /**
     * @return int[]
     */
    private function discussionIds(?string $tagSlug = null): array
    {
        $request = $this->request('GET', '/api/discussions');

        if ($tagSlug !== null) {
            $request = $request->withQueryParams(['filter' => ['tag' => $tagSlug]]);
        }

        $response = $this->send($request);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $body = json_decode((string) $response->getBody(), true);

        return array_map('intval', array_column($body['data'], 'id'));
    }

    private function patchDiscussion(int $id, array $attributes = [], array $relationships = [])
    {
        $data = [
            'type' => 'discussions',
            'id' => (string) $id,
        ];

        if ($attributes !== []) {
            $data['attributes'] = $attributes;
        }

        if ($relationships !== []) {
            $data['relationships'] = $relationships;
        }

        return $this->send(
            $this->request('PATCH', '/api/discussions/'.$id, [
                'authenticatedAs' => 1,
                'json' => ['data' => $data],
            ])
        );
    }

    private function tagRelationship(array $tagIds): array
    {
        return [
            'tags' => [
                'data' => array_map(fn (int $id) => ['type' => 'tags', 'id' => (string) $id], $tagIds),
            ],
        ];
    }

    public function test_child_tag_sticky_pins_only_in_child_tag_and_not_parent_tag(): void
    {
        $response = $this->patchDiscussion(10, ['isTagSticky' => true, 'stickyTagIds' => [2]]);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $childIds = $this->discussionIds('child-a');
        $parentIds = $this->discussionIds('primary-a');

        $this->assertSame(10, $childIds[0]);
        $this->assertContains(10, $parentIds);
        $this->assertNotSame(10, $parentIds[0]);
    }

    public function test_parent_tag_sticky_pins_only_in_parent_tag_and_not_child_tag(): void
    {
        $response = $this->patchDiscussion(10, ['isTagSticky' => true, 'stickyTagIds' => [1]]);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $parentIds = $this->discussionIds('primary-a');
        $childIds = $this->discussionIds('child-a');

        $this->assertSame(10, $parentIds[0]);
        $this->assertContains(10, $childIds);
        $this->assertNotSame(10, $childIds[0]);
    }

    public function test_secondary_tag_sticky_pins_only_in_secondary_tag(): void
    {
        $response = $this->patchDiscussion(11, ['isTagSticky' => true, 'stickyTagIds' => [3]]);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $secondaryIds = $this->discussionIds('secondary-x');
        $primaryIds = $this->discussionIds('primary-a');

        $this->assertSame(11, $secondaryIds[0]);
        $this->assertContains(11, $primaryIds);
        $this->assertNotSame(11, $primaryIds[0]);
    }

    public function test_disabling_is_tag_sticky_without_clearing_pivot_still_unpins_on_tag_page(): void
    {
        $this->assertSame(200, $this->patchDiscussion(10, ['isTagSticky' => true, 'stickyTagIds' => [2]])->getStatusCode());
        $this->assertSame(10, $this->discussionIds('child-a')[0]);

        $response = $this->patchDiscussion(10, ['isTagSticky' => false]);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $childIds = $this->discussionIds('child-a');
        $this->assertNotSame(10, $childIds[0]);
        $this->assertContains(10, $childIds);
    }

    public function test_removing_a_stickied_tag_prunes_sticky_tags_and_avoids_stale_tag_errors(): void
    {
        $this->assertSame(200, $this->patchDiscussion(10, ['isTagSticky' => true, 'stickyTagIds' => [1, 2]])->getStatusCode());

        $response = $this->patchDiscussion(10, [], $this->tagRelationship([1]));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertTrue($body['data']['attributes']['isTagSticky']);
        $this->assertSame([1], $body['data']['attributes']['stickyTagIds']);

        $pivotIds = $this->database()->table('discussion_sticky_tag')
            ->where('discussion_id', 10)
            ->orderBy('tag_id')
            ->pluck('tag_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $this->assertSame([1], $pivotIds);

        // Subsequent updates using the refreshed stickyTagIds succeed without 422.
        $followUp = $this->patchDiscussion(10, ['isTagSticky' => true, 'stickyTagIds' => [1]]);
        $this->assertSame(200, $followUp->getStatusCode(), (string) $followUp->getBody());
    }

    public function test_removing_the_last_stickied_tag_disables_tag_sticky_and_restores_all_discussions_visibility(): void
    {
        $this->setting('huseyinfiliz-stickiest.show_tag_sticky_in_all', '0');

        $this->assertSame(200, $this->patchDiscussion(11, ['isTagSticky' => true, 'stickyTagIds' => [3]])->getStatusCode());
        $this->assertNotContains(11, $this->discussionIds());

        $response = $this->patchDiscussion(11, [], $this->tagRelationship([1]));
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $body = json_decode((string) $response->getBody(), true);
        $this->assertFalse($body['data']['attributes']['isTagSticky']);
        $this->assertSame([], $body['data']['attributes']['stickyTagIds']);

        $this->assertContains(11, $this->discussionIds());

        $logs = AuditLog::where('action', 'discussion.tag_unstickied')->orderBy('id')->get();
        $this->assertCount(1, $logs);
        $this->assertSame(11, $logs[0]->payload['discussion_id']);
        $this->assertSame([3], $logs[0]->payload['old_tag_ids']);
        $this->assertSame([], $logs[0]->payload['new_tag_ids']);
    }
}
