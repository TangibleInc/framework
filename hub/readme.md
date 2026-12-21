# Hub

The Tangible Hub: one admin page for everything Tangible on a site, under **Settings → Tangible Hub**.

It shows:

- **Finish setting up:** plugins whose setup wizard has steps left.
- **Your Tangible plugins:** each plugin with its license or connection state, setup progress and updates.
- **More from Tangible:** other products, from the `tangible_hub_catalog` filter.
- **Notifications:** announcements, tips and renewal reminders.
- **This site:** who looks after the site and whether it sends usage data. One answer each covers every Tangible plugin on the site.
- **tangible.one:** the site's [Connect](../connect) band.

The Hub renders facts other modules already know and stores nothing of its own beyond dismissals. It's server-rendered with no JavaScript: every control is a link or a form posting to `admin-post.php`. It's drawn with `@tangible/ui` components in the WordPress admin theme.

## When it appears

The Hub registers its page only when the site has something for it to manage:

- a plugin on the tangible.one platform (one with a `cloud_id` or a registered setup wizard), or
- a site that's already connected, so it can still disconnect.

Plugins that only use the Framework as a library get no Hub. Neither do plugins whose wizard is registered with `'remote' => false`.

## Where row state comes from

| Fact | Source |
| --- | --- |
| Plugins | `framework::$state->plugins`, from `register_plugin()` |
| Licenses | The Updater's license status and the server's distribution verdict (free or licensed) |
| Connection | [Connect](../connect): one site token shared by every free plugin |
| Setup | The [onboarder's](../onboarding) plan, resolved on every load |
| Updates | Core's `update_plugins` transient, filled by the Updater |

`rows.php` turns those facts into what each row shows. `row_state()` is a pure function, tested from plain arrays in `tests/phpunit/hub-rows.php`. A chip that can't be sourced says so ("Not asked yet") rather than guessing.

## Notifications

The rule: **Tangible never posts an admin notice.** Announcements, tips and renewal reminders go into the Hub's notifications, and nowhere else.

```php
use tangible\hub;

hub\add_notification([
  'id'     => 'example-2-0',          // Required, unique: re-adding the same id updates it
  'kind'   => 'whats-new',            // whats-new | tip | notice
  'title'  => 'Example 2.0 is here',
  'body'   => 'One or two sentences, plain text.',
  'action' => ['label' => 'See what changed', 'url' => 'https://example.com'],
]);
```

- Re-adding an item with the same `id` replaces its content but keeps its first delivery time, so it doesn't jump back to the top.
- Dismissals are stored separately and survive re-delivery.
- Notifications are per site, not per user.

| Function | Does |
| --- | --- |
| `add_notification($item)` | Adds or updates one item |
| `dismiss_notification($id)` | Dismisses one item |
| `get_notifications($include_dismissed = false)` | Items, newest first |
| `get_unread_count()` | The count of undismissed items |

Remote feeds from tangible.one aren't built yet.

## Hooks

| Hook | Type | Use |
| --- | --- | --- |
| `tangible_hub_enabled` | filter | Force whether the Hub appears |
| `tangible_hub_catalog` | filter | Items for "More from Tangible": arrays of `name`, `plugin` (slug, hidden once installed), `description`, `url`, `icon`. The card is hidden when the list is empty |
| `tangible_hub_main_cards` | action | Print extra cards under the main column |
| `tangible_hub_show_admin_bar_mark` | filter | Return true to show the Tangible mark in the admin bar (off by default) |

## Functions

Namespace `tangible\hub`.

| Function | Returns |
| --- | --- |
| `url()` | The Hub's admin URL |
| `is_enabled()` | Whether the Hub appears on this site |

## Files

| File | Holds |
| --- | --- |
| `index.php` | Menu, admin bar and form handlers |
| `rows.php` | What each row says: `gather_facts()` reads, `row_state()` decides |
| `page.php` | The page markup |
| `notifications.php` | The notification store |
| `hub.css` | Layout. `tui.css` and `wp-admin-theme.css` carry the look |
