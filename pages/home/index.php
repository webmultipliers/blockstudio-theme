<bs:starter-section tone="base" space="l">
  <bs:starter-hero heading="A Blockstudio theme that starts where the last five finished." text="theme.json tokens, server-side Tailwind, file-backed templates and pages, and checks that catch what used to reach production." primary='{"url":"/about/","title":"Read how it works"}' />
</bs:starter-section>
<bs:starter-section tone="surface">
  <bs:starter-features heading="What you get" items='[{"title":"One token source","text":"theme.json drives the editor, core blocks and every Tailwind utility."},{"title":"Files, not database","text":"Templates, parts and pages live in git and sync on deploy."},{"title":"Dark mode for free","text":"A second palette in theme.json switches everything, no dark: variants."},{"title":"Checks that bite","text":"Blockstudio PHPStan, PHPCS and a fresh-install browser test on every pull request."},{"title":"Safe deploys","text":"A post-deploy script syncs pages and refreshes caches in the right order."},{"title":"Lessons kept","text":"Every rule names the incident behind it, so nobody relearns it."}]' />
</bs:starter-section>
<bs:starter-section tone="base">
  <bs:starter-cards heading="Read more" items='[{"title":"How it works","text":"Tokens, rendering, pages and the checks, in one page.","link":{"url":"/about/"}},{"title":"The blog","text":"Posts use the same tokens and templates as everything else.","link":{"url":"/blog/"}},{"title":"Blockstudio","text":"The framework that compiles the blocks, templates and Tailwind.","link":{"url":"https://blockstudio.dev/"}}]' />
</bs:starter-section>
<bs:starter-section tone="surface" width="content">
  <bs:starter-faq heading="Questions" items='[{"question":"Do I need a build step?","answer":"No. Blockstudio compiles Tailwind on the server from the classes in each page, and blocks are plain PHP, CSS and JavaScript files."},{"question":"Can editors change pages?","answer":"Pages whose page.json sets templateLock to false can be edited in WordPress. The rest come from files and are synced on deploy."},{"question":"How do I start a new project?","answer":"Run scripts/new-project.php with the name, slug and namespace, then set the palette in theme.json."}]' />
</bs:starter-section>
<bs:starter-section tone="contrast" width="content">
  <bs:starter-cta heading="Start a project" text="Copy the repository, run the rename script, set your palette in theme.json, and write pages in pages/." primary='{"url":"/about/","title":"Read how it works"}' />
</bs:starter-section>
