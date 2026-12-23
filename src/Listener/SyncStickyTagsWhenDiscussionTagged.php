<?php

namespace HuseyinFiliz\Stickiest\Listener;

use Flarum\Tags\Event\DiscussionWasTagged;
use HuseyinFiliz\Stickiest\Event\DiscussionTagStickyStateChanged;
use Illuminate\Contracts\Events\Dispatcher;

class SyncStickyTagsWhenDiscussionTagged
{
    public function __construct(
        protected Dispatcher $events
    ) {
    }

    public function handle(DiscussionWasTagged $event): void
    {
        $discussion = $event->discussion;
        $wasTagSticky = (bool) $discussion->getAttribute('is_tag_sticky');
        $oldStickyTagIds = $discussion->stickyTags()
            ->orderBy('tags.id')
            ->pluck('tags.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($oldStickyTagIds === []) {
            return;
        }

        $currentTagIds = $discussion->getConnection()
            ->table('discussion_tag')
            ->where('discussion_id', $discussion->id)
            ->pluck('tag_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $remainingStickyTagIds = array_values(array_intersect($oldStickyTagIds, $currentTagIds));

        if ($remainingStickyTagIds === $oldStickyTagIds) {
            return;
        }

        $discussion->stickyTags()->sync($remainingStickyTagIds);
        $discussion->unsetRelation('stickyTags');

        $isTagSticky = $wasTagSticky && $remainingStickyTagIds !== [];

        if ($isTagSticky !== $wasTagSticky) {
            $discussion->setAttribute('is_tag_sticky', $isTagSticky);
            $discussion->save();
        }

        $this->events->dispatch(new DiscussionTagStickyStateChanged(
            $discussion,
            $event->actor,
            $wasTagSticky,
            $isTagSticky,
            $oldStickyTagIds,
            $remainingStickyTagIds
        ));
    }
}
