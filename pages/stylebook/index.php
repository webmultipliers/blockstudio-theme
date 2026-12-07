<bs:starter-stylebook />

<section class="starter-stylebook-layouts pt-xl" layout='{"type":"constrained"}'>
  <h2 id="stylebook-layouts">Layouts</h2>
  <p>Every layout <code>composer design</code> can choose, drawn with this site's tokens. The site uses one header and one footer; the others are here to compare.</p>

  <h3>Header: bar</h3>
  <bs:starter-site-header layout="bar" label="Header preview: bar" />
  <h3>Header: centred</h3>
  <bs:starter-site-header layout="centred" label="Header preview: centred" action='{"url":"#stylebook-layouts","title":"Action"}' />
  <h3>Header: minimal</h3>
  <bs:starter-site-header layout="minimal" label="Header preview: minimal" />

  <h3>Footer: compact</h3>
  <bs:starter-site-footer layout="compact" label="Footer preview: compact" />
  <h3>Footer: columns</h3>
  <bs:starter-site-footer layout="columns" label="Footer preview: columns" />
  <h3>Footer: statement</h3>
  <bs:starter-site-footer layout="statement" label="Footer preview: statement" statement="The last thing a visitor reads is the ask." action='{"url":"#stylebook-layouts","title":"Get in touch"}' />
</section>

<bs:starter-section tone="base">
  <bs:starter-hero level="h2" layout="stack" eyebrow="Hero: stack" heading="Words first, centred on the page." text="The plainest opening. Two links at most." primary='{"url":"#stylebook-layouts","title":"Main link"}' secondary='{"url":"#stylebook-layouts","title":"Second link"}' />
</bs:starter-section>
<bs:starter-section tone="surface">
  <bs:starter-hero level="h2" layout="split" eyebrow="Hero: split" heading="Words beside an image." text="Shows the placeholder until an image is chosen." imageLabel="A photograph of the place" primary='{"url":"#stylebook-layouts","title":"Main link"}' />
</bs:starter-section>
<bs:starter-section tone="base">
  <bs:starter-hero level="h2" layout="cover" eyebrow="Hero: cover" heading="Words on a panel over an image." text="The image fills the band; the panel keeps the words readable." imageLabel="A wide view" primary='{"url":"#stylebook-layouts","title":"Main link"}' />
</bs:starter-section>
<bs:starter-section tone="surface">
  <bs:starter-hero level="h2" layout="statement" eyebrow="Hero: statement" heading="One very large line." text="For sites whose first sentence is the point." primary='{"url":"#stylebook-layouts","title":"Main link"}' secondary='{"url":"#stylebook-layouts","title":"Second link"}' />
</bs:starter-section>
<bs:starter-section tone="base" layout="split" rail="Section: split" railText="A rail of context beside the words.">
  <p>A section's split layout puts a short heading and line on one side and any blocks on the other. The motif, when a section turns it on, sits behind the band.</p>
</bs:starter-section>
<bs:starter-section tone="surface" motif="true">
  <bs:starter-steps heading="Steps" items='[{"title":"First","text":"What happens first."},{"title":"Then","text":"What happens next."},{"title":"Last","text":"Where it ends."}]' />
</bs:starter-section>
<bs:starter-section tone="base">
  <bs:starter-media heading="Media" items='[{"heading":"Image and words, alternating","text":"Each row puts its image on the other side.","imageLabel":"The first image","image":0},{"heading":"A second row","text":"Placeholders stand in until images exist.","imageLabel":"The second image","image":0}]' />
</bs:starter-section>
<bs:starter-section tone="surface" width="content">
  <bs:starter-quote quote="A quote from someone the site serves, in their words." name="A name" role="Who they are" />
</bs:starter-section>
<bs:starter-section tone="base">
  <bs:starter-gallery heading="Gallery" items='[{"image":0,"caption":"The first image spans two columns"},{"image":0,"caption":"A second"},{"image":0,"caption":"A third"}]' />
</bs:starter-section>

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
