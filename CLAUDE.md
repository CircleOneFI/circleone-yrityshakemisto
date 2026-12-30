# circleone-yrityshakemisto

WordPress plugin: a public directory of the companies of an area. Sites already hold data in this form, so the contract below matters. README.md (Finnish) covers use and releases. The spec and the swap instructions are in the project memory: customer specific details stay out of this repo.

## Contract with stored data: never change

- Post types `company`, `service`, `industry`; `company` has `capability_type` `page`.
- ACF group keys, field keys and field names (`Coyh_Fields`; `tests/test-plugin.php` lists them).
- Role `company`. `Coyh_Content::ensure_role()` creates it only when missing and never touches an existing one.

## Rules

- `Coyh_Directory` is the only code that reads companies, services and industries. The block, REST and WP-CLI use its model.
- Public fields are the allow list `Coyh_Directory::PUBLIC_FIELDS`. `contact_person` is never public: not in the block or any route. A new route must read the model.
- The post types stay out of WordPress's REST API (`show_in_rest` false): it would list the accounts of the companies in `/wp/v2/users`.
- Notes are read unformatted, because ACF would run shortcodes a company wrote, and the result is cached for everyone.
- No customer names in code, tests, documents or seed data.
- The model is cached in the transient `coyh_model` and flushed on `save_post` at 20, because ACF saves at 10. `update_field()` alone does not flush it.
- A service whose parent is missing, empty or 0 is a main service. So is one whose parent does not exist or that is part of a circle: its companies stay reachable and `wp yrityshakemisto check` reports it.
- The server prints complete HTML; `assets/view.js` only enhances it. Texts the script shows come from `Coyh_Block::strings()`.
- The updater accepts only releases signed as in circleone-datahub (`bin/sign-release.sh`), namespace `circleone-yrityshakemisto-release-<tag>`.

## Working here

- No build step and no runtime dependencies. PHP 8.4, no namespaces, `final class Coyh_*`, files loaded by hand. The main file keeps to old PHP syntax up to the version check.
- `php tests/run.php`: tests against an in-memory WordPress (`tests/bootstrap.php`). Any notice or deprecation fails. Test what a visitor, an API client or an administrator sees.
- `composer lint` (PHPCS). A deliberate exception gets `phpcs:ignore <sniff> -- <reason>`.
- Test site: Local "WordPress Lisäosat" (wordpress-lisosat.local), where the plugin is a symlink to this repo. Never delete or update it from wp-admin or with `wp plugin delete`: that removes the source.
- Texts are Finnish source strings, text domain `circleone-yrityshakemisto`. Code comments are English.
- No em dashes in text. No commit attribution lines. Never commit without explicit approval.

## Agent skills

Issues live in GitHub Issues (`CircleOneFI/circleone-yrityshakemisto`): `docs/agents/issue-tracker.md`, `docs/agents/triage-labels.md`, `docs/agents/domain.md`.
