import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import DiscussionListItem from 'flarum/forum/components/DiscussionListItem';
import IndexPage from 'flarum/forum/components/IndexPage';
import classList from 'flarum/common/utils/classList';
import isTagStickyForTag from '../utils/isTagStickyForTag';

export default function extendDiscussionListItem() {
  extend(DiscussionListItem.prototype, 'elementAttrs', function (attrs) {
    const discussion = this.attrs.discussion;

    // isSticky is provided by flarum/sticky when enabled.
    const isSticky = typeof discussion.isSticky === 'function' ? discussion.isSticky() : false;

    const currentTag = app.current.matches(IndexPage) ? app.currentTag?.() : undefined;
    const isTagSticky = isTagStickyForTag(discussion, currentTag ? Number(currentTag.id()) : null);

    // Check whether sticky highlighting is enabled in admin settings.
    const showHighlight = app.forum.attribute<boolean>('huseyinfiliz-stickiest.show_sticky_highlight') !== false;

    if (showHighlight) {
      attrs.className = classList(attrs.className, {
        'Stickiest-superSticky': discussion.isStickiest(),
        'Stickiest-tagSticky': isTagSticky,
        'Stickiest-sticky': isSticky && !discussion.isStickiest() && !isTagSticky,
      });
    }
  });
}
