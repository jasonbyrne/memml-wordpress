# Memml Calendar

Memml Calendar is a WordPress plugin that displays a nonprofit's public events, volunteer opportunities, project fundraising, and sponsors from [Memml](https://memml.com). It uses Memml's unauthenticated public feeds, stores no credentials, and renders dates in the organization's configured timezone.

## Requirements

- WordPress 6.6 or newer
- PHP 7.4 or newer
- A Memml organization with public feeds enabled

## Install from a release ZIP

1. Open the repository's **Releases** page and download the attached `memml-calendar-VERSION.zip` file. Do not download GitHub's automatically generated **Source code** archive.
2. In WordPress Admin, open **Plugins → Add New Plugin**.
3. Select **Upload Plugin**, choose the downloaded ZIP, and select **Install Now**.
4. When installation finishes, select **Activate Plugin**.
5. Open **Settings → Memml Calendar**.
6. Enter the Memml organization key and select **Test connection**. For example, the organization key in the URL below is `river-city-neighbors`:

   ```text
   https://memml.com/api/public/v1/river-city-neighbors/events.json
   ```

7. Confirm that the connection test displays the organization's name, timezone,
   and how many events and volunteer opportunities it found, then save the
   settings.
8. The **Connected** panel at the top of the settings now lists your feeds,
   links to the preview, and has copy buttons for the basic shortcodes. Add the
   **Memml Calendar**, **Memml Events**, or **Memml Volunteers** block to a page,
   or paste a shortcode.

The organization key and display defaults are configured once for the WordPress
site. Blocks and shortcodes inherit those defaults unless a placement needs an
intentional exception.

## Settings page

**Settings → Memml Calendar** is arranged in six sections:

