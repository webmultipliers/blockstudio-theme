<bs:starter-section tone="base" space="l">
  <bs:starter-hero layout="statement" eyebrow="Blockstudio 7 boilerplate" heading="A theme that starts where the last five finished." text="theme.json tokens, server-side Tailwind, file-backed pages, and a design step that makes every site built from it its own." primary='{"url":"/about/","title":"Read how it works"}' />
</bs:starter-section>
<bs:starter-section tone="surface" layout="split" rail="Why it exists" railText="Every rule here names the incident behind it.">
  <p>Five production themes taught the same lessons the hard way: a block that silently rendered nothing, a stylesheet that vanished, a page that drifted from its file. This boilerplate keeps those lessons as code and checks, so a new site starts with them instead of rediscovering them.</p>
  <p>It also keeps a second lesson: a starting point is not a look. Each site lands its own direction first, and the theme follows it.</p>
</bs:starter-section>
<bs:starter-section tone="base">
  <bs:starter-media heading="Two ideas carry the rest" items='[{"heading":"Everything is a file","text":"Templates, parts, patterns and pages live in git and reach WordPress on deploy. Nothing that matters is built by clicking in wp-admin.","imageLabel":"A folder tree beside the page it renders","image":0,"art":"files","link":{"url":"/about/","title":"How files become pages"}},{"heading":"One token source","text":"theme.json holds every colour, font, size and space. The editor, core blocks, Tailwind utilities and the dark scheme all read it.","imageLabel":"The stylebook in light and dark","image":0,"art":"tokens"}]' />
</bs:starter-section>
<bs:starter-section tone="surface" motif="true">
  <bs:starter-steps heading="Start a project in three steps" items='[{"title":"Copy and rename","text":"Run scripts/new-project.php with the name, slug and namespace."},{"title":"Land the design","text":"Run composer design: pick a direction, colours and type, the header, footer and home story."},{"title":"Build what is yours","text":"Write the sections only this site has, fill in the copy, and run composer check."}]' />
</bs:starter-section>
<bs:starter-section tone="base">
  <bs:starter-cards heading="Read more" items='[{"title":"How it works","text":"Tokens, rendering, pages and the checks, in one page.","link":{"url":"/about/"}},{"title":"The blog","text":"Posts use the same tokens and templates as everything else.","link":{"url":"/blog/"}},{"title":"Blockstudio","text":"The framework that compiles the blocks, templates and Tailwind.","link":{"url":"https://blockstudio.dev/"}}]' />
</bs:starter-section>
<bs:starter-section tone="surface" width="content">
  <bs:starter-faq heading="Questions" items='[{"question":"Do I need a build step?","answer":"No. Blockstudio compiles Tailwind on the server from the classes in each page, and blocks are plain PHP, CSS and JavaScript files."},{"question":"Can editors change pages?","answer":"Pages whose page.json sets templateLock to false can be edited in WordPress. The rest come from files and are synced on deploy."},{"question":"How do I start a new project?","answer":"Run scripts/new-project.php with the name, slug and namespace, then composer design to land the look."}]' />
</bs:starter-section>
<bs:starter-section tone="contrast" width="content">
  <bs:starter-cta heading="Start a project" text="Copy the repository, run the rename script, land a design with composer design, and write the pages in pages/." primary='{"url":"/about/","title":"Read how it works"}' />
</bs:starter-section>
