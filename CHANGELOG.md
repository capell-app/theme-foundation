# Changelog

All notable changes to `capell-app/theme-foundation` will be documented in this file.

## Unreleased

- `capell:install --demo` adds the theme's sample pages again. Before, the site had only a home page that says it is being prepared.
- A preview of another theme shows that theme's own header and footer in its own style. Before, the page kept those of the site's theme, without their styles. The site's words, menus and contact details stay, and so does a header or footer of your own that no theme brought.
- On a phone and a tablet the logo starts on one line with the page below it. It stood up to 10 pixels further left.
- The picture at the top of a page is fetched at once when it stands in a default widget or a banner image, as on the starter home page. It came last, after the fonts. Pictures further down still wait until somebody scrolls to them.
- The visual editor shows Foundation's buttons, bands and text in the colours you choose before you save them.
- The footer section breaks a long email or web address in its links the same way. It ran into the column beside it.
- A long email or web address stays inside its column of the footer, in every theme that uses this footer. On a phone it ran off the screen. It goes onto the next line after an @, a dot or a slash where there is room.
- Links can be read on a light page when the accent colour is pale. They take a darker shade of it. Buttons and highlights keep the colour you chose, and an accent that reads well stays as it is. A theme built on Foundation keeps the link colour it has.
- The dates in a list of articles, as cards and in a sidebar, are in the language of the page. A German page said "20 Dec 2026". Needs Core 1.0.100 or later.
- Closing an enlarged picture with Escape right after an arrow key puts the keyboard back on the picture you opened. On a slow page the keyboard could lose its place.
- Whatever a page shows after its footer can be seen again. The colour of the footer lay over it.
- A theme whose header or footer is dark in light mode too can say so with `shell-is-dark`, and gets the site's logo for dark backgrounds there.
- A white logo no longer disappears in dark mode when it is the site's only logo. It got a white plate behind it; now a logo gets a plate only when its own colours need one.
- A theme's own footer keeps its colours when you turn off the line above it. It fell back to the pale footer of the default theme.
- The suggestions on a not-found page line up with the text above them.
- The contact section shows your opening hours and how soon you answer beside the address, once you fill them in.
- The header, the opening, tiles, lists and the contact section can be filled in from the editor. Values the editor has no field for are kept, in the footer too.
- On the not-found page the notice strip and the footer reach both edges of the window. On a short page the colour of the footer runs to the foot of the window.
- In a row of short facts, a title without a value shows as the fact itself. It was a small label with nothing below it.
- An error page without suggestions no longer shows an empty stripe above the footer. This holds for every theme.
- Foundation no longer brings the sample photographs for education and healthcare, which no theme shows. Photographs already published on a site stay there.
- Titles and summaries in lists and search results stand on lines of their own again, and buttons in the modern price table have their full width.
- A social link whose icon is not on the site shows the name of the network. It was an empty box.
- Sections made for another theme are drawn in the colours and fonts of the theme in use, on wide and narrow screens and in dark mode. Run the front-end build once after updating to get these styles.
- A theme's demo no longer writes a theme on the layouts it makes, so its pages follow the theme of their site.
- A starter theme that you add after Foundation brings the photographs of its demo. Its sample home page had an empty space at the top.
- The photograph at the top of the sample home page shows again on a site where the demo was installed with an earlier release. Run `php artisan vendor:publish --tag=capell-theme-foundation-assets --force` once to get it.
- The language menu in the header leaves a flag out when its file is not on the site, as the footer does. Before, it showed a broken picture.
- Schibsted Grotesk has its name in the list of body fonts. Before, the list showed a code.
- The opening hours widget shows its own picture in the Add widget window.
- `:name` in the footer copy is the business name from the Site screen, or the site's title when no business name is filled in. It was the site's internal name.
- Escape closes an open menu in Safari older than 15.4 too, also when the focus is outside the menu.
- The footer offers the other languages of a page again, on a site with more than one. A flag is left out when its file is not on the site.
- The header keeps its side space on tablets and phones, so the site's name no longer touches the edge of the window on a site with its own Tailwind build.
- Steps, figures and features follow the layout chosen for them. Before, steps always ran down the page and figures always across. Steps with nothing chosen now run across on a wide screen; choose **Vertical** to keep them down the page. A feature list saved as **Vertical** now runs down the page; choose **Horizontal** for the grid it was shown as.
- The site's name in the header and footer takes its colour from the header and footer. On a site whose own stylesheet loads last it stood in the brand colour.
- Quotes, steps, cards, questions, prices, figures, features, galleries and team lists show the text of each item whole, with its links, lists and paragraphs. A section in a gallery keeps its text beside its picture. Before, formatting was dropped, words ran together and an **&** came out as code.
- A contact section without a message for a missing form no longer breaks the page.
- A page type that links to the previous and next page opens again instead of answering with a server error.
- Quotes, steps, cards, questions, prices, figures, features, galleries and team lists show on the page again. With the faster view compiler on, they came out empty.
- A page shown with a theme that was never saved no longer ends in an error.
- Every page widget can be read in dark mode, in Foundation and in the themes built on it: titles, introductions, steps, quotes, prices, questions, cards and buttons take the theme's own colours. Before, they were dark grey on a dark page.
- On a widget with a background colour of its own, the title and text turn black or white, whichever is easier to read.
- The edges of buttons and question filters, and the dots under a carousel, are darker, so they are easier to find.
- The text under a widget's title, in a hero banner and in a call to action keeps its links and paragraphs.
- A theme built on Foundation shows its own heading face again. Foundation's default face covered it. A face you choose in Foundation's settings still comes first.
- Foundation has a new look of its own: deep aubergine and peach on white, with larger text. A colour or font you have set yourself still comes first, and the eight other looks keep theirs.
- The first steps on the dashboard have **Change the headline** and **Swap the photo** for the home page that setup made. Each is ticked when the page really shows another headline or another photo, and not when somebody only saves the page. The photo is asked only of people who may change the layout. Requires Capell Admin 1.0.96 or later.
- New Opening hours section: a table of your days and hours, with notes for visitors beside it.
- The footer can hold an address, opening hours and small print as well as links. You can edit it, and the opening hours, in the visual editor.
- Visitors no longer see notes meant for the owner, such as "No features added yet", in a block or section without items.
- A colour chosen in **Themes** for Foundation shows on the site. It was saved and did nothing. The primary colour also colours buttons and links while the accent is not chosen, and words and links turn light or dark when they could not be read on the page colour. A colour chosen in the visual editor still goes first. If you chose one there before, look at your site after updating.
- The button and the billing period in the price table follow the language of the page. They were always English.
- The first section puts your words on a panel over the picture. Features can be a strip of facts, a list of people or questions that open. A list can open each row on its date, with pictures beside it. One quote is set large.
- The presentation chosen for a Foundation section is now the one visitors see. The choice was saved but had no effect.
- On a phone the header keeps its main action beside the menu.
- The demo is a village reading room with real photographs.
- Body text in Foundation's sections is at least 16 px at every width, and links in its footer are 44 px tall. They were 14 px and 17 px.
- Three quotes in the proof band fill their rows. The third stood alone beside a gap.
- A theme demo keeps the port of the address it is given. Without it, a demo installed for `http://localhost:8000` opened the default site.
- Demo pages are named by their own title, without the site name, and no heading repeats the title that opens the page.
- Visitors no longer read about the system. A form or newsletter sign-up whose package is absent leaves no notice behind, sections drop labels such as "Features" and "Proof", and the empty and not found demo pages speak to the visitor.
- A page with a contact section or form that has no form chosen opens, and offers the contact link. It ended in a server error, first seen on the Knowledge demo's contact page.
- Headings no longer jump when their font arrives. The browser fetches the heading font Foundation shows before it draws the page.
- A before-and-after picture can be dragged again after the first time. The browser started dragging the photo instead.
- The shared phone menu closes with Escape and when a visitor chooses a link, and shows the pages under a menu item. Its corners follow the theme; they were square.
- A theme built on Foundation can ask for Foundation's script on every page (`uses_foundation_script`). Without it, sliders and menus of such a theme did not respond to a visitor.
- A page with a carousel opens when the carousel has a heading and no text, when an item has no picture, and when a picture's file is gone. An item without a picture shows its title.
- The modern widgets that list items, such as Card grid, Pricing table and Team members, show their items. They ended the page in a server error.
- A widget that lists child pages or the latest pages works whatever its key is.
- The fonts chosen in "Set up your site" are the ones visitors see. Foundation's own heading font used to win. A font chosen in the Foundation settings still comes first. A chosen body font, there or in setup, now sets the page's text; it was written into the page and never used.
- A new brochure site opens on a short home page that says the site is being prepared. It no longer gets a live Contact page with advice to the owner in it, or buttons and text that make promises for the business. Sites installed earlier keep what they have.
- A site keeps its own name, logo, menus, footer text, contact details and social links when the Business, Knowledge or Platform theme is applied. Those themes printed the header and footer of their sample company instead. Sample names and words now appear only on a demo site.
- The site's own stylesheet and scripts stay linked when a theme built on Foundation is applied, and the theme's own styles work without building the front end again. Each theme ships its stylesheet ready to use, and installing an extension publishes it.
- The call to action, hero, and pricing blocks print only what has been filled in. The invented saving on yearly prices, the price of 0 for a plan without one, and the sample side panels are gone.
- The theme form under Themes says which fonts and colours come from the Foundation settings, with a link to them. A font set there wins over the form, and nothing told you.
- Words stay readable when you choose a light background for a dark look, white included. They kept the pale colour of the look. A text or card colour set in the Foundation settings stays as it is.
- The picture of Foundation on the Themes screen comes with the package. A site that installed Foundation showed a broken picture.
- The header and footer show the logo that suits the colour behind it. In dark mode, a site without an inverted logo gets a white plate behind its ordinary one. A site with only an inverted logo gets a dark plate behind it on a light header.
- Links in a drop-down menu are readable in the dark version.
- Latest Articles and Popular Articles in a sidebar are one compact carousel of short rows. A title that is cut off unfolds on hover and keyboard focus.
- An article page shows one breadcrumb trail instead of two.
- Latest Articles no longer leaves out an article whose number happens to match the page being viewed.
- The main area uses the theme's page colour until a main background colour is chosen, so it matches the header.
- The `<x-capell::widget.page.pages>` list shows the pages chosen for the page a visitor is on. It used to add the ones chosen for every other page, and for drafts that were not published.
- Requires Layout Builder 1.0.67 or later, which lets the opening hours and the footer have fields of their own in the visual editor.
- Page lists, cards, banners and other widgets that show a picked page leave out the page's own text while its section is hidden in Layout Builder. A summary somebody typed, or text written for the card itself, stays. Needs Core 1.0.98.
- The social links in the footer stay while Socials is downloaded, added and turned off. Before, they left every page as soon as Composer had the files of Socials. While Socials is on, the footer shows the profiles that the owner shows there, with the words and icons they had.
- When a demo command makes a new site, the first address of that site opens the sample's home page. It answered "not found". A site that was there before keeps its first address as it is.
- The picture at the top of Foundation's demo home page shows again. Its address named a file that is not published.
- The links of the demo work on a site that stands under a path, such as `example.test/shop`, and in each language. They led to the root of the domain, where there was no page. A demo that is installed already keeps its old links; install the demo on a new site to get the new ones.
- Running the demo again keeps what you changed. Each site now has demo sections of its own, so an edit on one site no longer shows on another, and a second run refreshes only the sections, pages and layouts that nobody has touched. At its end the command says how many it left alone. Demos installed before this version stay as they are. `--force` no longer replaces the title and texts of the site, and the demo no longer resets the name, header, footer and colours of a theme that is already set up.
- Page lists, asset, accordion, carousel and navigation widgets show their content when `CAPELL_FOUNDATION_THEME_BLAZE_ENABLED` is on. They used to print nothing.
- Foundation renders the Livewire script tag without the visitor's session token when Frontend supports it, so pages that run Livewire (the Sitemap and the Blog index, for example) can be stored in the shared HTML cache. An older Frontend keeps the stock tag.
- Colours changed in the visual editor's theme rail now apply to Foundation sites and take priority over the matching Foundation colour settings. Only colours someone has changed in the rail count, so a site nobody has changed there keeps its look. Clearing a colour in the rail returns it to the Foundation setting, and saving the rail clears cached pages.
- The header shows **Log in** only on a site with a login page, and the account menu only on a site with an account page. Both used to link to an address that did not exist.
- A container hidden in Layout Builder no longer loads the sign-in menu script for the page.
- Footer blocks share the width and sit side by side, with one to five blocks. Footer tags are outlined instead of filled.
- Removed `capell:theme-migrate`, its rollback reports and the retired-theme doctor check. The 23 themes it moved sites off have been deleted, and no site used them.

