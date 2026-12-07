<bs:starter-stylebook />

<section class="starter-stylebook-core pt-xl" layout='{"type":"constrained"}'>
  <h2 id="stylebook-core">Core blocks</h2>
  <p>What editors make in the block editor, styled by theme.json and nothing else. A block that looks wrong here looks wrong in every post.</p>

  <h3>Heading three</h3>
  <h4>Heading four</h4>
  <h5>Heading five</h5>
  <h6>Heading six</h6>
  <p>A paragraph with <a href="#stylebook-core">a link</a>, <strong>bold</strong>, <em>italic</em>, <code>inline code</code>, <mark>a highlight</mark> and <kbd>Ctrl</kbd> + <kbd>K</kbd>. Long enough to wrap, so line height and measure show at reading width.</p>

  <ul>
    <li>An unordered list item</li>
    <li>A second item, long enough to wrap onto a second line at phone width so the hanging indent shows</li>
    <li>A third item</li>
  </ul>
  <ol>
    <li>First step</li>
    <li>Second step</li>
    <li>Third step</li>
  </ol>

  <block name="core/quote">
    <p>A quote, as an editor pastes one into a post.</p>
  </block>

  <block name="core/pullquote">
    <p>A pull quote, set apart from the text around it.</p>
  </block>

  <table>
    <thead>
      <tr><th>Plan</th><th>Seats</th><th>Price</th></tr>
    </thead>
    <tbody>
      <tr><td>Starter</td><td>1</td><td>Free</td></tr>
      <tr><td>Team</td><td>10</td><td>Monthly</td></tr>
    </tbody>
  </table>

  <code>composer install &amp;&amp; composer check</code>
  <pre>Preformatted text
    keeps its    spacing.</pre>

  <hr />

  <block name="core/buttons">
    <block name="core/button" url="#stylebook-core">Fill button</block>
    <block name="core/button" url="#stylebook-core" className="is-style-outline">Outline button</block>
  </block>

  <block name="core/details" summary="A details block">
    <p>Hidden until opened, like the FAQ block.</p>
  </block>

  <block name="core/columns">
    <block name="core/column">
      <h3>Column one</h3>
      <p>Columns stack on a phone and sit side by side from the md breakpoint.</p>
    </block>
    <block name="core/column">
      <h3>Column two</h3>
      <p>Each column is a group, so any block can go inside.</p>
    </block>
  </block>

  <div class="has-surface-background-color has-background p-m">
    <p>A group with the surface background, as editors set one.</p>
  </div>

  <block name="core/search" label="Search the site" buttonText="Search" showLabel="true" />
</section>
