# Theme token reference

The public token contract is the set of fourteen CSS custom properties that blocks and presets read. A preset author sets these and nothing else; Foundation resolves them on `:root`, and `.dark:root` overrides them for the dark scheme. Blocks read them through `--capell-block-*` names with an inline fallback, so a block still renders when a theme sets none of them.

## The fourteen tokens

| Token                       | Value                                    | Default                                             | Dark scheme                                           |
| --------------------------- | ---------------------------------------- | --------------------------------------------------- | ----------------------------------------------------- |
| `--capell-surface`          | Colour of cards and panels               | White                                               | Set by the dark surface colour                        |
| `--capell-surface-muted`    | Colour of quiet bands and table stripes  | Light stone                                         | Set by the dark muted colour                          |
| `--capell-line`             | Colour of borders and rules              | Light stone                                         | Set by the dark border colour                         |
| `--capell-ink`              | Colour of headings and strong text       | Near black                                          | Set by the dark heading colour                        |
| `--capell-ink-muted`        | Colour of secondary text                 | Mid grey                                            | Set by the dark muted text colour                     |
| `--capell-accent`           | Colour of buttons, links and focus       | Near black, or the accent colour when one is chosen | The dark accent, else the accent lifted towards white |
| `--capell-accent-ink`       | Text colour on an accent fill            | Black or white, whichever contrasts more            | Recalculated for the dark accent                      |
| `--capell-radius`           | Corner radius, a length                  | `0.625rem`                                          | Same                                                  |
| `--capell-font-display`     | Heading font stack                       | Schibsted Grotesk                                   | Same                                                  |
| `--capell-density`          | Spacing multiplier, a unitless number    | `1.15`                                              | Same                                                  |
| `--capell-font-body`        | Body font stack                          | The brand profile's body font                       | Same                                                  |
| `--capell-measure`          | Width of a line of reading text, in `ch` | `68ch`                                              | Same                                                  |
| `--capell-shadow`           | Card elevation, a `box-shadow` value     | A soft two-layer shadow                             | `none`                                                |
| `--capell-heading-tracking` | Heading letter spacing, in `em`          | `-0.03em`                                           | Same                                                  |

Values are always CSS values: a colour, a length, a number or a stack, never a word such as `compact` or `medium`. Foundation turns each Theme Studio choice into its CSS value before it writes the token.

## Choices Foundation offers

| Setting                | Choices                                                                                                                      |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| Body font              | Catalogue faces that ship a font file, except code faces, plus the system font; empty uses the type pairing or brand profile |
| Reading width          | Narrow `60ch`, standard `68ch`, wide `80ch`                                                                                  |
| Shadow                 | None, soft, crisp                                                                                                            |
| Heading letter spacing | Tight `-0.03em`, snug `-0.015em`, normal `0em`, loose `0.02em`; empty uses the type pairing, then `-0.03em`                  |

A choice made in settings outranks a type pairing, and a pairing outranks the default. An unknown value falls back to the default.

## Which blocks read which token

Every Block Library block reads the colour, radius and density tokens it needs. The four newer tokens are read where they matter:

| Token                       | Read by                                                                                                                                                                                                                                          |
| --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `--capell-measure`          | Content, FAQ, Accordion and Tabs, the blocks that set long text                                                                                                                                                                                  |
| `--capell-shadow`           | No block. The highlighted Pricing plan keeps a fixed shadow in both colour schemes, so it is a documented exception. Foundation's own stylesheet reads it for cards, panels, forms, the header over the hero image and the scroll-to-top button. |
| `--capell-font-body`        | Content                                                                                                                                                                                                                                          |
| `--capell-heading-tracking` | The Content heading                                                                                                                                                                                                                              |

## Setting the tokens from a preset

A Foundation preset look lists Foundation settings, and `ResolveFoundationThemeTokensAction` applies them to every setting the editor has left at its default. To change a token from a look, name its setting: `body_font`, `measure`, `shadow` or `heading_tracking`. A look that names none keeps the defaults above. A shadow left unset follows the card style (none for the hairline card style, soft otherwise); a chosen shadow always wins. The dark scheme never needs its own shadow, because `.dark:root` already sets `none`.

## Colours from the visual editor's theme rail

A colour someone has changed in the visual editor's theme rail takes priority over the matching Foundation setting, in the light scheme only. Foundation reads only the colours saved for the Foundation theme, and the rail saves only colours that differ from the preset, so a site nobody has changed in the rail keeps its look. Clearing a colour in the rail returns it to the Foundation setting. Saving the rail clears cached pages.

| Rail colour | Foundation settings it replaces                                             |
| ----------- | --------------------------------------------------------------------------- |
| Primary     | `primary_action_color`                                                      |
| Accent      | `accent_color`                                                              |
| Neutral     | `muted_text_color`                                                          |
| Surface     | `page_background_color`, `header_background_color`, `band_background_color` |
| Foreground  | `heading_text_color`, `body_text_color`                                     |

The page uses only the resolved colour values. The rail's setting names and saved state never appear in it.

## Compiled design specs

A compiled theme extends Foundation, so Foundation's head still sets all fourteen tokens from Foundation's settings on a site that uses one. The artifact's own stylesheet writes only `--capell-density` and `--capell-radius` from its design spec, as a multiplier and a length. The other twelve keep the values Foundation's settings give them.