- Eight new Theme Studio presets for Foundation: Newsprint, Zine, Gallery, Terminal, Edition, Night stage, Studio and Supper. Each sets the light and dark colours, display font, corner radius and density, and every text colour meets WCAG AA in both schemes. A preset fills in only the settings left at their defaults, so colours and fonts a site chose stay. The display font setting also offers Sora, Playfair Display, IBM Plex Mono and JetBrains Mono, which Foundation already ships.
- Foundation has a new default look: warm neutral greys in place of the teal palette, Schibsted Grotesk headings over Inter, one quiet button style with a tonal partner, crisp 1px borders and calmer type and spacing. Dark mode has its own warm near-black palette. Articles read in a centred column, an image that opens an article becomes a full-width lead image, and the header no longer breaks a one-word site name across two lines.
- Five Brand settings rebrand a site: light and dark accent colours (buttons, links, focus and highlights, with a readable label and a lighter dark-mode shade worked out for you), display font, corner radius and density (button and control height). Colours still on the old teal defaults move to the neutral palette when the settings migrate; colours a site chose stay.

- An upgrade from a release without the widgets table no longer stops before its migrations have run.
- A SiteSpec that chooses the Foundation theme now sets the primary action colour from its primary brand colour, when that colour keeps white button text and surface text readable.

