# Memml Calendar Roadmap

This is the source of truth for planned product work. It prioritizes the needs
of small nonprofit organizations: simple administration, dependable public
calendars, accessible visitor experiences, and minimal technical maintenance.

## How to use this roadmap

- The item marked **NEXT** is the default item to implement when a request says
  "work on the next roadmap item."
- Work items in each milestone are ordered by priority and dependency.
- Mark an item **DONE** only when its implementation, relevant tests, and
  documentation are complete.
- When an item is completed, add its completion date and move **NEXT** to the
  first remaining item.
- If priorities change, update this document before beginning the replacement
  work so there is still exactly one **NEXT** item.

Status values: **NEXT**, **PLANNED**, **DONE**, and **DEFERRED**.

## Product principles

1. **Admin first.** A nonprofit should configure the plugin once under
   Settings, add a Memml block or a plain shortcode, and get the intended
   result without learning shortcode properties.
2. **Useful defaults.** Blocks inherit site settings unless an editor makes an
   intentional exception. Existing explicit block and shortcode values remain
   backward compatible.
3. **Progressive disclosure.** Common choices stay simple; technical and
   unusual options stay in an Advanced section.
4. **Trust and accessibility.** Feed health, stale data, errors, and visitor
   controls should be understandable and accessible.
5. **Low maintenance.** Prefer capabilities that do not require a nonprofit to
   duplicate Memml data or regularly repair its WordPress configuration.

## Configuration model

Public display configuration follows this precedence:

1. Valid visitor state in a shared URL
2. Explicit block or shortcode override
3. Feed-specific admin preference, when available
4. Site-wide admin preference
5. Plugin default

New blocks should use site settings by default. Shortcode properties remain
supported as advanced overrides, but the primary documentation and onboarding
should show shortcodes without properties.

## Upstream Memml changes to know about

### Memml public page addresses are moving (planned 2026-11-08, not yet shipped)

Memml plans to move every organization's public pages under the organization
key, alongside a new hub page at `https://memml.com/<organization_key>`. This is
slice 7 of Memml's self-service home (Memml roadmap M12 phase 4). It has not
shipped; today's addresses remain live until it does.

