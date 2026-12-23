interface TagStickyDiscussion {
  isStickiest: () => boolean;
  isTagSticky: () => boolean;
  stickyTagIds?: () => number[] | undefined;
  attribute?: <T = unknown>(name: string) => T;
}

export default function isTagStickyForTag(discussion: TagStickyDiscussion, currentTagId?: number | null): boolean {
  if (!discussion.isTagSticky() || discussion.isStickiest()) {
    return false;
  }

  if (currentTagId == null) {
    return true;
  }

  const stickyTagIds = (discussion.stickyTagIds?.() ?? discussion.attribute?.<number[]>('stickyTagIds') ?? []).map(Number);

  return stickyTagIds.includes(Number(currentTagId));
}
