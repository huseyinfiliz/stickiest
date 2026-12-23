import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Discussion from 'flarum/common/models/Discussion';
import Badge from 'flarum/common/components/Badge';
import IndexPage from 'flarum/forum/components/IndexPage';
import ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import isTagStickyForTag from '../utils/isTagStickyForTag';

export default function extendDiscussionBadges() {
  extend(Discussion.prototype, 'badges', function (badges: ItemList<Mithril.Children>) {
    // Super Sticky badge
    if (this.isStickiest()) {
      const icon = app.forum.attribute<string>('huseyinfiliz-stickiest.stickiest_icon') || 'fas fa-star';

      badges.add(
        'stickiest',
        Badge.component({
          type: 'stickiest',
          icon: icon,
          label: app.translator.trans('huseyinfiliz-stickiest.forum.badge.stickiest_tooltip'),
        }),
        15
      );
    }

    const currentTag = app.current.matches(IndexPage) ? app.currentTag?.() : undefined;

    // Tag Sticky badge (only if not super sticky and pinned for the current tag when viewing one)
    if (isTagStickyForTag(this, currentTag ? Number(currentTag.id()) : null)) {
      badges.add(
        'tagSticky',
        Badge.component({
          type: 'tagSticky',
          icon: 'fas fa-thumbtack',
          label: app.translator.trans('huseyinfiliz-stickiest.forum.badge.tag_sticky_tooltip'),
        }),
        12
      );
    }
  });
}
