import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import DiscussionControls from 'flarum/forum/utils/DiscussionControls';
import Button from 'flarum/common/components/Button';
import ItemList from 'flarum/common/utils/ItemList';
import Discussion from 'flarum/common/models/Discussion';
import type Mithril from 'mithril';
import StickyModal from '../components/StickyModal';

export default function extendDiscussionControls() {
  extend(DiscussionControls, 'moderationControls', function (items: ItemList<Mithril.Children>, discussion: Discussion) {
    // Always remove Flarum's sticky button since our modal replaces it.
    if (items.has('sticky')) {
      items.remove('sticky');
    }

    // canSticky is provided by flarum/sticky when enabled.
    const canSticky = typeof discussion.canSticky === 'function' ? discussion.canSticky() : false;

    // Add our combined sticky modal button.
    if (canSticky || discussion.canStickiest() || discussion.canTagSticky()) {
      items.add(
        'stickiest',
        Button.component(
          {
            icon: 'fas fa-thumbtack',
            onclick: () => app.modal.show(StickyModal as any, { discussion }),
          },
          app.translator.trans('huseyinfiliz-stickiest.forum.discussion_controls.sticky_button')
        ),
        10
      );
    }
  });
}