- **Connection** — the organization key, **Test connection**, **Calendar
  managers**, and an **Advanced** Memml base URL for testing against another
  environment. Once a key is saved, a **Connected** panel shows the
  organization, its timezone, each available feed with its item count, a
  **Preview your calendar** button, and copy buttons for `[memml_calendar]`,
  `[memml_events]`, `[memml_volunteers]`, and `[memml_committees]` once the
  committees feed has loaded. The fundraising and sponsors codes name a project,
  so they are copied from that project in Memml instead. If Memml has not been checked since the key
  changed, opening the page loads Events and Volunteer opportunities once; if
  that fails, the panel says so instead. See
  [Calendar managers](#calendar-managers).
- **Calendar display** — the initial calendar, view, and list filter, Month
  view on phones, the maximum list items, the visitor switchers, and the
  subscription row. See [Month view on phones](#month-view-on-phones).
- **Content and actions** — which details and calls to action calendars show.
- **Empty calendars** — what Events and Volunteer opportunities show when
  nothing is upcoming. See [Empty calendars](#empty-calendars).
- **Appearance** — the list style and a few safe presets: accent color,
  palette, spacing, corners, and card image size. See [Theming](#theming).
- **Status** — a card for each feed with its health and a **Refresh** button,
  plus **Refresh all**. See [Cached feed data](#cached-feed-data).

These are site-wide settings: they apply to every block set to **Use site
setting** and every shortcode without its own properties, while explicit block
and shortcode choices keep their values.

A **Preview** beside the settings (below them on narrower screens) shows the
Memml Calendar, Memml Events, or Memml Volunteers block as it will look with the
choices currently on the page, before they are saved. It uses the saved
organization key, renders with the calendar's own styles and the theme's global
styles in a separate frame, and only calendar managers can open it. Each preference
section has **Reset section to defaults**, which fills in that section's
defaults and updates the preview; **Save Changes** applies them. **Show with
nothing upcoming** previews the calendar without its upcoming items, so the
empty-calendar choices can be checked while Memml has events. **Show at phone
width** narrows the preview to a phone screen; otherwise the preview shows the
wide-screen layout, even when the preview itself is narrow.

### Calendar managers

Managing Memml Calendar needs the `manage_memml_calendar` capability.
Administrators (anyone who can `manage_options`) always have it; it is granted
at runtime rather than stored on roles, so nothing needs migrating and nothing
is left behind on uninstall.

- **Let Editors manage Memml Calendar** (Connection section, administrators
  only, off by default) gives it to the Editor role. Editors then see
  **Settings → Memml Calendar** and can change every preference, test the
  connection, refresh feeds, and use the preview.
- To choose other roles or individual people, grant `manage_memml_calendar`
  with a role-editor plugin or `add_cap()`. An explicit grant or denial on a
  role or user always wins, so a site can also withhold it from one Editor.
- The organization key, Memml base URL, and the Editors switch stay with
  administrators. Calendar managers who are not administrators see them
  read-only, and saving keeps the stored values. WP-CLI and code running
  without a logged-in user can still change them.

### Month view on phones

When a Month calendar is too narrow for the full grid, it becomes a compact
grid that fits without scrolling sideways. That is on phones, and also in a
narrow column or sidebar on a wide screen. The switch follows the calendar's
own width (a CSS container query), not the screen's: the full grid needs
38rem, or 560 pixels in themes that shrink the root font size, and more with
larger text.

- Day cells are at least 44 pixels tall. Days with items show the day number
  and up to three dots instead of entry titles: cancelled and postponed events
  get a hollow dot, and a plus sign means more than three items. A multi-day
  item marks every day it runs.
- Each busy day is a link whose accessible name gives the date and item count,
  such as "November 21, 2026, 2 events".
- Beneath the grid, the month's items are listed by day using the List view
  item style and details pop-up. Choosing a day jumps to its group. With
  JavaScript, the day is also highlighted (until the month changes) and focus
  moves to its items without adding a browser history entry; without
  JavaScript, the link jumps to the group. With JavaScript, the grid's
  scroll region is a keyboard tab stop only while it can actually scroll.
- Calendars with room for the full grid show the same Month view as before.
- Long words in event text wrap instead of widening the page, and the
  calendar switchers share a row on small phones.

With **Month view on phones** set to **Switch to List** (the default), a
calendar that opens in Month view opens in List view on phones instead, so
visitors see item details without tapping a day first:

- Wide screens still open in Month view, and visitors can still choose Month
  from the List/Month switcher on a phone.
- A shared link that names a view (`memml_<key>_view=month` or `list`) always
  opens that view.
- A calendar fixed to Month (List/Month switcher hidden) also renders its
  upcoming list, which phones show instead of the grid.
- Page caches serve the same page to every device, so the server renders both
  layouts and `assets/calendar.css` and `assets/calendar.js` choose by screen
  width. Without JavaScript, the stylesheet alone shows the right layout.

**Keep Month** opens those calendars in Month view on every screen, using the
compact grid on phones. The List switch follows the screen width (narrower
than 42rem, 672 pixels), since it is about phones; the compact grid follows
the calendar's width. Blocks offer the same choice under Calendar settings,
and shortcodes accept `phone_view="list"` or `phone_view="month"`.

## Empty calendars

**Settings → Memml Calendar → Empty calendars** has separate choices for Events
and Volunteer opportunities when a calendar has nothing upcoming:

- **Show the standard message** (default) — "No upcoming events are currently
  available." and its volunteer equivalent, exactly as before.
- **Show my message** — your own plain-text message, with an optional link such
  as a newsletter sign-up, an email address, or a page on this site like
  `/get-involved`. The link text defaults to "Learn more". Leaving the message
  blank keeps the standard wording with your link.
- **Hide the calendar** — visitors see nothing until something is upcoming. On
  the combined Memml Calendar, a hidden feed leaves the Events/Volunteer
  switcher and the other feed shows alone; the calendar disappears only when
  both feeds are hidden. In the block editor and the settings preview, editors
  see a short note in its place instead of a blank space.

"Nothing upcoming" means no items in the Upcoming list after the **Cancelled
events** preference. A calendar fixed to the Past list (Past filter, List view,
and both switchers hidden) uses its past items instead. Your message replaces
the Upcoming list's empty message and the message shown when the feed has no
items at all, and appears above Month view when nothing is upcoming; the Past
list keeps its standard message.

When Memml cannot be reached and no earlier copy is saved, visitors always see
"This calendar is temporarily unavailable. Please try again later." — never
your message, and never a hidden calendar — so an outage is not mistaken for
an empty calendar. An older saved copy is shown as usual.

Blocks have a **When nothing is upcoming** panel with **Use site setting**, and
when **Show a message** is chosen, their own message and link; blank fields use
the site message and link for that feed. Shortcodes accept `empty_state`
(`standard`, `custom`, or `hide`), `empty_message`, `empty_link_url`, and
`empty_link_label`:

```text
[memml_events empty_state="custom" empty_message="Our next events are being planned." empty_link_url="/newsletter" empty_link_label="Get the newsletter"]
```

## Cached feed data

Successful Memml responses are cached for about ten minutes and revalidated with
ETags. After a failed request the plugin waits a short backoff period before
trying again, serving the last known-good response in the meantime, so an
unreachable Memml service cannot slow down every page view. A saved copy is
shown for at most seven days after Memml last answered.

**Settings → Memml Calendar → Status** shows a card for Events and one for
Volunteer opportunities (and one for Committees and one for Projects once a page
has shown them).
Each card gives the organization, timezone, item count, when the feed was last
updated from Memml, the feed address, and the latest problem, if any, with one
of these states:

- **Up to date** — visitors see a copy checked within the last ten minutes.
- **Due for a check** — the next page view checks Memml for changes.
- **Showing an older copy** — the latest check failed, so visitors see the last
  copy that loaded while the plugin tries again shortly.
- **Not available** — the latest check failed and there is no copy to show, so
  calendars show a message instead of items. Fundraising and sponsors are
  hidden instead.
- **Not loaded yet** — no page has shown the feed since it was last loaded.

The status is read from the saved copy, so opening the settings page never
contacts Memml. Each card's **Refresh** button, and **Refresh all**, check Memml
right away to publish a change immediately and clear Memml pages from supported
page caches. If Memml cannot be reached, the saved copy is kept, so a refresh
never takes a working calendar away. Saving a new organization key or base URL
discards the saved copies automatically.

Three filters adjust the timings: `memml_feed_cache_ttl`,
`memml_feed_stale_ttl`, and `memml_feed_failure_ttl`.

Memml's public feeds are also cached at Memml's edge for up to five minutes, so
a change can take up to about fifteen minutes to appear. If a refresh runs
within a few minutes of an edit and the change is still missing, refresh again a
few minutes later.

### Full-page caches

A full-page cache can keep serving a rendered calendar long after the feed
changes. LiteSpeed Cache, for example, keeps public pages for a week by default.
The plugin works with LiteSpeed Cache automatically:

- A page that renders a Memml block or shortcode asks LiteSpeed Cache to keep it
  no longer than the feed data it shows stays fresh (at most ten minutes by
  default), and one minute while Memml is unavailable or stale data is shown.
  A shorter public lifetime configured in LiteSpeed Cache is kept.
- Those pages carry a `memml` cache tag. Refresh and any change to
  Memml Calendar settings purge the tagged pages.

For other page caches, exclude pages with Memml calendars or give them a short
lifetime, or connect the cache through these hooks:

- `memml_page_cache_ttl` filter: adjusts the requested lifetime in seconds for
  each rendered feed. It receives the lifetime, the feed (`events`,
  `volunteers`, `committees`, or `projects`), and the feed result. Return `0` to leave page
  caches alone.
- `memml_page_cache_limit` action: fires with the maximum page lifetime in
  seconds when a page shows Memml content, and again if a later feed on the
  same page expires sooner.
- `memml_page_cache_purge` action: fires when cached pages showing Memml
  content should be discarded.

## Theming

The front-end stylesheet is written with `:where()` so theme rules win by
default. Colors, spacing, and radii are exposed as custom properties that a
theme can redefine on `.memml-calendar` or any ancestor:

```css
.memml-calendar {
	--memml-accent: #b91c1c;
	--memml-card-background: #1c1f26;
	--memml-text: #f4f6fa;
	--memml-border: #333a45;
	--memml-muted: #aab2bf;
}
```

See `assets/calendar.css` for the full list.

For sites without theme CSS, **Settings → Memml Calendar → Appearance** offers a
small set of site-wide presets:

- **Accent color** — the default blue or a custom color. Button text switches
  between white and dark automatically for contrast.
- **Palette** — **Light** (white cards, the default), **Neutral** (soft gray
  cards), or **Theme colors** (text and borders follow the theme's text color
  over lightly tinted cards, which suits dark themes; the details dialog uses
  the theme's `base` and `contrast` colors when a block theme defines them).
- **Spacing** — Comfortable or Compact.
- **Corners** — Rounded or Square.
- **Card images** — Wide (16:9) or Compact (5:2). Hiding images is the
  **Images** preference under Content and actions.

The defaults keep the original appearance and add nothing to the markup.
Other choices add classes such as `memml-calendar--palette-neutral` to the
block's container and set the custom properties above with `:where()`, so a
theme's own overrides still win. The accent color is added as an inline rule
after the plugin stylesheet. Presets apply to every Memml block; there are no
per-block appearance overrides.

## Shortcodes

```text
[memml_calendar]
[memml_events]
[memml_volunteers]
```

By default, visitors can change the calendar, List/Month layout, Upcoming/Past
list filter, and displayed month. Enabled controls use instance-scoped query
parameters, so the resulting URL can be shared.

Most calendars need no shortcode properties because they inherit **Settings →
Memml Calendar**. Advanced placements can explicitly set
`calendar` (`events` or `volunteers`), `view` (`list` or `month`), `phone_view`
(`list` or `month`), `period` (`upcoming` or `past`), `list_style` (`grid` or
`rows`), `limit`, `subscribe`,
`calendar_switcher`, `layout_switcher`, and `period_switcher`. Boolean overrides
accept `yes` or `no`:

```text
[memml_calendar calendar="volunteers" view="list" period="upcoming" list_style="rows" limit="3" subscribe="no" calendar_switcher="no" layout_switcher="no" period_switcher="no" url_key="main"]
```

`limit` caps how many items each list shows, which suits a sidebar or a "next few
events" section. A value of `0` shows every item. Month view always shows every
item, because a month grid with items missing would misrepresent the calendar.

`list_style` chooses how lists render: `grid` arranges cards in columns; `rows`
stacks compact full-width items — date chip, then short when/where/cost lines,
the description, and the add-to-calendar links, with the status badge, calls
to action, and event page link in a fixed-width right-hand column so they line
up from row to row — which suits a narrow column or a text-heavy feed. `subscribe` controls the
Google Calendar / Apple / Outlook / RSS subscription links shown above the
calendar (`yes` or `no`).

Site-wide defaults cover the initially selected calendar, initial view, Month
view on phones, initial list filter, list style, maximum list items, the three visitor switchers, and the
subscription row. Every matching block control offers **Use site setting**.
Hiding a switcher fixes the calendar to its configured calendar, view, or list
filter, omits the unused alternate content, and ignores conflicting visitor
query parameters. Existing explicit block attributes and shortcode properties
continue to take precedence, including `limit="0"` for an unlimited list.

The **Content and actions** settings control images, descriptions, list item
counts, details dialogs, venue/location and cost, volunteer availability,
cancelled events, RSVP, registration, Join online, volunteer signup,
add-to-calendar actions, and View event page links. All are enabled by
default, preserving existing calendars. Each block groups the relevant overrides under **Content** and
**Actions**, with **Use site setting**, **Show**, and **Hide** choices.

Advanced shortcode placements can use `show_images`, `show_descriptions`,
`show_item_count`, `show_details`, `show_venue_cost`,
`show_volunteer_availability`, `show_cancelled_events`, `show_rsvp`,
`show_registration`, `show_online`, `show_volunteer_signup`,
`show_add_to_calendar`, and `show_event_page`. For example:

```text
[memml_events show_images="no" show_descriptions="no" show_cancelled_events="no" show_registration="yes"]
```

Hiding cancelled events removes them from both List and Month views. Content
preferences apply wherever that content is available; for example, row and
month layouts do not introduce images when images are enabled.

Every item opens a pop-up with its full details — including the complete
description, which list cards clamp after a few lines — and events offer
per-event Apple / Outlook and Google add-to-calendar links. When the feed
supplies an online meeting URL, current and upcoming events also show a
**Join online** action. RSVP, registration, volunteer, online meeting, and
add-to-calendar actions are omitted after the event's last day in the
organization's timezone.

Descriptions are Markdown, rendered the same way memml.com renders them
(GitHub-flavored Markdown with line breaks kept as typed). The details pop-up
shows bold, italic, links, lists, headings (starting at `h4`, below the pop-up's
`h3` title), quotes, and code, and turns bare `https://…`, `www.…`, and email
addresses into links; web links open in a new tab with
`rel="noopener noreferrer"`. Cards and rows show a one-paragraph plain-text
summary with the Markdown marks removed, so their line clamp stays intact.
A long description scrolls inside the pop-up, which fits the visible screen
(including mobile browser toolbars), and its close button stays pinned to the
top corner while it scrolls.
`Memml_Markdown` (`includes/class-markdown.php`) escapes all source text first
and only emits its own markup: raw HTML is shown as text, images become links,
and only `http`, `https`, and `mailto` link targets are allowed.

Events and volunteer opportunities that run across several days show their
first and last day, such as "Fri, Sep 11 – Sun, Sep 13 · All day", and timed
items pair each day with its time. Month view places a multi-day item on every
day it runs, even across months; later days show "All day" or, on the last day,
"Until" its end time, and carry an `is-continued` class for theme styling. A
multi-day item stays in Upcoming until its last day has passed. Dates follow
memml.com's rules, where an all-day item's end is the midnight after its last
day.

When an organizer advertises RSVP in Memml, the feed's `rsvp` object drives an
**RSVP** action that links to the Memml RSVP page. While RSVPs are open the
action is a primary button, with the organizer's chosen capacity wording beside
it, such as "Spots available" or "3 spots remaining". Once RSVPs are closed or
the event is full, the calendar shows a **Full** or **RSVP closed** status
instead of a link. RSVP can appear alongside a registration link, Join online,
and volunteer signup when an event offers all of them. The details pop-up also
names an explicit RSVP deadline, such as "RSVP by September 10, 2026 at 11:59
pm", when the organizer set one that differs from the event start.

Cancelled events keep their add-to-calendar and event page links but omit RSVP,
registration, Join online, and volunteer actions, since there is nothing left
to sign up for.

Every event also carries a **View event page** link to its Memml event page,
where visitors can read the full record or manage an existing RSVP. Unlike the
other actions, this link is kept for past events, so there is always a path to
the Memml event page from cards, rows, month entries, and the details pop-up.

Events with structured venue data show the venue name and formatted address as
a richer location variant. Complete street addresses link to Google Maps, and
the details pop-up also includes any venue description, website, phone number,
parking information, and arrival instructions supplied by the feed. Older
events that only provide a `location` string continue to display that text.

Every enabled control is a real link. The calendar therefore keeps working with
JavaScript disabled, and visitors can middle-click or right-click a view to open
it in a new tab. When JavaScript is available the same click is handled in place,
without a page load.

## Fundraising and sponsors

Two blocks show one Memml project each. The project is their only setting.

- **Memml Fundraising** or `[memml_fundraising project="…"]` shows the project's
  name, the amount raised and pledged, a bar when there is a goal, the date, and a
  button for each thing the project accepts: donations, pledges, or both. Each
  button has its own note under it. It works while **Show this on our website** is on in the
  project's Memml settings, which also preview it.
- **Memml Sponsors** or `[memml_sponsors project="…"]` shows every sponsor marked
  Paid, under a heading for each sponsorship level: the logo when Memml has one,
  otherwise the name, linked to the sponsor's website. A **Become a sponsor**
  button appears while the project's sponsor sign-up page is open. To leave a
  sponsor off, choose **Don't list publicly** on that sponsor in Memml.
  Donors follow the sponsors while **List our donors** is on in the project's Memml
  settings, in the order and under the giving levels chosen there. They are names
  only, never amounts; to change or hide one, edit the list in Memml.

In the block editor, choose the project from the list. For a shortcode, use
**Copy for WordPress** in Memml, in the project's settings or on its Sponsors page.

Memml supplies every amount, label, and link; the plugin only adds raised and
pledged together for the headline. The amounts are always written out, so the bar
is not the only signal. Sponsor links carry `rel="sponsored"`, as search engines
ask for paid links.

When there is nothing to show, or Memml cannot be reached and no copy is saved,
visitors see nothing. Signed-in users who can edit posts see a note in its place,
on the page and in the editor, saying why.

## Block previews

The blocks preview themselves in the editor with the same server-side renderer
visitors get, so the layout, filters, and item limit can be checked without
leaving the post. Previews are non-interactive, and a block shows an actionable
placeholder instead when no organization key has been saved yet. A calendar
hidden because it has nothing upcoming shows editors a short note explaining
why, while visitors see nothing.

## Updating a manual installation

Download the new release ZIP and upload it through **Plugins → Add New Plugin → Upload Plugin**. WordPress will offer to replace the installed version. GitHub-hosted releases do not provide automatic WordPress updates.

## Build an installable ZIP

Install the development dependencies once:

```bash
npm ci
```

Then build the production block assets and create the release archive:

```bash
npm run package
```

The command creates `dist/memml-calendar-VERSION.zip`. Its top-level directory is `memml/`, so the archive can be uploaded directly through WordPress Admin.

The archive includes only runtime plugin files. Development dependencies, tests, source files, and repository tooling are excluded.

## Development checks

```bash
composer lint
composer test
npm run lint:js
npm run lint:css
npm run build
npm run test:e2e
```

The browser test page `tests/e2e/month-phone.html` is generated from the
renderer's real Month output. After changing Month markup, regenerate it with
`composer fixtures` and commit the result; `composer test` fails while the page
is out of date.

The complete WordPress smoke test can be run with:

```bash
npm run wp-env:start
npm run test:wp-env
npm run wp-env:stop
```

## Product roadmap

Planned work is tracked in [ROADMAP.md](ROADMAP.md). It is ordered around the
needs of small nonprofit organizations and identifies one explicit next item so
future development tasks can resume without relying on conversation history.

## License

Memml Calendar is licensed under GPL-2.0-or-later. See [LICENSE](LICENSE).
