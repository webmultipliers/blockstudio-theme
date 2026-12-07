<block name="core/template-part" slug="header" tagName="header" />
<main class="starter-main pt-xl pb-xxl" layout='{"type":"constrained"}'>
  <block name="core/post-title" level="1" />
  <bs:starter-post-meta />
  <block name="core/post-featured-image" align="wide" />
  <block name="core/post-content" align="full" layout='{"type":"constrained"}' />
  <block name="core/post-terms" term="post_tag" prefix="Tagged: " />
  <block name="core/post-author" showAvatar="true" showBio="true" avatarSize="48" className="starter-post-author" />
  <bs:starter-post-nav />
  <block name="core/comments" className="starter-comments">
    <block name="core/comments-title" level="2" />
    <block name="core/comment-template">
      <block name="core/comment-author-name" />
      <block name="core/comment-date" />
      <block name="core/comment-content" />
      <block name="core/comment-reply-link" />
    </block>
    <block name="core/comments-pagination">
      <block name="core/comments-pagination-previous" />
      <block name="core/comments-pagination-numbers" />
      <block name="core/comments-pagination-next" />
    </block>
    <block name="core/post-comments-form" />
  </block>
</main>
<block name="core/template-part" slug="footer" tagName="footer" />