- Moved the hard-coded English in the Foundation demo contact page, modern CTA section and kitchen-sink reference views into `capell-theme-foundation::demo` translation keys, with a guard test.

- Added the Foundation consent-embed component (`<x-capell-theme-foundation::consent-embed>`). It renders a third-party embed only when the active theme declares the source origin for that widget in `frontend['embedOrigins']`, and inserts the iframe only after the visitor presses a keyboard-operable load button. Visitors who never consent keep a fallback link.

- Hide stored container keys behind deterministic public presentation identifiers.

- Pass the Widget media owner through nested builder content rendering.

- **Important upgrade behaviour — footer containers become public:** the Foundation fallback footer, the affected legacy theme footer sections, and the Grounds and Switchboard custom footers now render the shared Layout Builder `footer` area. Editors who previously assigned a container to that area on any of the 23 affected themes will see its content become live immediately after upgrading. This is deliberate: existing containers are not hidden, unpublished, or gated behind a new setting.
- Added the closed, typed DesignSpec v1 contract with bounded validation, canonical JSON, and explicit compatibility readers.
- Added deterministic Foundation theme artifact compilation and validation without model-selected paths, dependencies, commands, or network access.
- Registered the `capell-theme` Project Build artifact handler through Core's public handler registry.
- Advertised the DesignSpec, compiler, and Project Build artifact capabilities in package catalogue metadata.
- Asset, accordion and carousel widgets leave out items visitors may not see: not published yet, expired, or from another site. Pages keep following their own rules.

### Upgrade note: a body font you chose now shows

- If **Body font** is set in the Foundation settings, your page text changes to that font with this update. It was saved before, and never used. To get the old text back, empty **Body font** and save.
- Fonts chosen in "Set up your site" before this update now show too, on headings and page text. To use another one, choose a **Display font** or a **Body font** in the Foundation settings.

## 2026-06-03

- Replaced the stub `FoundationThemeHealthCheck` with real Diagnostics probes: it now verifies the Foundation Theme Studio definition is registered, the required `frontend` and `layout-builder` packages are installed, and the published frontend asset manifest exists. The `critical` health check no longer reports green when the theme is broken.
- Rewrote the marketplace summary and the `capell.json` / `composer.json` descriptions to lead with the theme's role as the base every Capell site and child theme extends, and to describe the runtime design-token system and override contracts.
- Added a manifest/provider consistency test asserting the registered Theme Studio definition matches the `capell.json` theme key, `extends`, and package name.
