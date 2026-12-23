import 'flarum/common/models/Discussion';
import type Tag from 'ext:flarum/tags/common/models/Tag';

declare module 'flarum/common/models/Discussion' {
  export default interface Discussion {
    isStickiest(): boolean;
    isTagSticky(): boolean;
    stickyTagIds(): number[];
    canStickiest(): boolean;
    canTagSticky(): boolean;
    stickyTags(): (Tag | undefined)[] | false;
    // Optional methods provided by flarum/sticky
    isSticky?(): boolean;
    canSticky?(): boolean;
  }
}
