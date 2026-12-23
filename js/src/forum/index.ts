import app from 'flarum/forum/app';

import extendDiscussionBadges from './extenders/extendDiscussionBadges';
import extendDiscussionControls from './extenders/extendDiscussionControls';
import extendDiscussionListItem from './extenders/extendDiscussionListItem';

export { default as extend } from './extend';

// Negative priority ensures this runs after flarum-sticky.
app.initializers.add(
  'huseyinfiliz-stickiest',
  () => {
    extendDiscussionBadges();
    extendDiscussionControls();
    extendDiscussionListItem();
  },
  -10
);
