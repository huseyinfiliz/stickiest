import app from 'flarum/forum/app';
import FormModal, { IFormModalAttrs } from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import Switch from 'flarum/common/components/Switch';
import Stream from 'flarum/common/utils/Stream';
import DiscussionPage from 'flarum/forum/components/DiscussionPage';
import type Discussion from 'flarum/common/models/Discussion';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import tagLabel from 'ext:flarum/tags/common/helpers/tagLabel';
import sortTags from 'ext:flarum/tags/common/utils/sortTags';
import type Mithril from 'mithril';
import stickyAttributes from '../utils/stickyAttributes';

interface StickyModalAttrs extends IFormModalAttrs {
  discussion: Discussion;
}

export default class StickyModal extends FormModal<StickyModalAttrs> {
  isSticky!: Stream<boolean>;
  isStickiest!: Stream<boolean>;
  isTagSticky!: Stream<boolean>;
  selectedTagIds!: Stream<number[]>;

  oninit(vnode: Mithril.Vnode<StickyModalAttrs>) {
    super.oninit(vnode);

    const discussion = this.attrs.discussion;

    // Core Sticky is optional.
    this.isSticky = Stream(discussion.isSticky?.() || false);
    this.isStickiest = Stream(discussion.isStickiest() || false);
    this.isTagSticky = Stream(discussion.isTagSticky() || false);

    const discussionTags = this.discussionTags(discussion);
    const discussionTagIds = new Set(discussionTags.map((tag) => Number(tag.id())));
    const stickyTagIds = (discussion.attribute<number[]>('stickyTagIds') || []).map(Number).filter((id) => discussionTagIds.has(id));
    this.selectedTagIds = Stream(stickyTagIds);
  }

  protected discussionTags(discussion: Discussion): Tag[] {
    const rawTags = discussion.tags?.() || [];
    const tags = rawTags.filter((tag): tag is Tag => Boolean(tag));

    return sortTags(tags);
  }

  className(): string {
    return 'StickyModal Modal--small';
  }

  title(): Mithril.Children {
    const discussionTitle = this.attrs.discussion.title();
    return app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.title', {
      title: m('em', {}, discussionTitle),
    });
  }

  content(): Mithril.Children {
    const discussion = this.attrs.discussion;
    const discussionTags = this.discussionTags(discussion);
    const discussionTagIds = new Set(discussionTags.map((tag) => Number(tag.id())));

    // Only expose controls the actor can use.
    const hasStickyExtension = typeof discussion.canSticky === 'function';

    const items: Mithril.Children[] = [];

    // Normal sticky
    if (hasStickyExtension && discussion.canSticky?.()) {
      items.push(
        m('.Form-group', {}, [
          m(
            Switch,
            {
              state: this.isSticky(),
              onchange: (value: boolean) => {
                this.isSticky(value);
                if (value) {
                  if (discussion.canStickiest()) this.isStickiest(false);
                  if (discussion.canTagSticky()) this.isTagSticky(false);
                }
              },
            },
            app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.sticky_label')
          ),
          m('p.helpText', {}, app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.sticky_help')),
        ])
      );
    }

    // Super Sticky
    if (discussion.canStickiest()) {
      items.push(
        m('.Form-group', {}, [
          m(
            Switch,
            {
              state: this.isStickiest(),
              onchange: (value: boolean) => {
                this.isStickiest(value);
                if (value) {
                  if (discussion.canSticky?.()) this.isSticky(false);
                }
              },
            },
            app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.stickiest_label')
          ),
          m('p.helpText', {}, app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.stickiest_help')),
        ])
      );
    }

    // Tag Sticky
    if (discussion.canTagSticky()) {
      items.push(
        m('.Form-group', {}, [
          m(
            Switch,
            {
              state: this.isTagSticky(),
              onchange: (value: boolean) => {
                this.isTagSticky(value);
                if (value) {
                  if (discussion.canSticky?.()) this.isSticky(false);
                }
              },
            },
            app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.tag_sticky_label')
          ),
          m('p.helpText', {}, app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.tag_sticky_help')),
        ])
      );
    }

    // Tag selection
    if (discussion.canTagSticky() && this.isTagSticky() && discussionTags.length > 0) {
      const tagCheckboxes = discussionTags.map((tag) => {
        const tagId = Number(tag.id());
        const parent = tag.parent();
        const isChildUnderPresentParent = tag.isChild() && Boolean(parent && discussionTagIds.has(Number(parent.id())));

        return m(
          'label.checkbox',
          {
            className: isChildUnderPresentParent ? 'StickyModal-tag--child' : undefined,
          },
          [
            m('input[type=checkbox]', {
              checked: this.selectedTagIds().includes(tagId),
              onchange: (e: Event) => {
                const target = e.target as HTMLInputElement;
                let ids = [...this.selectedTagIds()];

                if (target.checked) {
                  if (!ids.includes(tagId)) {
                    ids.push(tagId);
                  }
                } else {
                  ids = ids.filter((id: number) => id !== tagId);
                }

                this.selectedTagIds(ids);
              },
            }),
            tagLabel(tag),
          ]
        );
      });

      items.push(
        m('.Form-group', {}, [
          m('label', {}, app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.select_tags')),
          m('.StickyModal-tags', {}, tagCheckboxes),
        ])
      );
    }

    // Submit Button
    items.push(
      m(
        '.Form-group',
        {},
        m(
          Button,
          {
            type: 'submit',
            className: 'Button Button--primary',
            loading: this.loading,
          },
          app.translator.trans('huseyinfiliz-stickiest.forum.sticky_modal.submit_button')
        )
      )
    );

    return m('.Modal-body', {}, m('.Form', {}, items));
  }

  onsubmit(e: SubmitEvent): void {
    e.preventDefault();

    this.alertAttrs = null;
    this.loading = true;

    const discussion = this.attrs.discussion;
    const data = stickyAttributes(discussion, {
      isSticky: this.isSticky(),
      isStickiest: this.isStickiest(),
      isTagSticky: this.isTagSticky(),
      selectedTagIds: this.selectedTagIds(),
    });

    this.attrs.discussion
      .save(data, { errorHandler: this.onerror.bind(this) })
      .then(() => {
        this.hide();

        if (app.current.matches(DiscussionPage)) {
          app.current
            .get('stream')
            ?.update()
            .then(() => m.redraw());
        } else {
          m.redraw();
        }
      })
      .catch(() => {
        this.loading = false;
        m.redraw();
      });
  }
}
