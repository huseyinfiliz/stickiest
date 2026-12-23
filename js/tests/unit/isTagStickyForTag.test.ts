import { describe, expect, test } from '@jest/globals';
import isTagStickyForTag from '../../src/forum/utils/isTagStickyForTag';

describe('isTagStickyForTag', () => {
  test('returns false when discussion is super sticky', () => {
    expect(isTagStickyForTag({ isStickiest: () => true, isTagSticky: () => true, stickyTagIds: () => [1] }, 1)).toBe(false);
  });

  test('returns false when discussion is not tag sticky', () => {
    expect(isTagStickyForTag({ isStickiest: () => false, isTagSticky: () => false, stickyTagIds: () => [1] }, 1)).toBe(false);
  });

  test('returns true outside a tag page when discussion is tag sticky', () => {
    const discussion = { isStickiest: () => false, isTagSticky: () => true, stickyTagIds: () => [2] };

    expect(isTagStickyForTag(discussion, null)).toBe(true);
    expect(isTagStickyForTag(discussion, undefined)).toBe(true);
  });

  test('returns true only when the active primary, child, or secondary tag is pinned', () => {
    const childPinned = { isStickiest: () => false, isTagSticky: () => true, stickyTagIds: () => [2] };
    expect(isTagStickyForTag(childPinned, 2)).toBe(true);
    expect(isTagStickyForTag(childPinned, 1)).toBe(false);

    const secondaryPinned = { isStickiest: () => false, isTagSticky: () => true, stickyTagIds: () => [3] };
    expect(isTagStickyForTag(secondaryPinned, 3)).toBe(true);
    expect(isTagStickyForTag(secondaryPinned, 1)).toBe(false);

    const primaryPinned = { isStickiest: () => false, isTagSticky: () => true, attribute: () => [1] as any };
    expect(isTagStickyForTag(primaryPinned, 1)).toBe(true);
    expect(isTagStickyForTag(primaryPinned, 2)).toBe(false);
  });

  test('returns false on a tag page when stickyTagIds is empty', () => {
    expect(isTagStickyForTag({ isStickiest: () => false, isTagSticky: () => true, stickyTagIds: () => [] }, 1)).toBe(false);
  });
});
