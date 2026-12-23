import 'flarum/common/models/Discussion';

declare module 'flarum/common/models/Discussion' {
  export default interface Discussion {
    isStickiest(): boolean;
    isTagSticky(): boolean;
    stickyTagIds(): number[];
    canStickiest(): boolean;
    canTagSticky(): boolean;
    stickyTags(): Tag[];
    // Optional methods provided by flarum/sticky
    isSticky?(): boolean;
    canSticky?(): boolean;
  }
}
