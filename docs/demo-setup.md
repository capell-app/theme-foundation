# Install fictional theme demo content safely

For existing content, use private theme Preview first. For sample pages, use a disposable local site and run `php artisan capell:theme-foundation-demo --sites="Disposable demo" --url="https://demo.test"`. Review the target name, URL and languages before running it.

An unscoped run is refused when any site already exists, even with `--force`; an empty installation can create its first Demo site. A named existing target receives demo pages while retaining its theme, enabled state, site translations and domains. Scoped setup writes fictional demo pages, sections and demo layouts. It also fills the site recovery page while that still has its first text, so prefer a new disposable target.

Only combine an explicit `--sites` target with `--force` after reviewing the overwrite: it selects this theme, enables the site, and replaces the requested language domains using `--url`. The title and other words of the site stay. Omitted `--languages` uses the default language; other domains remain.

When the command makes the site, the first address of that site also opens the sample's home page. On a site that was there before, the home page stays as it is and the sample stands beside it. If a page of your own has the name of a sample page, yours stays, the sample's is not added, and the command names it.

Each site has demo sections of its own, so an edit on one site never shows on another. Repeating a scoped install refreshes each demo page, section and layout that nobody has changed since the demo wrote it. It leaves alone everything that was changed, and everything from a demo installed before this check existed; at the end the command says how many. To get the sample back, delete what you changed (the page, its demo layout or the section) and run the command again. This also means that a demo page, layout or section you deleted because you did not want it comes back on the next run, published; what you deleted stays in the bin.

Foundation retains its existing singular options: use `--site="Disposable demo" --language=en --base-url="https://demo.test"` with `capell:theme-foundation-demo`; repeat `--site` and `--language` for additional targets and languages. Other theme commands accept comma-separated `--sites` and `--languages` with `--url`.

The example uses Agency. For another theme, use its demo command from that package README with the same explicitly reviewed options. Foundation supplies the shared installer to all theme demo actions. CLI automation should treat refusal as a failed command and supply a target; do not add `--force` to bypass the scope requirement.

The initial scope check runs before theme, language, site or content writes. It prevents accidental unscoped changes; it is not a transaction or a rollback system. A later content failure can leave a scoped target partly seeded, so review and repeat only on a disposable site.

When installing several named targets together, domain paths include each site's name from the first run, after any language prefix. Repeating the same reviewed target, language and URL options keeps those domain paths stable.

The optional `--profile` flag changes the shared theme's active preset. That can affect other sites already using that theme even when their site configuration is preserved; use private Preview or an isolated installation when evaluating a preset against existing public content.
