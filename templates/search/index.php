<block name="core/template-part" slug="header" tagName="header" />
<main class="starter-main pt-xl pb-xxl" layout='{"type":"constrained"}'>
  <block name="core/query-title" type="search" level="1" />
  <block name="core/search" label="Search" showLabel="false" buttonText="Search" />
  <block name="core/query" queryId="1" query='{"inherit":true}' layout='{"type":"constrained"}'>
    <block name="core/post-template" className="starter-post-list">
      <block name="core/post-title" isLink="true" level="2" fontSize="x-large" />
      <block name="core/post-date" />
      <block name="core/post-excerpt" />
    </block>
    <block name="core/query-pagination">
      <block name="core/query-pagination-previous" />
      <block name="core/query-pagination-numbers" />
      <block name="core/query-pagination-next" />
    </block>
    <block name="core/query-no-results">
      <p>Nothing has been published here yet.</p>
    </block>
  </block>
</main>
<block name="core/template-part" slug="footer" tagName="footer" />
