import Extend from 'flarum/common/extenders';
import Discussion from 'flarum/common/models/Discussion';
import DiscussionStickiestPost from './components/DiscussionStickiestPost';
import commonExtend from '../common/extend';

export default [
  ...commonExtend,

  new Extend.PostTypes().add('discussionStickiest', DiscussionStickiestPost),

  new Extend.Model(Discussion)
    .attribute<boolean>('isStickiest')
    .attribute<boolean>('isTagSticky')
    .attribute<number[]>('stickyTagIds')
    .attribute<boolean>('canStickiest')
    .attribute<boolean>('canTagSticky')
    .hasMany('stickyTags'),
];