| Today | Planned |
| --- | --- |
| `/calendar/<key>`, `/calendar/<key>/<event>` | `/<key>/events`, `/<key>/events/<event>` |
| `/calendar/<key>/<event>/rsvp` | under `/<key>/events/<event>` |
| `/volunteer/<key>/...` | `/<key>/volunteer/...` |
| `/donate/<key>` | `/<key>/donate` |
| `/portal/<key>` (membership levels and sign-up) | `/<key>/join` |
| `/portal/<key>` (a person's own records) | `/<key>/portal` |

What the plugin needs to know:

- **No code change is expected.** The plugin renders the page URLs each feed
  supplies and never builds Memml page URLs itself; keep it that way. When the
  move ships, the `url`, `calendar`, `volunteerSignupUrl`, RSVP, and similar
  fields switch to the new addresses in the same Memml release.
- **Old addresses redirect permanently,** so links in cached feed data and in
  pages already served keep working.
- **Feed endpoints do not move.** `/api/public/v1/<key>/...` stays where it is,
  so the connection test and every feed request are unaffected.
- **When it ships:** update any documentation or examples that show the old
  page addresses, and re-run the smoke test against a live organization to
  confirm the new links. Test fixtures that hard-code old-style URLs (for
  example the RSVP link in `tests/wp-env-smoke.php`) remain valid as fixtures
  but may be refreshed to the new shape.
- Memml's planned new feeds for the 0.8 milestone are listed in Memml's
  `docs/features/public-feeds.md` under "Planned with the self-service home".

## Roadmap summary

| ID | Milestone | Status | Outcome |
| --- | --- | --- | --- |
| RM-001 | 0.5 Admin-first controls | **DONE** | Complete the site-wide display defaults and inheritance model. |
| RM-002 | 0.5 Admin-first controls | **DONE** | Let administrators choose which visitor controls are available. |
| RM-003 | 0.5 Admin-first controls | **DONE** | Add practical content and action visibility preferences. |
| RM-004 | 0.5 Admin-first controls | **DONE** | Reorganize settings and add a live calendar preview. |
| RM-005 | 0.5 Admin-first controls | **DONE** | Add a small set of safe appearance presets. |
| RM-015 | 0.6 Reliability | **DONE** | Keep page caches from serving outdated Memml content. |
| RM-016 | 0.6 Reliability | **DONE** | Show multi-day events across every day they run. |
| RM-006 | 0.6 Reliability | **DONE** | Show clear feed health and targeted refresh controls. |
| RM-007 | 0.6 Reliability | **DONE** | Add useful, customizable empty states and calls to action. |
| RM-020 | 0.6 Reliability | **DONE** | Open calendars in List view on phones instead of a clipped month grid. |
| RM-008 | 0.6 Reliability | **DONE** | Support delegated calendar management and improve onboarding. |
| RM-021 | 0.7 Visitor experience | **DONE** | Fit Month view on phones with a compact grid and day list. |
| RM-009 | 0.7 Visitor experience | **NEXT** | Add a mobile-friendly chronological agenda view. |
| RM-010 | 0.7 Visitor experience | **PLANNED** | Add headings, introductions, and optional destination links. |
| RM-011 | 0.7 Visitor experience | **PLANNED** | Add simple search and high-value visitor filters. |
| RM-012 | 0.7 Visitor experience | **PLANNED** | Add appropriate Event structured data for search engines. |
| RM-013 | 0.7 Visitor experience | **PLANNED** | Reduce initial markup while preserving no-JavaScript navigation. |
| RM-014 | 0.7 Visitor experience | **DONE** | Show Memml RSVP actions and keep a link to the Memml event page. |
| RM-017 | 0.8 Getting involved | **PLANNED** | Add a Get involved block of the organization's Memml destinations. |
| RM-018 | 0.8 Getting involved | **DONE** | Add a Sponsors block that recognizes a project's paid sponsors with their logos. |
| RM-019 | 0.8 Getting involved | **PLANNED** | Add a Join block that lists membership levels with join links. |
| RM-022 | 0.8 Getting involved | **DONE** | Add a Fundraising block that shows a project's progress toward its goal. |
| RM-023 | 0.8 Getting involved | **DONE** | List a project's donors after its sponsors in the Sponsors block. |
| RM-024 | 0.8 Getting involved | **DONE** | Show a Donate and a pledge button together, each with its own note. |

## 0.5 — Admin-first controls

### RM-001 — Complete site-wide display defaults

**Status:** DONE

**Completed:** 2026-09-01

Add administrator preferences for the choices that currently require block or
shortcode configuration:

- Initially selected calendar: Events or Volunteer Opportunities
- Initially selected list filter: Upcoming or Past
- Maximum items in list view, where `0` means all items
- Existing initial view, list style, and subscription preferences remain in the
  same unified display-default model
- Optional Events and Volunteers overrides should be presented only if they can
  remain easy to understand; otherwise defer them until real demand is clear

Blocks must offer **Use site setting** for every inherited preference. Existing
blocks and shortcodes with explicit values must continue to render unchanged.

**Completion criteria:** Sanitization, defaults, rendering resolution, block
controls, backward compatibility tests, README usage, and WordPress readme usage
are all updated.

### RM-002 — Control the visitor toolbar

**Status:** DONE

**Completed:** 2026-09-01

Add admin defaults, with block overrides, for:

- List/Month switcher
- Upcoming/Past switcher
- Events/Volunteer Opportunities switcher on the combined calendar
- Subscription row

When a switcher is disabled, render only the administrator-selected state where
practical. Preserve accessible links and shareable state for enabled controls.

### RM-003 — Control visible content and actions

**Status:** DONE

**Completed:** 2026-09-01

Start with the controls most likely to simplify a small organization's calendar:

- Images
- Descriptions
- Item count
- Details dialog
- Venue and cost
- Volunteer availability
- Cancelled events
- Registration, Join online, volunteer signup, and add-to-calendar actions

Use sensible enabled defaults and group related controls. Avoid turning the
settings screen into a template builder.

### RM-004 — Improve settings information architecture and preview

**Status:** DONE

**Completed:** 2026-11-08

Organize the admin experience into clear sections:

- Connection: organization key, Test connection, and the Advanced base URL
- Calendar display: initial calendar, view, list filter, list limit, visitor
  toolbar, and subscription row
- Content and actions: the existing content and action preferences
- Appearance: list style, with a note that calendars inherit the theme; the
  presets themselves remain RM-005
- Status: cache explanation, the feeds this site reads, and Clear cached data;
  per-feed health cards remain RM-006

Add a server-rendered preview beside the settings. It previews the Memml
Calendar, Memml Events, or Memml Volunteers block with the saved connection and
the display, content, action, and appearance choices currently in the form,
updating before they are saved. It renders in an isolated frame with the
calendar's own assets and the theme's global styles, so preview navigation
never changes the settings page URL.

Clearly explain that changes affect blocks and shortcodes using site settings,
while explicit block or shortcode choices keep their values. Each preference
section has a Reset section to defaults action that restores that section's
defaults in the form and updates the preview; Save Changes applies them.

**Completion criteria:** Sectioned settings page, preview endpoint restricted to
administrators with a nonce, preview options that never persist, per-section
reset, unit tests for preview option resolution and section defaults, README,
readme.txt, and settings-page help are updated. Saved option names and values
remain unchanged.

### RM-005 — Add safe appearance presets

**Status:** DONE

**Completed:** 2026-11-08

Provide a limited set of theme-friendly choices in the Appearance settings
section:

- Accent color: the default blue or a custom color, with readable button text
  chosen automatically
- Palette: Light (the current look), Neutral (soft gray surfaces), or Theme
  colors (text and borders follow the theme, with lightly tinted surfaces and a
  dialog that uses the theme's base and contrast colors when available)
- Comfortable or compact spacing
- Rounded or square corners
- Wide or compact card images; hiding images remains the Content and actions
  Images preference rather than a second control

The defaults reproduce the current appearance and markup exactly. Presets set
the existing CSS custom properties at zero specificity, so theme rules and
custom-property overrides continue to win. They apply to the calendar, events,
volunteer, and committee blocks and the settings preview. Presets are
site-wide; per-block appearance overrides are deferred until demand is clear.
Do not add fine-grained typography or arbitrary CSS editors.

**Completion criteria:** Sanitized settings with defaults, Appearance section
controls included in Reset section to defaults and the live preview, renderer
classes and accent CSS, unit tests for sanitization, classes, and accent
contrast, README, and readme.txt are updated.

## 0.6 — Reliability and day-to-day administration

### RM-015 — Page-cache compatibility

**Status:** DONE

**Completed:** 2026-09-27

Full-page caches can keep serving a rendered Memml calendar long after the feed
changes. LiteSpeed Cache's default public lifetime is a week, which hid new
volunteer opportunities on a live site for days.

- A page that renders a Memml block or shortcode asks LiteSpeed Cache to keep
  it no longer than the feed data it shows stays fresh, and much less while
  Memml is unavailable or stale data is shown. It never lengthens a shorter
  lifetime the site has configured.
- Those pages carry a `memml` LiteSpeed cache tag. Clear cached data and any
  change to Memml Calendar settings purge the tagged pages.
- A `memml_page_cache_ttl` filter adjusts or disables the requested lifetime.
  `memml_page_cache_limit` and `memml_page_cache_purge` actions let sites
  connect other page caches.

**Completion criteria:** Lifetime calculation, LiteSpeed tagging, purge on
clear and settings changes, unit tests, README, readme.txt, and settings-page
help are updated.

### RM-016 — Multi-day events

**Status:** DONE

**Completed:** 2026-11-08

Memml events and volunteer opportunities can run across several days, but the
plugin treated every item as happening only on its start day. Match memml.com's
own date rules, where an all-day item's end is the midnight after its last day:

- Date labels show the first and last day of a multi-day item, and a timed
  item shows its start and end day with their times.
- Month view places a multi-day item on every day it runs, across month
  boundaries, with continuation days showing All day or the end time.
- An item stays in Upcoming, and keeps its timely actions, until its last day
  has passed in the organization timezone.
- The Google add-to-calendar link uses organization-local dates and the feed's
  exclusive all-day end, so multi-day all-day events are not one day too long.

**Completion criteria:** Renderer changes, unit tests for labels, month
placement, Upcoming/Past, and Google links, README, and readme.txt are updated.

### RM-006 — Feed status and refresh tools

**Status:** DONE

**Completed:** 2026-11-08

Show separate Events and Volunteers status cards with organization, timezone,
item count, last successful refresh, fresh/cached/stale state, and the latest
recoverable error. Add per-feed refresh and Refresh all actions. Use plain
language rather than cache implementation terminology.

- Status is read from the saved copy without contacting Memml, in five plain
  states: Up to date, Due for a check, Showing an older copy, Not available,
  and Not loaded yet. A failed check records when it happened.
- A Committees card appears once a page has shown the committees feed.
- Refresh checks Memml right away and keeps the saved copy when Memml cannot
  be reached; it replaces Clear cached data, which discarded that copy. Both
  refresh and saving settings still purge supported page caches.

**Completion criteria:** Feed status and refresh in the feed client, status
cards and refresh actions on the settings page, unit tests for each state,
refresh selection, and plain-language descriptions, README, readme.txt, and
settings-page help are updated.

### RM-007 — Empty states and calls to action

**Status:** DONE

**Completed:** 2026-11-09

Add an Empty calendars settings section with separate Events and Volunteer
opportunities choices for what visitors see when a calendar has nothing
upcoming:

- Show the standard message (default; markup unchanged)
- Show my message: a plain-text message with an optional link (address and
  link text, defaulting to Learn more). A blank message keeps the standard
  wording with the link.
- Hide the calendar

Rules:

- "Nothing upcoming" means no Upcoming items after the Cancelled events
  preference. A calendar fixed to the Past list (Past filter, List view, both
  switchers hidden) uses its past items instead.
- My message replaces the Upcoming list's empty message and the message shown
  when the feed has no items at all, and appears above Month view when nothing
  is upcoming. Past list messages are unchanged.
- Hide renders nothing for visitors. On the combined calendar a hidden feed is
  dropped from the Events/Volunteer switcher, and the calendar renders nothing
  only when both feeds are hidden. The block editor and settings preview show
  an editors-only note instead of a blank space.
- A temporarily unavailable feed (Memml unreachable with no saved copy) always
  shows the calm unavailable notice, never the custom message, and is never
  hidden. An older saved copy counts as normal data.
- Blocks offer Use site setting plus their own message and link, where blank
  fields fall back to the site message for that feed. Shortcodes accept
  `empty_state`, `empty_message`, `empty_link_url`, and `empty_link_label`.
- The settings preview can show the calendar with nothing upcoming.

**Completion criteria:** Sanitized per-feed settings with defaults, a resettable
and previewed settings section, renderer behavior for each mode and for
unavailable feeds, block controls and shortcode properties, unit tests for
sanitization, resolution, rendering, and backward compatibility, README,
readme.txt, and settings-page help are updated.

### RM-020 — Phones open in List view

**Status:** DONE

**Completed:** 2026-11-14

Prioritized 2026-11-14 ahead of RM-008 because visitors on live sites are
affected. The month table has a `38rem` minimum width inside a horizontal
scroll region, so on a phone roughly Thursday through Saturday are cut off with
no visible cue to scroll. Weekend events, common for nonprofits, are the ones
hidden.

- On narrow viewports, a calendar whose initial view is Month opens in List
  view instead. The breakpoint is screens narrower than 42rem (672 pixels):
  the month table's 38rem minimum width plus typical theme padding.
- Valid visitor state in a shared URL still wins: a link with the Month view
  parameter opens Month, and a visitor can still choose Month from the
  List/Month switcher when it is shown.
- The choice is made in the browser (CSS and the existing script), never by
  server-side device detection, because full-page caches would otherwise serve
  the phone markup to desktop visitors.
- A calendar fixed to Month (List/Month switcher hidden) currently renders only
  the month layout. It must also render the List layout so phone visitors are
  not left with the clipped grid and no way out.
- Add a Calendar display preference, "Month view on phones", with *Switch to
  List* (default) and *Keep Month*, plus a block override and a shortcode
  property. Keep Month preserves today's behavior exactly.
- No-JavaScript visitors on phones get List view through CSS; the switcher's
  real query-string links keep working. Without JavaScript the switcher still
  marks Month as the current view on phones.
- The settings preview shows the wide-screen layout unless Show at phone width
  is checked, which narrows the frame to 375 pixels.

**Completion criteria:** Settings sanitization and default, renderer output for
fixed-Month calendars, CSS and script behavior, block control and shortcode
property, unit tests for resolution and backward compatibility of explicit
`view` values, a Playwright test at a 375px viewport asserting the calendar
does not scroll horizontally on first load and that a shared Month link still
opens Month, settings preview support, README, readme.txt, and settings-page
help are updated.

### RM-008 — Delegated management and onboarding

**Status:** DONE

**Completed:** 2026-11-14

Introduce a dedicated `manage_memml_calendar` capability that can be assigned to
an Events or Communications Manager without granting all administrator powers.
After a successful connection, show the organization name, timezone, available
feeds, a preview action, and copyable basic shortcodes without properties.

Scope refined 2026-11-14:

- **Capability.** Users with `manage_options` always have
  `manage_memml_calendar`. It is granted at runtime rather than stored on
  roles, so updates need no migration and uninstall leaves nothing behind. A
  role-editor plugin or `add_cap()` can grant it to any role or user, and an
  explicit grant or denial on a role or user wins.
- **Editors switch.** Small organizations rarely run a role-editor plugin, so
  an administrator-only Connection setting, *Let Editors manage Memml
  Calendar* (off by default), grants the capability to the Editor role.
- **What managers can do.** The settings page and menu item, saving settings,
  Test connection, Refresh and Refresh all, the settings preview, and the
  setup notice require `manage_memml_calendar` instead of `manage_options`.
- **What stays with administrators.** The organization key, Memml base URL,
  and Editors switch are shown read-only to managers who are not
  administrators, and saving keeps their stored values. WP-CLI and code with
  no logged-in user can still change them.
- **Onboarding.** Once a key is saved, the Connection section shows a
  Connected panel: organization name, timezone, each available feed with its
  item count, a Preview your calendar action, and copy buttons for
  `[memml_calendar]`, `[memml_events]`, `[memml_volunteers]`, and
  `[memml_committees]` when the committees feed has loaded. It replaces the
  separate Adding a calendar to a page section. If Memml has not been checked
  since the key changed, opening the settings page loads the Events and
  Volunteer opportunities feeds once. When the check fails, the panel says so
  in plain language instead.
- **Test connection** reports the organization, timezone, and the number of
  events and volunteer opportunities.

**Completion criteria:** Capability filter and checks, option-page capability,
read-only connection fields with sanitize protection, Editors switch, Connected
panel with copy buttons, richer Test connection result, unit tests for
capability grants, protected sanitization, and the connection summary, wp-env
smoke coverage for an Editor with and without the switch, README, readme.txt,
and settings-page help are updated.

## 0.7 — Visitor usefulness and reach

### RM-021 — Phone-friendly Month view

**Status:** DONE

**Completed:** 2026-11-14

Follows RM-020 so visitors who choose Month on a phone get a grid that fits
instead of one that scrolls sideways.

- Below the RM-020 breakpoint, Month view becomes a compact seven-column grid
  with day cells of at least 44px that fits the screen without horizontal
  scrolling. Days show a dot or count instead of entry titles.
- Beneath the grid, the month's items are listed grouped by day, reusing the
  existing list items and details dialog. Day cells link to their day's group,
  so the layout works without JavaScript; with JavaScript, choosing a day
  highlights and scrolls to it.
- Multi-day items mark every day they run, following the RM-016 rules.
- Day cells have accessible names that include the date and item count.
- Desktop Month view is unchanged.

Build the day-grouped list so RM-009 can reuse it, and revisit whether RM-020's
"Keep Month" choice should then default to the phone-friendly grid.

Implementation notes 2026-11-14:

- Every Month grid gets the compact phone layout, so "Keep Month" now means
  Month view with the compact grid on phones. The site default stays *Switch
  to List*, because List view shows item details without a tap; changing that
  default is a product decision left open.
- Only days with items are links; quiet days stay plain numbers. Busy days
  show up to three dots, hollow for cancelled or postponed events, and a plus
  sign for more than three items.
- The day list repeats each grid item in the List view style. Measured on the
  browser fixture, that adds about 70 bytes per item after gzip, so it is not
  trimmed.
- On phones the script removes the grid's scroll-region tab stop, since the
  grid no longer scrolls; wide screens keep it. Choosing a day is cleared
  when the month changes.
- `tests/e2e/month-phone.html` is generated from renderer output by
  `composer fixtures`, and a unit test fails when it is out of date.
- The day list lives inside each month panel, so month navigation shows and
  hides it with the grid. Items follow the List view style (cards or rows),
  with h5 titles under h4 day headings, and open the same details dialog.
- With JavaScript, choosing a day focuses its group without changing the URL
  hash, so Back still leaves the page. Without JavaScript the link jumps to
  the group, which `:target` highlights.
- The live region counts grid entries only, not their copies in the day list.
- `group_month_days()` and `render_day_list()` in the renderer are the pieces
  for RM-009 to reuse.

Follow-up from multi-width testing 2026-11-14 (five bundled themes, 320–1440px,
normal and 150% text, including a two-column layout):

- The compact grid now follows the month calendar's own width through a
  `memml-month` container query instead of the viewport. The full grid's
  min-width and the query threshold are both `max(38rem, 560px)`, so the full
  grid never scrolls sideways: narrow columns on wide screens get the compact
  grid, themes with a 62.5% root font size (Twenty Twenty) still compact on
  phones, and larger text compacts sooner. The *Switch to List* default stays
  viewport-based at 42rem, since it is about phones.
- The scroll-region tab stop now follows real overflow (ResizeObserver)
  rather than the phone media query.
- Item text (cards, rows, month entries, dialog) uses `overflow-wrap:
  anywhere`, fixing compact rows that overflowed 320–390px phones on long
  words. Buttons and badges keep whole words.
- Switchers wrap, and on small phones (30rem) their buttons share a row. The
  month heading may wrap with very large text. The details dialog uses
  border-box sizing so it fits 320px screens in themes without a global
  box-sizing reset.
- Remaining at 150% text on 320–390px: Twenty Twenty itself scrolls sideways
  with no calendar on the page.

**Completion criteria:** Renderer and CSS for the compact grid and day list,
script enhancement, unit tests for day grouping including multi-day items,
Playwright tests at a 375px viewport for no horizontal scrolling and
keyboard/no-JavaScript day navigation, README and readme.txt are updated.

### RM-009 — Agenda view

**Status:** NEXT

Add a chronological agenda layout optimized for phones and modest event volumes.
It must support the existing date rules, actions, accessible controls, block
preview, and shared URLs. Reuse the day-grouped list built for RM-021.

### RM-010 — Calendar context and destination links

**Status:** PLANNED

Allow an optional inherited heading, short introduction, and destination link
such as View all events or Learn about volunteering. Maintain appropriate
heading hierarchy when embedded in a page.

### RM-011 — Search and simple filters

**Status:** PLANNED

Begin with feed data that already exists:

- Keyword search across title and description
- Online or in-person events
- Volunteer opportunities that still need people
- Date range

Do not add category filtering until the Memml public feeds provide a stable
category contract.

### RM-012 — Event structured data

**Status:** PLANNED

Emit valid Event structured data when the feed contains enough information.
Handle cancelled and postponed states correctly, avoid duplicating structured
data for the same event on a page, and add validation-focused tests.

### RM-013 — Reduce initial calendar markup

**Status:** PLANNED

Avoid rendering every feed, period, and layout into hidden initial markup. Keep
the current real query-string links as the no-JavaScript path, then progressively
enhance visitor changes. Measure the markup reduction and preserve accessibility,
shareable URLs, and stale-cache behavior.

### RM-014 — RSVP actions and Memml event page links

**Status:** DONE

**Completed:** 2026-09-05

Render the `rsvp` object Memml's public events feed supplies for organizer-
advertised RSVPs: a primary RSVP action with the organizer's capacity wording
while RSVPs are open, and a Full or RSVP closed status once they are not. RSVP
can coexist with registration, Join online, and volunteer signup actions.

Always provide a path to the Memml event page. A View event page link appears
on cards, rows, month entries, and the details dialog, and is kept for past
events after the timely actions expire.

Both are site-wide action preferences with block overrides and `show_rsvp` /
`show_event_page` shortcode properties, enabled by default. The details dialog
names an explicit RSVP deadline. Cancelled events omit sign-up actions.

Completed alongside: a rows-layout and dialog consistency pass — stacked
when/where/cost lines, add-to-calendar links under the description, a
fixed-width right-aligned column reserved for calls to action and the event
page link, cost shown as a tag, and a rule separating dialog actions — so items
with different content share one shape.

## 0.8 — Getting involved

Planned 2026-11-08 alongside Memml's self-service home (Memml roadmap M12
phase 4). The organization's own website stays its home page; these blocks are
how the things a visitor can do with the organization (volunteer, give, join,
see their own records) reach it. Each block depends on a Memml public feed,
recorded in Memml's `docs/features/public-feeds.md`, and cannot start until
its feed ships. As with existing feeds, the plugin never builds Memml page URLs
itself; it uses the URLs each feed supplies, so Memml can move its public pages
(planned: under `memml.com/<organization_key>`) without breaking a site.

### RM-017 — Get involved block

**Status:** PLANNED

**Depends on:** Memml `organization.json`.

Render the organization's public Memml destinations as a row or grid of
buttons, each with its label and short line from the feed: Events, Volunteer,
Donate, Join, My portal, and the Memml hub page. Show only the destinations the
feed lists, since Memml lists only what the organization actually uses. My
portal is a plain link; signing in always happens on Memml, never in a form on
the WordPress site. Administrators can hide individual destinations site-wide,
with block overrides. Consider using the same feed for RM-010's optional
destination links.

**Completion criteria:** block and shortcode, site-wide visibility settings
with block overrides, an accessible empty state when the feed lists nothing,
caching consistent with the existing feeds, tests, README and readme.txt usage.

### RM-018 — Sponsors block

**Status:** DONE — completed 2026-12-25

**Depends on:** Memml `projects.json`, live 2026-12-25.

The Memml Sponsors block and `[memml_sponsors project="…"]` show one project's
sponsors in the feed's order, under a heading for each level: the logo, or the
name when there is none, linked to the sponsor's website. A Become a sponsor
button appears while the feed supplies the sign-up address. The project is the
only setting. This replaces the plan for a `sponsors.json` feed limited to
sponsors with a "Logo on website" benefit: Memml now lists every Paid sponsor
unless it is marked "Don't list publicly", and the block shows exactly that list.

### RM-023 — Donors in the Sponsors block

**Status:** DONE — completed 2026-12-26

**Depends on:** `donors` in Memml's `projects.json`, live 2026-12-26.

Donors follow the sponsors, as plain names in the feed's order, under the feed's
own heading for each giving level. There is no setting here: Memml decides whether
donors are listed, their order, and how each name reads. A feed without `donors`
shows sponsors as before.

### RM-019 — Join block

**Status:** PLANNED

**Depends on:** Memml `membership-levels.json`.

List the organization's public membership levels with price, term, a short
benefit summary, and a Join button to the level's Memml sign-up URL. The block
renders nothing (and says why to editors only) when the organization is not
advertising joining.

**Completion criteria:** block and shortcode, card and list layouts consistent
with existing list styles, editor-only notice when membership is not
advertised, tests, README and readme.txt usage.

### RM-022 — Fundraising block

**Status:** DONE — completed 2026-12-25

**Depends on:** Memml `projects.json`, live 2026-12-25.

The Memml Fundraising block and `[memml_fundraising project="…"]` show one
project's name, the amount raised and pledged, the bar when there is a goal, the
date, the button, and the note, worded as in Memml's own preview. The project is
the only setting. When the feed has nothing for the project, visitors see
nothing and signed-in editors see why, on the page as well as in the editor. The
saved copy of every feed is now limited to seven days from Memml's last answer.

### RM-024 — Both buttons in the Fundraising block

**Status:** DONE — completed 2026-12-28

**Depends on:** `actions` in Memml's `projects.json`, live 2026-12-27.

A project can ask for donations, pledges, both, or neither. The block shows every
entry in `actions`, in the feed's order, with each note directly under its own
button. An entry with a note and no address, such as how to give by check, shows
the note alone. An empty list shows neither. There is no setting here. A feed
without `actions` still shows its single `action` and `note`.

## Deferred until demand is demonstrated

- Multiple Memml organizations on one WordPress site
- Importing or synchronizing Memml records into WordPress posts
- Detailed analytics dashboards; lightweight action hooks may be considered
  earlier when an integration needs them
- Administrator-configurable cache lifetimes and failure backoff
- Per-block or per-shortcode appearance overrides; the site-wide Appearance
  presets and theme CSS cover them in the meantime
- Built-in integrations for page caches other than LiteSpeed Cache, such as
  WP Rocket, W3 Total Cache, or host-level caches; the `memml_page_cache_limit`
  and `memml_page_cache_purge` actions cover them in the meantime
- Complex taxonomies and location management
- A full template builder or arbitrary CSS editor
