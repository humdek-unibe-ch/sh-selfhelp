# v7.15.0 (Work in progress)
### New Feature
 - **Image style: open a viewer, download the file, show a caption.**
   - New fields, all off until a CMS owner turns them on: `open_in_viewer`, `allow_download`, `show_caption`, and `viewer_group`.
   - With the viewer on, a click opens the image large on the same page. Previous and next, the arrow keys, Escape, the close control, and the backdrop work. Images with the same `viewer_group` are one gallery; an empty group is one gallery per page.
   - In the viewer, a click on the image shows it at its real pixel size. A second click fits it to the window again. If the real size is larger than the window, the viewer scrolls.
   - With download on, a link under the image saves the same file. The file name is the title, then the alt text.
   - With caption on, the title is shown under the image.
   - `img_src` may now be a page link such as `?file_path=upload/...` or a site path starting with `/`. Before, every value that was not a full URL was loaded from the assets folder, so a survey upload link did not show.
   - `src`, `alt`, `title`, caption, and the download name are escaped.
   - Existing image sections keep their current look until the new fields are enabled.
   - Database change: run `47_update_v7.14.0_v7.15.0.sql`, then clear the cache (Admin → Cache → clear all). Run gulp so the production bundle includes the image viewer script and styles.
 - **`entryList`: CMS page length for the table pagination.**
   - New fields `page_length` (default 10) and `page_length_menu` (default `10,25,50,100`). They apply when `load_as_table` is on and the CSS class `dt-bPaginate` is set.
   - Set `page_length_menu` to e.g. `10,50,100` and `page_length` to the option that should be selected when the list opens.
   - Changing the page size in the list is kept for the rest of the browser tab session, so leaving the page and coming back restores that choice. A new tab starts from the CMS default.
   - Existing lists keep the previous DataTables menu until these fields are changed.
   - Database change: included in `47_update_v7.14.0_v7.15.0.sql`. If that script already ran before these fields were added, run it again, then clear the cache (Admin → Cache → clear all). Run gulp so the production bundle includes the list script.
 - **`{{name|nl2br}}`: a plain text with its line breaks in HTML.**
   - For a textarea value shown in HTML, e.g. in a mail body or a markdown field: every line break becomes `<br>`, everything else is escaped like `|html`.
   - Stored form values are HTML-encoded (`&#039;`); `|nl2br` decodes them first, so an apostrophe shows as `'` and not as `&#039;`.
   - Works wherever `|html` works; in JSON fields (SurveyJS, configs) the result is escaped as a JSON string.
   - Existing placeholders are unchanged. No database change.

# v7.14.1
### Bug Fix
 - **Form actions with an apostrophe in a form value did not run.** A form action puts form values into its config (`{{email_body}}` in an e-mail body, a subject, a recipient). An apostrophe in such a value (`1h41'`, `O'Brien`) emptied the whole config, so no job was scheduled. The values are now put into the decoded config as they are: apostrophes, quotes, backslashes and line breaks arrive unchanged.
   - Same placeholders as before (`{{name}}`, `{{{{name}}}}` → `{{value}}`, unknown names stay). A placeholder that a user typed into a form value is no longer resolved.
   - Only form-action configs change; every other interpolation (`PageDb::replace_calced_values()`) is untouched.
   - For developers: `UserInput::check_config()` uses the new `UserInput::interpolate_action_config()`. No database change.
 - **Sections refreshed by a refresh event showed old data.** Refresh events are written by background processes (e.g. an LLM script that finished); the page reloaded the section, but the server still answered from its user-input cache, which the background process cannot clear. The refresh check now clears the user-input cache when it hands out events, so a refreshed list shows the new result (e.g. a new badge) without a manual reload. No database change.
 - **Quotes in `{{...}}` values showed a backslash in markdown.** An answer like `"Good tour"` or `It's` was shown as `\"Good tour\"` / `It\'s` in `markdown` and `markdown-inline` fields. The values are now inserted as they are; `$1`, `$12` in a value no longer disappear.
   - Only markdown fields change (for `textarea` see below). All other fields (`json`, SurveyJS, `data_config`, conditions, ...) and direct calls of `PageDb::replace_calced_values()` keep the escaping.
   - Check custom JavaScript written inside a markdown field (`var a = "{{name}}"`): a quote in the value is no longer escaped there.
   - For developers: `PageDb::replace_calced_values()` with `$escape_controls = false` no longer adds slashes. No database change.
 - **`$1`, `$12` in a `{{...}}` value disappeared in all other fields too.** `CHF $12` became `CHF `. The `$` now stays in every field. No database change.
 - **Textareas filled with `{{...}}` contained backslashes and `\n`.** With `{{answer}}` as `value` of a `textarea` (e.g. a hidden field that passes an answer on), `"Good tour"` was shown and saved as `\"Good tour\"` and a line break as the two characters `\n`. The value is now filled in as entered.
   - Only the `value` of `textarea` changes. A `value` that is JSON text itself (starts with `[` or `{`, e.g. `{"a": "{{name}}"}`) keeps the escaping. `input` is unchanged.
   - Values that are already saved are not changed. No database change.
 - **Security: `{{name|html}}` shows a value as plain text.** A value in a markdown field is inserted as it is, so HTML or a script that a user typed into a form ran in the browser of whoever opened the page. With `|html` the value is escaped: HTML, Markdown links, images and emphasis, and placeholders in it are shown as typed.
   - Use it for every value entered by users in fields with HTML or Markdown: `<p>{{answer|html}}</p>`, `<img src="{{file|html}}">`. Not inside a `<script>`.
   - `{{name|safe_html}}` is for values that are meant to be HTML (a rich text editor, a feedback text): paragraphs, headings, lists, bold, tables and `http(s)`/`mailto` links stay; scripts, styles, images, other tags and all other attributes are removed, and open tags are closed.
   - `{{name}}` works as before: existing pages are only protected after `|html` or `|safe_html` is added to their placeholders.
   - Not available in form-action configs.
 - **Security: values of `input` and `textarea` are escaped in the page.** A stored value with a quote or `</textarea>` could leave the field and run as HTML. The value shown and submitted is the same; a value with a double quote is no longer cut off in an `input`. No database change.

# v7.14.0
### New Feature
 - **CMS Preferences: landing pages for logged-in users and guests, and the page after login.**
   - The site root (`/`) opens a landing page. Before, it showed the `missing` page unless a page used the url `/` (such a page still wins).
   - *Landing Page (logged in)*: for a logged-in user with access to it. A user without access gets the guest landing page, or `home` if that is `login` (the login page logs out) or empty.
   - *Landing Page (guest)*: for guests. Only open pages and `login` can be chosen.
   - The logo and the platform name in the header link to the site root, so they open the landing page for the current user (old and new UI). The fallback of `#back` and `#last_user_page` (no previous page) is the site root too.
   - *Page after Login*: the page after the login and the 2FA verification. Empty means the logged-in landing page.
   - *Return to Last Page after Login* (enabled by default): a returning user goes back to the page visited last, as before. Disabled, every login opens the *Page after Login*.
   - A guest who opens a page that needs a login (the `no_access_guest` page is shown, e.g. from a link in an email) is sent back to that page after the login, whatever the settings above. Pages a guest can see no longer count: before, viewing e.g. `home` as a guest sent the user back to `home` after the login.
   - **Removed the global `REDIRECT_ON_LOGIN`** (`globals_untracked.php`); *Return to Last Page after Login* replaces it. A project which set it to `false` should untick that setting. A leftover `define` is ignored.
   - Only pages with a route which needs no parameter can be chosen. An empty landing page means `home`, so nothing changes until a page is chosen. Deleting a chosen page empties the setting.
   - For developers: `Router::get_root_url()`, `get_landing_url($acl)` and `get_after_login_url()`; new columns `cmsPreferences.id_pages_landing_user`, `id_pages_landing_guest`, `id_pages_after_login` and `login_return_last_page`, also in `view_cmsPreferences`.
   - Database change: run `46_update_v7.13.0_v7.14.0.sql`, then clear the cache (Admin → Cache → clear all).
 - **Date inputs: choose the format the user sees, the database always stores ISO.**
   - New select field `date_format` on the `input` style (types `date` and `datetime`): `31.12.2026`, `31/12/2026`, `12/31/2026`, `31. Dezember 2026`, `31 December 2026`, `December 31, 2026` or `2026-12-31` (default). Month names follow the user language. A `datetime` shows the time after the date (`HH:mm`, 24 hours); a `time` is always `HH:mm`.
   - The stored value is always date `YYYY-MM-DD`, datetime `YYYY-MM-DD HH:mm`, time `HH:mm`, so conditions (e.g. `__current_date__@-2 days`), sorting and exports can rely on it.
   - Lists (`formUserInputLogList`, also the LLM form list) show a date column in the same format as the form; a sortable column still sorts by date. A `values_map` template gets the shown text as `{{value}}`.
   - The server converts a posted date to that format (the chosen format with English or German month names, or ISO with seconds / `T` as sent by the mobile app; a `date` drops such a time) and rejects a date it cannot read.
   - **Changed: the field `format` no longer applies to `date`, `datetime` and `time`.** It set the shown and the stored format at once. The migration copies a `format` of a `date`/`datetime` input into `date_format` when it is one of the options (for `datetime` without ` H:i`); any other format (and every `time` format) falls back to ISO / `HH:mm`. `format` stays the regex pattern of the other input types.
   - Values saved in the chosen format before (e.g. `20.11.2026`) are read, shown correctly and stored as ISO with the next save. No bulk data change. A value in a format that is not an option cannot be read and shows a wrong date in the picker: check such forms (search the data for the old format) before the update.
   - For developers: `InputDateFormat` (`server/component/style/input/InputDateFormat.php`), `FormUserInputModel::get_field_date_format()`, `FormUserInputLogListModel::get_list_cell_sort_value()`, lookups `dateInputFormats`, field type `select-date-format`.
   - Database change: in `46_update_v7.13.0_v7.14.0.sql`; clear the cache after running it.

### Bug Fix
 - **Footer sits at the bottom of the screen when the page is short**: on short pages the footer followed the content and left empty space below. The page body is a column flex with full viewport height and the footer uses `mt-auto`, so it stays at the bottom of the screen; when the content is long enough the footer moves down with it. No database change.
 - **Markdown with `{{...}}` multi-line values (e.g. LLM memory lists) rendered headings inside list items**: `PageDb::replace_calced_values()` turned every newline into a literal `\n` for JSON safety. It has a new `$escape_controls` parameter (default `true`, unchanged for all other callers); `StyleModel` passes `false` for `markdown` and `markdown-inline` fields, so they keep real newlines.
 - **AJAX form “Processing…” overlay missing on the second submit**: `formUserInput.js` bound submit directly on the form node; after the first AJAX `replaceWith` that handler was gone, so the next submit was a full page POST and the event-listener overlay was lost. Submit is now delegated on `document`, so forms re-rendered by AJAX or by the event-listener refresh are submitted via AJAX too. The event-listener marker is output before its script, and a section root with the class `event-refresh-loading` now also gets the loading overlay.
 - **Date inputs with a `format`**: editing a saved record showed an empty date (the browser drops a non-ISO value of a date input) and saving again deleted it; an ISO value in such a field was read in the wrong order (`2026-11-20` became `20.06.2026`). Fixed by the ISO storage above.
 - **`locked_after_submit` on `date`, `datetime` and `time` inputs** did nothing: the field could still be changed after it was saved. The date picker now stays closed and the field is read-only once it has a value.
# v7.13.3
### Bug Fix
 - **Form-action transaction logs no longer store answer payloads**: `UserInput::queue_job_from_actions()` wrote the full `form_fields` (including SurveyJS `_json` and base64 file content) into `transactions.transaction_log` on every trigger. The log now keeps only `trigger_type`, `form_name`, `form_id`, and when present `record_id` / `id_users`. Actions, conditions, mail, notifications and tasks still receive the full form data in memory.
   - For developers: `UserInput::get_form_action_transaction_log()`.
   - No database change.

# v7.13.2
### New Feature
 - **CMS (new UI): *Move Page* changes the parent of a page and its place in the header menu.**
   - The *Move Page* button of the page properties opens a modal: pick the new parent (with search; *Root* makes it a root page) and, with *Show in the header menu*, drag the page (or use the arrows) to its position in the main menu or the dropdown of the parent. Menu pages the modal does not list (e.g. `logout`) keep their places.
   - The page tree has two levels, as the *Page Index* and the header menu show it: a parent is a content page (experiment or open) on the first level or `profile-link`; a page with child pages stays a root page.
   - Only content pages can be moved. Needs *update* access to the page and *select* access to the parent; a refused move shows the reason and changes nothing.
   - For developers: `CmsModel::move_page()`; POST `move-page` with `parent`, `in-menu` and `menu-order` to `cmsUpdate` (mode `update`).
   - No database change.
 - **CMS (new UI): *Export page* can include the child pages.**
   - On a page with child pages the export asks *Export with child pages* / *Only this page*. Included are the child pages with sections which the user may see, each with its position in the dropdown of the parent.
   - For developers: optional `page.children` and `nav_position` in `schemas/page.json` (files without them stay valid); export route parameter `?children=1`.
   - No database change.
 - **CMS (new UI): *Import Page* imports the child pages too, and can import a page as a child page.**
   - The modal lists every page of the file with an editable keyword; a keyword which is not valid, already used or used twice in the import is marked before the import.
   - The child pages become children of the new page, in the dropdown order of the file. Navigation pages keep their navigation items. All pages are imported or none.
   - *Parent page* imports the page as a child page (not added to the header menu of the parent). A file with child pages can only be imported as a root page; a file whose child pages have children is refused.
   - The stand-alone import page (`/admin/cms_import/page`) imports the child pages with the keywords of the file.
   - For developers: POST `child_keywords[i]` and `parent` to `cmsImport`.
   - No database change. The old UI (user preference *Enable old UI*) has none of these three features.

### Bug Fix
 - **CMS: a failed *Create New Page* no longer blocks its keyword.**
   - A request which failed after the navigation section was created (e.g. without an access type) left the section `<keyword>-navigation` behind, and every later attempt with that keyword failed. The page, its navigation section and its access rights are now created together or not at all.
   - Leftovers of earlier failures stay. A navigation page whose section `<keyword>-navigation` exists already is refused with a message which names the section: delete it under *Unassigned Section* or choose another keyword.
   - For developers: `CmsModel::create_new_page()` returns false if a step fails; run it inside a transaction.
   - No database change.
 - **CMS (new UI): a refused section move or *Add section* shows why.**
   - Moving a section to another list (drag and drop) or adding an existing section was refused without a message (e.g. a circular reference) and the page reloaded. The reason is now shown as an alert and the outline shows the real state.
   - A successful move to another list updates the outline without reloading the page.
   - No database change.
 - **The language picker, the 2FA form and `rawText` load their files once.**
   - `languagePicker` and `twoFactorAuth` added their JS and CSS a second time although it is part of `styles.min.js` / `styles.min.css`, so the handlers were bound twice (one language change sent two requests and reloaded twice). `rawText` requested a CSS file which does not exist (404).
   - No database change, no rebuild of the bundles.

### Improvement
 - **CMS: the position in the header menu looks and works the same everywhere.**
   - *Header Position* of the page properties (old and new UI) and of *Create New Page* show the menu like *Move Page*: the page is highlighted and is dragged or moved with the arrows, the other menu pages are fixed and muted (no number badges anymore). The saved order is unchanged.
   - No database change.
 - **Build: `gulp` builds the same bundles on every machine.**
   - The files of `styles.min.js` / `styles.min.css` are put together in a fixed order: the shared folder (`style/js`, `style/css`) first, then the style folders, case-insensitive by path. The order no longer depends on the file system (Windows, Linux, Mac), so a rebuild without changed sources gives no diff and CSS rules of equal specificity always win in the same order.
   - The current bundles already have this order; they are unchanged.
   - No database change.
 - **Include files: every file once, and the files of components carry the version.**
   - A JS or CSS file is included once per page, also when it is added with different paths (server path and url, `\`, `x/../`); e.g. two files of the LLM plugin were loaded twice on CMS pages.
   - The files which components add themselves (e.g. the CMS: `cms.js`, `cms_ui.js`, `cms_outline.js`) get `?v=<version>` like `styles.min.js`, so browsers load them again after an update instead of running old code. Files with a query (e.g. the `?v=` of a plugin) are not changed.
   - For developers: a style's own `js/` and `css/` are loaded by the bundles (or one by one with `DEBUG`); don't return them from `get_js_includes()` / `get_css_includes()`. `BasePage::get_include_urls()`.
   - No database change.

# v7.13.1
### Bug Fix
 - **User CSS is no longer loaded on admin pages**: uploaded CSS files and the *Global CSS* could restyle or hide the admin (e.g. `body { display: none }`) and lock editors out of the CMS they need to fix it.
   - Skipped on every page whose URL starts with `/admin/` (core and plugin admin pages), web and mobile: the uploaded CSS files (root of `/css`, asset upload of type *css*) and *Global CSS* (`custom_css` of `sh_global_css`).
   - Frontend pages and *Page Preview* are unchanged; core and plugin CSS still load everywhere. The inline preview of the old CMS UI is an admin page, so it shows the content without the user CSS.
   - For developers: `BasePage::is_admin_page()`.
   - No database change.

# v7.13.0
### New Feature
 - **Version history for CMS fields**: fields can keep a history of their content (opt-in per field, `fields.versioned`). Enabled for **Global Values** (`global_values`) and **Global CSS** (`custom_css`); plugins can enable their own fields.
   - A version is stored when a field is saved with changed content. Content changed outside the CMS (e.g. an SQL import) is stored as a system version when the field is shown in the CMS.
   - Only the default gender of a section field is versioned.
   - In the CMS a versioned field shows *History* with its current version number (e.g. *History v4*). It opens a modal with all versions (date, user, size), the changes of a version compared to the current content (line diff, JSON is pretty-printed) and its full content.
   - *Restore this version* makes an old version the current content again; the restore is stored as a new version (*restored from vN*).
   - Needs access to the CMS and *update* access to the page of the field.
   - Versions are kept until their field, page or section is deleted.
   - For developers: table `fields_versions`, service `FieldVersions` (`$services->get_field_versions()`), component and admin page `cmsFieldVersions`.
   - Migration `45_update_v7.12.0_v7.13.0.sql` adds `fields.versioned`, the table `fields_versions` and the page `cmsFieldVersions` (same group access as `cmsUpdate`), and stores the current content of the versioned fields as version 1. Clear the cache after running it.

### Bug Fix
 - **Placeholders typed by users are no longer resolved**: a value entered in a form and shown through a template (e.g. `{{wish}}` in a child of `entryRecord`, `entryList` or `loop`) was interpolated again, so a user who typed `{{name_of_a_global_value}}`, `@user_email` or the name of a `data_config` field saw that data. Entered values are now always shown as typed; they are also inserted literally into `data_config`, so a typed `{{...}}` can no longer remove a filter. Placeholders written in the CMS work as before, including keys built from an entry value (`{{woop_{{module_id}}_title}}`).
   - For developers: `PageDb::mark_interpolation_values()` / `unmark_interpolation_values()`; `StyleModel::get_entry_value()` has a new optional parameter `$keep_marks` for code that interpolates the result again.

# v7.12.0
### New Feature
 - **`formUserInputLogList`**: log form with built-in list, create/edit (modal or page), and optional delete. Configure children like `formUserInputLog`; list columns via translatable `fields_map`, plus optional `values_map` (per-field HTML/text cell templates with `{{value}}`, `{{ASSET_PATH}}`, and same-row `{{field}}` placeholders; row values are escaped; fields referenced in templates are auto-loaded even when not listed in `fields_map`). **`list_layout`** CMS select: `table` (default) or `cards`. **`actions_position`** CMS select: `left` or `right` (default) for edit/delete on rows and cards. Translatable **`empty_title`** / **`empty_text`** for the empty state (New CTA shown in the empty panel). Optional **`debug`** dumps raw/mapped list rows, maps, layout, and quick-action config/issues to the page + browser console. Also `filter`, `own_entries_only`, `alert_success` / `alert_fail`. Deep-links use fixed query keys `record` and `sid` (section id). Without `redirect_at_end`, submit/delete stays on / returns to the list (AJAX soft-refresh or redirect). Denied deep-links render only the missing page (no list underneath). CMS preview shows the shell without live participant data. Optional CMS checkbox **`history_log`** (default off): on each edit, appends a JSON snapshot of the previous form field values plus `entry_date`, owner `id_users`, and `_edited_by` into internal dataCol **`_history_log`** (hidden from list, edit preload, and Admin Data via the `_` column convention). Configurable row **`quick_actions`** (JSON, not translated; each item needs non-empty scalar `when` + `set`) with matching/translatable **`quick_actions_labels`** (plus `_ok` / `_cancel` / `_default_confirm`) and optional **`actions_order`** (`edit` / `delete` reserved; omit to hide; duplicates ignored; unlisted quick ids appended). Server merges current row + CMS `set` for the write/formAction placeholders, preserves `id_users`, fires the form's **Finished** formActions like every form save (forms only trigger Finished and Deleted, so a Finished action runs on every toggle; limit it with the action condition), rejects stale `when` with a specific message, and soft-refreshes while keeping list scroll/DataTables state when `ajax` is on.
 - **URL parameters for styles, first user: `formUserInputLogList` field `extra_params`**: a style can accept parameters from the page URL. The new text field **`extra_params`** (same notation as `extra_params` of the Qualtrics survey, but incoming) declares the names with defaults, e.g. `module_id=&list_status=active`. Per name the value is the route parameter, else `?name=` of the page URL, else the default (a default may use `{{...}}` placeholders, `{{__earlier_name__}}` included; an empty value counts as absent). Every declared name is always defined (empty if absent), so `{{__module_id__}}` works in every field of the style and of all its children (`filter`, `data_config`, `css`, texts, button URLs) and `#module_id` in a `data_config`: no hardcoded ids, and a filter button is an ordinary link such as `?list_status=archived`. Names are letters, digits and `_` (starting with a letter); values are letters, digits, `_`, `.` and `-` up to 64 characters, everything else counts as absent because values end up in SQL filters and JSON. `record`, `sid`, `section_id`, `parent_id` and `relation` are reserved. Core: opt-in `StyleModel::$url_params_field` with `accept_url_params()`, `get_url_params()` and an overridable `url_params_reserved()`; `FormUserInputLogListModel` opts in, any other style model can adopt it with one property. Migration `44_update_v7.11.0_v7.12.0.sql` registers the field (`INSERT IGNORE`); clear the CMS cache after running it.
 - **CMS (new UI): a section outline replaces the rendered page**: the middle column no longer renders the page content (nobody edited on it, the real result is checked with *Page Preview*). It shows the page as an outline of its sections: style, name (or text snippet), id, collapsible children. Click a section and its properties load on the right (the URL follows, back/forward work, unsaved changes are asked for before leaving). Sections are added above / below / inside any section (also in empty containers and empty pages), moved up / down or by drag and drop (grip handle, within a list and into other lists), and removed from their parent; after *Add section* the new section is selected, so its properties are ready to be filled. A filter box searches the names, styles, texts and ids; *Expand all* / *Collapse all*, remembered collapsed nodes and a collapsed start for big pages keep long pages usable. On pages with a navigation the selected navigation item and its sections are shown below the pinned page entry (the pinned entry cannot be moved or removed); with *Edit* off the outline is read-only. The menus on the left (*Configuration*, *Page Index*, *Navigation Hierarchy*) keep their open / closed state while sections are selected, saved or the edit mode is toggled. The old UI (user preference *Enable old UI*) is unchanged and still renders the preview. CSS / JS / templates only (`cms_outline.js`, `tpl_page_outline.php`, `tpl_outline_toolbar.php`, `tpl_outline_info.php`); the preview-bound code was removed from `cms_ui.js`. No database change.
 - **CMS: search in the properties**: a *Search content and properties* box on top of the properties filters the fields of the selected section or page by label, field name and help text (several words must all match), opens the cards which contain matches, hides the others and shows how many fields match. *Esc* or an empty box restores the cards as they were. Useful if you do not know where a field is.
 - **CMS: export and import a complete page**: the page properties have an *Export page* button (the page with its properties, translated fields and all its sections, incl. the navigation items of navigation pages; described by the new `schemas/page.json`). *Import Page* (sidebar of the CMS, or `/admin/cms_import/page`) creates a new page from such a file with a keyword of your choice (default: the keyword of the file, it must be unused and valid); all sections are copied with new unique names inside one database transaction (everything or nothing). The page keeps its type (open / experiment), headless flag, access type and protocols, the URL is derived from the keyword; child pages and the position in the header / footer are not part of the export, only pages with sections can be exported. Needs the right to create pages. No database change.

### Bug Fix
 - **Forms trigger formActions only when they are finished or deleted**: the form styles (`formUserInput`, `formUserInputLog`, `formUserInputRecord`, `formUserInputLogList`) queued the trigger *started* on every page view; since v7.0.0 it was sent with the section id instead of the data table id, so it ran no action of the form (or an action of an unrelated table whose id was the same). *Started* and *Updated* are survey triggers: a form no longer sends *started*, every save of a form (new entry, edit, quick action) sends *finished* and a delete sends *deleted*. `UserInput::queue_job_from_actions()` skips *started* / *updated* for the data table of a form (`UserInput::is_form_dataTable()`: the table name is the id of a section), and the action editor hides these two trigger types when a form is selected and refuses to save them. Existing actions on a form with the trigger *Started* or *Updated* are not changed, they never run; find them with `SELECT fa.id, fa.name, dt.displayName FROM formActions fa JOIN lookups l ON l.id = fa.id_formProjectActionTriggerTypes JOIN dataTables dt ON dt.id = fa.id_dataTables WHERE l.lookup_code IN ('started', 'updated') AND dt.name REGEXP '^[0-9]{10}$';` and delete them or switch them to *Finished*. No database change.
 - **CORS: only an exactly listed origin is approved** (`Selfhelp::cors()`): the request `Origin` was tested with `strpos()` against eight strings and then reflected in `Access-Control-Allow-Origin` together with `Access-Control-Allow-Credentials: true`, so a hostile site whose origin merely *contained* an allowed one (`https://selfhelp.philhum.unibe.ch.evil.example`, `http://localhost:8100.evil.example`) was approved too and could read the responses a logged-in user is served. The origin must now be one entry of the new constant `CORS_ALLOWED_ORIGINS` (exact scheme, host and port). Its default in `server/service/globals.php` holds the same eight origins as before, so nothing changes for them; replace it for one installation with `define('CORS_ALLOWED_ORIGINS', array(...))` in `globals_untracked.php` (commented example in `globals_untracked.default.php`). A host or port that only matched by substring (another port on `192.168.0.58`, a subdomain) has to be listed now. Plugins read the same list to decide which cross-origin clients they trust (the LLM plugin's CSRF gate). Needs `CORS = true` as before. No database change.
 - **CMS: after *Create New Page* the new page is opened in the editor**: before, a success message was shown and the page had to be searched in the list and opened before the first section could be added. The URL is also derived on the server if the browser did not fill it (autofill / paste into the keyword field, which now also reacts to every kind of input event). Applies to the old and the new UI.
 - **CMS: a section can be imported directly into a page or into a section**: the import takes the target (`relation`, `page_id`, `parent_id`, `position`) and attaches the new section there in the same transaction. Before, a section could only be attached to a parent section (never directly to a page); otherwise it was created unassigned and had to be added by hand, which is still the result without a target. The checks tell whether the page / parent section does not exist or the user may not change the page, and all messages are escaped. The new UI uses it in the *Import Section* tab of the *Add section* modal and in *Import section* of the outline toolbar; the old UI keeps the *Import Section* page.
 - **CMS: the redirect after adding a new section directly to a page contains the new section id only once** (`CmsUpdateController::insert_new_section`): the URL was `…/{id}/{id}/update/prop`, which describes the section inside itself; it is now `…/{id}/update/prop`, so the new section is the selected section of the page.
 - **`descriptionItem` help popover no longer breaks (or injects markup) when the help text contains quotes**: `tpl_help.php` put `$this->help` raw into a single-quoted `data-content` attribute, so an apostrophe truncated the attribute and any HTML in the field was unescaped in the page source. The value is now `htmlspecialchars`'d with `ENT_QUOTES` into a double-quoted attribute; Bootstrap still receives the original string after attribute decode (`html: true` popovers and copy-to-clipboard keep working). No database change.
 - **CMS text fields no longer accumulate HTML entities on every save**: Property inputs of type `text` are stored already escaped (`CmsUpdateController::secure_field`). The CMS edit form escaped that stored value again for the `value` attribute, so editors saw `&amp;` / `&lt;` literally and each save stacked another escape (`&` → `&amp;` → `&amp;amp;` …). `CmsView` now `htmlspecialchars_decode`s `text` content before the attribute escape so display and save stay stable. No database change.
 - **Post-login / post-2FA redirect no longer lands on a stale AJAX or plugin URL**: `last_url` could be a background call that only shares the page path (e.g. a plugin query param starting with `__`), so after login the user was sent to a non-page request. `Router` now skips updating `last_url` for non-document requests (Fetch Metadata / XHR / non-HTML Accept) and treats `__…` query params as non-frontend. If `last_url` is still unusable, `Login::get_target_url()` falls back to `second_last_url`, then the default. No database change.
 - **CMS import: stored XSS closed, imported values are validated and sanitized like in the editor**: the import wrote names and field contents to the database as they were in the file, so a crafted file could store scripts (e.g. in a `text` field or in a section name) which ran later in the CMS or on the page. The import now builds a plan of the whole file first (nothing is written) and checks every value with the methods of the editor, `CmsModel::check_field_content()` and `CmsModel::secure_field_content()` (the content of an export is sanitized already, so existing entities are not encoded twice): `json`, `number`, `style-bootstrap` and `type-input` values must be valid, `text`, `textarea`, `style-list`, `style-bootstrap`, `type-input` and `checkbox` values are HTML-escaped, and the fields which the editor stores as authored content (`markdown`, `markdown-inline`, `code`, `condition`, `data-config`, `select-…`) stay unchanged, exactly as there. A value which is not valid refuses the whole import: nothing is saved and the message names the section, field, language and gender. Section names are reduced to letters, numbers, `-` and `_`; a field which is defined twice and meta data which is not valid JSON are refused. `CmsModel::TYPE_INPUT_VALUES` is the one list of `type-input` values for the dropdown of the editor, the validation of the editor and the import (`hidden` is part of it). Texts of the file in the result messages are HTML-escaped and their Markdown and URLs are neutralized, because the controller renders the messages as Markdown (`CmsImportController::escape_message()`). No database change.
 - **CMS: importing a section, *Add section* with an existing section, move and remove only change the page which is edited**: the ids of the parent sections came from the request and were not checked against the page, so a crafted request could attach a section to (or detach one from) a list of a page the user may not edit. The target list must now belong to the page which is edited (`CmsModel::is_section_on_page()`, based on the new `PageDb::fetch_section_lineage()` which returns the pages and ancestors of a section), an import into a page or into a section needs *update* access to that page, and a refused request tells the reason (`CmsModel::get_link_error()`, shown as alert). No database change.
 - **CMS (new UI): moving a section into another list by drag and drop is one atomic request (`move-section-link`)**: it used to take two requests (add to the new list, then remove from the old list), so a refused or failed first request still detached the section from its old list and the section was lost from the page. `CmsModel::move_section_link()` does both in one transaction: the section is moved or nothing changes. The answer always shows the real state of the outline: a refused move shows its reason and the section stays where it was, a failed request reloads the outline. Moves inside one list (drag and drop, arrow buttons) are unchanged. No database change.
 - **CMS: circular references between sections are refused**: a section could be placed inside itself or inside one of its own children (*Add section* with an existing section, move), a loop which has no end when the page is rendered or exported. `CmsModel::creates_cycle()` (the ancestors come from `PageDb::fetch_section_lineage()`) refuses it with *A section cannot be placed inside itself or inside one of its own children (circular reference).*; the drag and drop of the outline does not offer a drop into the section itself either. An import file in which a section contains itself is refused, and the export stops with a message instead of looping if it meets such data (`CmsExportModel::enter_section()`). No database change.
 - **CMS: exporting a section checks the access rights**: every user who could open the export route could export any section by its id. The user now needs *select* access to at least one page which contains the section (directly or through one of its ancestors, `CmsExportModel::can_export_section()`); a section which is not assigned to a page has no page to inherit the rights from and stays exportable for the users who may open the export route. No database change.

### Improvement
 - Soft-delete (`UserInput::delete_data`, used by formUserInput / showUserInput / entryRecordDelete) queues formActions with trigger `deleted`. Existing queued jobs for that record are cancelled first so actions on delete can schedule new jobs without being cleared immediately.
 - Form updates pass the style’s `own_entries_only` into `save_data` (admins can update other users’ rows when that flag is off).
 - `get_form_entry_record` returns a single associative row for edit preload.
 - **`formUserInputLogList` soft-refresh lifecycle events**: the AJAX soft-refresh dispatches `selfhelp:loglist:before-replace` on the old root (before it is replaced) and `selfhelp:loglist:after-replace` on the new root, each bubbling with `detail: {root, sectionId}`, so extensions that mount widgets inside the list can unmount/remount cleanly. No behavior change for existing sections.
 - **`formUserInputLogList` `values_map` templates resolve Global Values**: after the row placeholders (`{{value}}`, `{{field}}`) a cell template also resolves Global Values, so a key can be built from the row, e.g. `{{woop_{{module_id}}_title}}` becomes the Global Value `woop_module_1_title` of the user's language (the list stores codes only, the translated texts live in Global Values). Row values are now brace-neutral (`{` / `}` are written as entities, identical on screen), so text a participant typed can never form a placeholder. No database change (the `values_map` help text in migration 44 mentions it).
 - **`formUserInputLogList` extension seams**: `FormUserInputLogListView` extracts the New-record CTA into an overridable `output_new_button()` (used by `tpl_list`/`tpl_empty`) and widens `get_frontend_config()` to `protected`, so subclass styles (e.g. plugin interview styles) can replace the CTA or extend the frontend config without duplicating the list markup.
 - **`formUserInputLogList` ships a finished default look**: both layouts and the form modals are styled on Bootstrap 4 tokens only, identical to what the plugin style `llmFormLogList` shows. Table: one bordered, rounded box (DataTables search/length/info/paging sit inside it) with muted uppercase headers, row dividers and row hover. Cards: bordered cards with a soft shadow and the translated column label above each value. The edit action is an outlined pill; the edit/new and delete modals get a rounded shell with a soft shadow and a divided header. Theme it with the custom properties `--ful-accent` (default: Bootstrap `--primary`), `--ful-border`, `--ful-surface`, `--ful-muted`, `--ful-radius` on the section, a wrapper or `:root`. The look rules have class-level specificity, so project CSS written after them overrides them; add the class **`formUserInputLogList-bare`** to a section's CSS field to switch the whole look off and keep only the structural rules (use it for fully custom lists that bring their own card/label markup). New styling hooks: `formUserInputLogList-table-wrap`, `-col`, `-cell` (next to the existing `-actions-col` / `-actions-cell`), plus a language-independent `data-field="<fields_map key>"` on every table header/cell and card cell (cards keep the translated `data-header`); the header → field lookup is the new `FormUserInputLogListModel::get_list_header_field()`. Also fixed: DataTables' sort-icon padding no longer pushes the header and body columns of non-sortable columns out of line, and a table that only just fits its box no longer shows a stray horizontal scrollbar (`formUserInputLogList.js` marks it `ful-dt-fit`). Markup only gained classes/attributes, nothing was renamed or removed. CSS, templates and JS only: no database change, no cache clearing; `css/ext/styles.min.css` and `js/ext/styles.min.js` are rebuilt for production.
 - **CMS (new UI): the *Add section* modal** is opened by the *+* of the outline (*Add section* of the toolbar, *above* / *below* / *inside* of a section, or the placeholder of an empty container) and always knows its target, so the section lands exactly there and is selected afterwards. Tabs: *New Section* (the styles grouped by style group with a live search by name **and** description, the description of the chosen style is shown), *Unassigned Section*, *Reference Section* and *Import Section* (JSON file). `CmsModel::get_grouped_style_list()` provides the grouped list; the modal replaces the old add-section markup of the new UI (`tpl_empty_page_add_section.php` is removed). The old UI is unchanged.
 - **CMS (new UI): the state of the sidebar menus is kept**: *Configuration*, *Page Index* and *Navigation Hierarchy* stay as the user opened / closed them when sections are selected, properties are saved or the edit mode is toggled (they were collapsed again by the reload of the content). The outline stays editable after a successful change (`CmsModel::get_requested_mode()`: the controller switches the model to the `select` mode after a change, the outline now looks at the requested mode).
 - **CMS import: pages and sections are written with a handful of statements**: the import plans the whole file in memory first (the ids of styles, fields, languages and genders are loaded once, the names are made unique in chunks) and writes it with multi-row inserts (at most 200 rows / 1 MB each) in one transaction, no matter how many sections the file contains. A section with 100 children and 2,900 translated field values needs 24 statements instead of 11,903 (0.06 s instead of 0.81 s on the development database), the content in the database is identical. No database change.
 - **CMS export / import: a section which is used in several places stays one section**: a section can be linked in several lists (e.g. a `refContainer` which is referenced from several places); the export lists it at each place with its id. The import now creates a section which occurs several times in the file (same id, style and name) once and links it everywhere, so shared content stays shared; before, every occurrence became an independent copy. The file format did not change. A section which is referenced from outside of the exported section or page cannot be part of the file and is imported as a copy. The import also uses the methods of the editor for lists, positions and validation (`CmsModel::get_link_target()`, `get_next_position()`, `check_field_content()`, `secure_field_content()`) instead of its own copies. No database change.
 - **CMS (new UI): the code of the removed in-page preview is gone**: since the outline replaced the rendered page, nothing wraps the rendered sections of the new UI anymore. Removed: the holder markup of the sections (`StyleView::output_style_for_cms()`, the branch in `BaseComponent::output_content()`, the templates `tpl_style_holder_ui_cms.php`, `tpl_style_children_holder_ui_cms.php`, `table/tpl_cms_table.php` and `validate/tpl_custom_fields_edit.php`, the new-UI branches of `TableView` and `ValidateView`) and the rules of `cms_ui.css` which only the preview used. A render comparison of 22 real sections (several styles, new / old UI, CMS route / normal route) shows the old UI and the pages outside of the CMS byte-identical and the new UI on CMS routes without the holder markup. The old UI (user preference *Enable old UI*) is unchanged and still renders the preview, so its code stays. No database change; the bundles `css/ext/styles.min.css` and `js/ext/styles.min.js` do not contain the removed code.
 - **CMS (new UI): the *Add section* modal shows the complete description of the chosen style**: the description was cut after 220 characters and shown as small grey plain text, so its formatting (bold, code, links) was lost and the longest descriptions ended in the middle of a sentence. It is now rendered as Markdown in an info panel below the dropdown (Parsedown safe mode: raw HTML is escaped, links open in a new tab with `rel="noopener noreferrer"`); a description which continues a sentence starts with the name of the style. The panel is hidden until a style is chosen and reset when the modal is opened again, it wraps long URLs and scrolls if a description is very long. The search of the dropdown still matches names and the complete description as plain text. `CmsModel::get_grouped_style_list()` returns `description` (plain text) and `description_html`. CSS / JS / templates only: no database change.

# v7.11.4
### Improvement
 - **Admin Data no longer loads columns whose names start with `_`**: `DataModel::getFormFields()` now passes an explicit `selected_columns` list (all `dataCols` except `_…`) into `get_data()`, so large SurveyJS payloads such as `_json` or `_my_question` stay out of the admin grid query and HTML. API export, `data_config`, and other `get_data()` callers are unchanged. Client-side column hide in `data.js` remains as a backup. No database change.

# v7.11.3
### Bug Fix
 - **`{{}}` interpolation no longer breaks SurveyJS / JSON Mapper when values contain tabs or other control characters**: `PageDb::replace_calced_values()` already turned newlines into `\n`, but left raw TAB and other C0 controls in the string. Those invalidate JSON (`Bad control character in string literal`), so `json_decode` of survey config and JSON Mapper meta failed for some users (empty survey: “Es sind keine Fragen vorhanden”). Tabs are now escaped as `\t`; remaining C0 controls as `\uXXXX`. No database change.

# v7.11.2
### Bug Fix
 - **Custom `data_config` fields that use meta columns (`id_users`, `record_id`, …) with `all_fields: false` work again**: `get_data_config_selected_columns()` no longer passes meta/system column names into `get_dataTable_with_filter`'s `selected_columns` filter. Those columns are not dataCols, so filtering on them alone made the procedure return no rows (while `all_fields: true` still worked). Meta names are excluded from the filter; if only meta fields remain, all columns are loaded so the custom `field_holder` can still resolve. No database change.

# v7.11.1
### Improvement
 - **Skip `data_config` retrieval, dynamic interpolation, and condition calculation in CMS**: `StyleModel` no longer fetches `data_config` tables, resolves dynamic placeholders, or evaluates section conditions when rendering CMS pages, and `EntryListModel` / `EntryRecordModel` skip loading entry records in CMS mode. In the new CMS UI, `CmsView` also skips instantiating the unused `page-view` component tree when a specific section is selected.
 - **Cache `data_config` results per section and respect `fields` column selection**: `StyleModel::calc_dynamic_values()` reuses retrieved `data_config` data across fields of the same section instead of querying once per field, and `BaseModel::get_data_config_selected_columns()` includes columns listed in `fields` when `all_fields` is disabled.

# v7.11.0
### Bug Fix
 - **Missing static files no longer stall CMS pages**: Requests for missing images, fonts, stylesheets or `*.js.map` source maps were rewritten to `index.php`, rendered the full "missing" page and held the PHP session lock, so the page's own AJAX calls queued for seconds. Fix: `.htaccess` answers those extensions with a plain 404 (`/admin/asset_delete/...` exempt). Behind nginx: `location ~* \.(?:css|js|map|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|otf|eot)$ { try_files $uri =404; }`. No database change.
 - **Unmatched URLs no longer re-match every route hundreds of times**: `Router::is_active()` cached only a successful match, so an unmatched URL re-ran `match()` over all routes for every nav check. A failed match is now cached too (`NULL` = not resolved yet). No database change.
 - **Remove duplicate other-users query and index `user_activity.timestamp`**: The discarded `get_other_users_editing_this_page()` call in `Selfhelp.php` is gone; the real check stays in `BaseView::output_check_multiple_users()`. Migration `43_update_v7.10.0_v7.11.0.sql` adds `idx_user_activity_timestamp` and sets the database version to v7.11.0.
 - **Unclosed HTML in markdown no longer swallows the CMS chrome**: Missing end tags in section content could pull `#properties` and the add-section modal into the page tree. Fragments are scanned and only the missing end tags are appended; author content is otherwise left unchanged. No database change.

# v7.10.1
### Bug Fix
 - **CMS properties panel no longer vanishes when page HTML is unbalanced**: Unclosed tags in section content (commonly raw HTML inside markdown) were pulling `#properties` and `#ui-add-section-modal` into the page tree, so the properties panel height collapsed to ~0. Fix: auto-balance markdown HTML fragments via `DOMDocument` on render, and emit the add-section modal before the page preview so it cannot be nested into broken content. No database migration required.

# v7.10.0
### New Feature
 - **`languagePicker` style**: lets a visitor change the interface language from any page, not only the footer. It renders every language configured in the CMS, so it needs no per-page configuration, and it renders nothing when only one language exists — the same rule the footer follows. Fields: `display_style` (`buttons`, the default, or `select`), `redirect_at_select` (a page keyword to open once a language is chosen; empty reloads the current page, which is what the footer does), and `label`. The behaviour ships as a js include rather than an inline handler because the page CSP pins a script hash, which voids `unsafe-inline` and blocks every inline `<script>` (see `BasePage::getCspRules()`), so an inline picker cannot act on a click. It sets the session language through `AjaxLanguage::ajax_set_user_language`, the endpoint the footer already uses, whose access check is unconditionally true and so works for guests. This makes the language reachable on headless pages and before login — on `login` and `register` a visitor has no profile yet to carry a preference, and a study that hides the site chrome otherwise offers no way to choose at all.
 
# v7.9.1
### Bug Fix
 - **Hide site-menu link when a navigation page has no visible children**: If every `navigationContainer` on a nav page fails its condition, the top-level (and dropdown) navbar entry for that page is omitted so users never get a broken `/…/[i:nav]` URL. Same filter applies to the mobile nav JSON. Relies on `NavModel::get_first_nav_section()` / condition visibility. CMS edit routes still show the link. No database migration required.
 - **Hide navigation items whose section condition fails**: `Navigation::fetch_children()` now skips `navigationContainer` sections (and their children) when the section `condition` evaluates to false for the current user, so nested/accordion nav URL lists no longer show links to content that would not render. Uses cached `PageDb::fetch_nav_children` / `fetch_section_fields` (`CACHE_SECTIONS`); condition *results* are not APCu-cached (user/group/time-dependent). CMS edit routes still show all items. `Condition` gains `decode_condition_content()` and `section_is_visible()`. `NavModel::get_first_nav_section()` uses the same visibility rules so the site menu does not deep-link to a hidden first child. Call sites pass the Condition service: `BasePage`, `NestedListModel`, `AccordionListModel`. No database migration required.
 - **Fix select `max` / `data-size` opening far taller than the configured row count**: Long option labels in narrow panels (e.g. CMS properties) wrapped because `.dropdown-menu .text` used `text-wrap: wrap`. bootstrap-select then measured those tall rows as `liHeight` and multiplied by `data-size`, so `max=8` could become a ~640px menu (~18 visual rows). Fix in `server/component/style/select`: keep option text on one line (`nowrap` + ellipsis), pass `data-size` into selectpicker, and re-apply menu `max-height` from real row height on `shown.bs.select`. Rebuilt `css/ext/styles.min.css` and `js/ext/styles.min.js`. No database migration required.

# v7.9.0
### New Feature
 - **Video watch-progress tracking in `user_activity`**: The `video` style has a CMS field `track_interval_seconds` (default `0` = off). When enabled for a logged-in user, the browser logs `play` and `ended` immediately and `heartbeat` events on the configured interval into `user_activity` (no new table). Each row uses the page `keyword`, `activityType` = `video`, and compact `params` JSON (`event`, `section_id`, `currentTime`, `duration`, `percent`, `source`). Multiple videos on one page are tracked independently by `section_id`. Heartbeats stop after `ended` until the user plays again (replay starts a new session). Guests get no track attributes and the AJAX endpoint refuses non-logged-in requests; `id_users` always comes from the session. Admin `view_users` activity counts exclude `video` rows so heartbeats do not inflate engagement metrics. User activity CSV export now includes `keyword`, `activity_type`, `params`, `exec_time`, and `mobile`. **TODO (mobile):** clients should POST the same payload to `/request/AjaxVideoTrack/track` using the track fields already exposed in `output_content_mobile()`.

# v7.8.2
### Bug Fix
 - **Fix 2FA always failing on production due to a PHP/MySQL timezone mismatch (root cause)**: The 2FA code's `expires_at` was written by PHP (`Login::generate_2fa_code()` via `date()`/`strtotime('+10 minutes')`) while verification compares it against MySQL `NOW()` (`TwoFactorAuthModel::verify_2fa_code()` → `expires_at > NOW()`). The DB connection (`BaseDb`) sets no session `time_zone` and the app never calls `date_default_timezone_set()`, so on a typical Linux production host (PHP in UTC, MySQL in the system/local zone, e.g. UTC+2) the code was born ~2 hours in the past from MySQL's point of view — i.e. already expired — so every verification returned false (`POST …/two-factor-authentication → 302 ?verification_failed=1 → 302 /login`). On Windows dev PHP and MySQL share one timezone, so it worked. Fix: `generate_2fa_code()` now computes `expires_at` with MySQL's own clock via `INSERT … VALUES (…, DATE_ADD(NOW(), INTERVAL <minutes> MINUTE))`, so issuing and checking the code use the same time reference and 2FA is timezone-agnostic. No database migration required. (Recommended hardening: also align the PHP and MySQL timezones server-wide, since other date logic shares this assumption.)
 - **Fix 2FA "Invalid verification code" after the code was already consumed**: A duplicate or concurrent verification request could send the same 6-digit code twice. The first request consumed the code (marked `users_2fa_codes.is_used = TRUE`) and logged the user in, while the second request failed because the code was already used — showing "Invalid verification code" and leaving the user stuck on the 2FA page even though they were effectively authenticated. This was reproducible in production but not locally, where network/proxy/auto-submit timing made the duplicate submit far more likely. Fixes:
   - `TwoFactorAuthController`: short-circuit at the top of the controller — if the session is already logged in (a prior same-session request already verified and consumed the code), forward the user to the post-login target URL (or return a JSON success for mobile) instead of re-verifying. Same-session requests are serialized by the PHP session lock (`session_write_close()` is intentionally not called in `Login::init_session()`), so the second request reliably observes the completed login.
   - `TwoFactorAuthModel::verify_2fa_code()`: clear the `$_SESSION['2fa_user']` marker immediately after a successful verification so an already-consumed code can no longer be re-submitted, and add an `is_logged_in()` wrapper used by the controller.
   - `js/twoFactorAuth.js`: add an init-once guard plus a single-submit guard (`submitFormOnce()`), both stored as flags on the form element (not in a local closure), so the auto-submit triggered by typing the last digit, pasting, or OS/browser OTP autofill can only bind once and POST the code once per page load — even if the init runs more than once.
 - **Note on production-only behavior**: the same-session guard resolves the duplicate-submit case (it relies on PHP serializing requests that share one session). If the real cause is session loss *between* requests, the guard cannot recover the login and the exact infrastructure cause must be confirmed. Things to verify on a production / multi-instance deployment:
   - **Unique `PROJECT_NAME` per instance** — the session cookie is named after `PROJECT_NAME` (`Login::init_session()`); two instances sharing the same name on the same host collide.
   - **Unique PHP `session.save_path` per instance** — otherwise two instances can read/expire each other's session files.
   - **Session cookie scope** — when several instances live under the same domain on different sub-paths, scope the cookie `path` (e.g. to `BASE_PATH`) so cookies don't overwrite each other.
   - **HTTPS detection behind a proxy** — in production `DEBUG=0` forces the session cookie `Secure` flag, so the app must correctly see HTTPS (direct `HTTPS`, `X-Forwarded-Proto: https`, `X-Forwarded-SSL: on`, or port 443) or the cookie is dropped.
   - **Load balancing** — multiple app servers need sticky sessions or a shared session store; otherwise the verify request and the follow-up land on different session stores.
   - **PHP vs MySQL timezone** — `expires_at` is written with PHP's `date()` while the lookup compares against MySQL `NOW()`; a timezone mismatch can make codes appear expired.
 - **Fix redirect to the login page after a successful 2FA verification (production-only)**: After entering the correct 2FA code, users on production were redirected back to the login page instead of home / their last visited page, while it worked locally. Root cause: `Login::get_target_url()` returned `users.last_url` from the database **without validating it**, so a stale or invalid value (e.g. an old `login` or `two-factor-authentication` URL stored before URL filtering was introduced in v7.6.6) was used as the post-login redirect target and bounced the user straight back to login. Local databases were clean, so the bug only surfaced on existing production databases. Fixes:
   - `Login::get_target_url()`: validate `last_url` with `Router::is_frontend_page()` before redirecting to it; if it is not a valid frontend page, fall back to the default (home). The `target_url` path was already validated; this brings `last_url` to parity.
   - `Router::is_frontend_page()`: explicitly exclude the `two-factor-authentication` page (in addition to `login`) so it can never be stored as `last_url` nor used as a redirect target — this also prevents a redirect loop back to the 2FA form.
   - No database migration required; the validation on read makes existing stale `last_url` values harmless, and `update_user_last_url()` already filters them out going forward.
 - **Make 2FA code consumption atomic (HTTP/2 duplicate-submit hardening)**: `TwoFactorAuthModel::verify_2fa_code()` now claims the code with a single conditional `UPDATE ... SET is_used = 1 WHERE ... AND is_used = 0` and decides success from the affected-row count, instead of `SELECT`-then-`UPDATE`. Production enables HTTP/2 (`Protocols h2 http/1.1`), so a browser can deliver two near-simultaneous POSTs of the same code; previously one request consumed the code and logged in while the other "failed" and could overwrite the session with a logged-out state, bouncing the user back to login. Now whichever request loses the atomic claim detects that the same still-valid code was just consumed and also logs in, so both requests end up authenticated and redirect to the target page. No database migration required.

# v7.8.1
 - propelry check for unsaved changes in textarea

# v7.8.0
### Bug Fix
 - **Fix hook_overwrite_return cross-chain collision**: Rewrote the `schedule_hook_overwrite_return` chaining mechanism in `Hooks.php` to only place `uopz_set_return` on target methods, never on intermediate hook methods. The old approach chained hooks by setting `uopz_set_return` on each hook's `exec_function` to redirect to the next hook, which caused collisions when two different chains (e.g. `CmsView::create_field_form_item` and `CmsView::create_field_item`) shared the same `exec_function` — the second chain's override would silently overwrite the first, routing edit-mode hooks through view-mode logic (disabled dropdowns). The new implementation stores the full hook chain in a static registry and passes chain context (`_hook_chain_key`, `_hook_chain_index`) through the args array. `BaseHooks::execute_private_method` is now chain-aware: it traverses the chain by decrementing the index and calling the previous hook, falling through to the original method via reflection when the chain is exhausted. This fix is fully backward compatible — existing plugins require no changes, and plugins can now safely reuse the same `exec_function` name across multiple hook registrations without risk of collision.

### Improvement
 - `#last_user_page` now reads from `users.last_url` in the database instead of the session-based `HTTP_REFERER` tracking, making it reliable across sessions and independent of browser referer headers
 - Track `second_last_url` in the `users` table so `#last_user_page` links avoid pointing to the current page; when `last_url` matches the current page, the link falls back to `second_last_url`
 - Simplify `Login::get_target_url()` to use the DB `last_url` as the single source of truth for post-login redirects

### New Feature
 - **Refresh Events System**: Generic page-level polling mechanism for background task notifications
   - New `refresh_events` and `refresh_events_sections` database tables for user-specific event queuing
   - New `enable_event_listener` and `event_listener_interval` page fields configurable via CMS
   - Fields attached to page types: core (2), experiment (3), emails (7) — any page of these types can enable polling
   - New core `AjaxRefreshEvents` AJAX endpoint (`/request/AjaxRefreshEvents/check`) for lightweight event polling
   - New core `js/ext/event-listener.js` client-side script that polls for events and silently refreshes specified sections
   - `BasePage::output_event_listener()` automatically injects the polling activation element when enabled on a page
   - Currently used by LLM scripts plugin to refresh pages after async script execution; mechanism is generic and extensible to any plugin or background task
 - **Event Refresh Loading UX**: Generic opt-in loading indicators for sections refreshed by the event listener
   - Any component template can add `data-event-refresh-loading="1"` to its wrapper element to opt in
   - **Loading overlay**: When a form is submitted on an event-listener page, sections containing opted-in elements receive a semi-transparent overlay with a Bootstrap spinner and "Processing..." label
   - **Session persistence**: Loading state is saved to `sessionStorage` before form submit so the overlay reappears after full page reload
   - **Refresh animation**: When the event listener refreshes a section, the overlay is removed and a brief blue highlight pulse (1.5s) draws attention to the updated content
   - **Stale protection**: Stored loading state is discarded after 2 minutes to prevent stale overlays
   - **Auto-cleanup**: Loading overlay is automatically removed after 2 minutes as a safety timeout
   - **Zero configuration**: Works automatically for any component that adds the data attribute; no additional JavaScript or CSS setup required
   - **How to use**: Add `data-event-refresh-loading="1"` to a component's wrapper element that is inside a section refreshed by the event listener. Example: `<div class="my-component <?php echo $this->css; ?>" data-event-refresh-loading="1">`

### Mobile Support
 - Include plugin CSS files in mobile `external_css` response — `BasePage::get_external_css_for_mobile()` now traverses `PLUGIN_SERVER_PATH` subdirectories and includes `css/ext/*.css` from all installed plugins
 - Add `enable_event_listener` and `event_listener_interval` fields to `output_base_content_mobile()` JSON response so the mobile app can poll for refresh events
 - separate request from app and mobilePreview from web when the cookies session is created

# v7.7.0
### New Feature
 - add `selected_columns` field to `entryList` as a multi-select field to control which data table columns are loaded
 - dynamically reload selectable `selected_columns` values in CMS when `entryList.data_table` changes
 - extend procedure `get_dataTable_with_filter` with a selected-columns parameter so only chosen data columns are loaded (meta/system columns remain available)
 - optimize `data_config` loading to pass selected columns to `get_data`, fetching only required fields for faster interpolation

# v7.6.10
 - update `moment.js` to v2.30.1

# v7.6.9
 - adjust `update_user_last_url` to be called on all requests that set the user activity
 - properly set `target_url` on login if there is no `last_url` from the user

# v7.6.8
 - adjust `log_user_activity` to set the debug start time in the router, this way the log user activty can be customly set in plugin if they have to exit requests easrly

# v7.6.7
 - Modified Ajax autoloader in `AjaxRequest.php` to load Ajax classes from plugin directories

# v7.6.6 
 - fix redirect to last user page when used `#last_user_page`
   - Add comprehensive URL filtering to prevent redirects to login, backend, and API pages
   - Exclude API requests with action parameters (e.g., LLM plugin endpoints)
   - Add path pattern detection for API endpoints when HTTP_REFERER lacks query parameters
   - Unify URL validation logic between BasePage session storage and Login database storage
   - Prevent users from seeing raw JSON when redirected after login
   - Add fallback to home page when no valid last page exists
 - Add support for `@user_code` placeholder in email templates
   - Email templates can now use `@user_code` to dynamically insert the recipient's validation code
   - Works in both action-triggered emails and direct email sending
 - properly save `keyword` in `user_activity` table

# v7.6.5
 - build gulp for css and js files

# v7.6.4
 - Updated database character set from `utf8` to `utf8mb4` to ensure full Unicode support.
 - Improved handling and storage of special characters in the database.

# v7.6.3
### Bugfix
 - properly save `input` with quotes (`"`) as text

# v7.6.2
### Bugfix
 - wrap all usage of `groups` and make them compatible with MySQL 8

# v7.6.1
### Bugfix
 - wrap all usage of `groups` and make them compatible with MySQL 8

# v7.6.0
### Bugfix
 - properly export and import `meta` field for sections

# v7.5.3
### Bugfix
 - properly send `2FA` verification code to the user

# v7.5.2
### Bugfix
 - fix script `32_update_v6.17.0_v7.0.0` add `DELIMITER ;` at the end

# v7.5.1
### New Feature
 - prepare output for `external auth` in `login` style
 - separate the login function in `login` controller
 - add permissions to `stefan.kodzhabashev@unibe.ch` to impersonate users

# v7.5.0
### New Feature
 - add `requires_2fa` parameter to `groups` style. When enabled the user must enable 2FA to access the group.
 - add table `users_2fa_codes` to store 2FA codes
 - adjust procedure `add_table_column` and `drop_table_column` to add or drop a column from a table to work with special keywords used for table or column names
 - for `json` field type, if decode failed or still a string (likely double-encoded) then try to strip slashes and decode again
 - add `email_2fa` and `email_2fa_subject` fields to `email` page
 - add `two-factor-authentication` page
 - add `twoFactorAuth` style
 - set column `requires_2fa` to `1` for group `admin`
 - add admin users. The users are invited. IN order to get a password just request a new one and a reset email will be sent.
   - `stefan.kodzhabashev@unibe.ch`
   - `simon.maurer@unibe.ch`
   - `walter.siegenthaler@unibe.ch`
   - `samuel.stucky@unibe.ch`   

### Bugfix
 - properly delete jobs for action with enabled option `Clear Scheduled Jobs for This Action`. Before it deleted all jobs based on this action, now only jobs for the current user are deleted.
 - properly check if the user has access to delete a page

# v7.4.1
### New Feature
 - add `@id_users` as global variable accessible for dynamic content, comparison, load, etc

# v7.4.0
### New Feature
 - add `own_entries_only` parameter to `entryRecordDelete` style. When enabled the user can only delete their own entries.

# v7.3.1
### New Feature
 - update group functionality
 - add `own_entries_only` parameter to `save_row` method, now we can save_data for all users if explicitly enabled. Used for sharing a record between users.

# v7.3.0
### New Feature
 - add `clockwork` to track performance and debugging
 - `assets` folder is now protected from being rewritten with `.htaccess` 
 - add `clockwork` page that is accessible only by the admin and it returns the clockwork metadata
 - log the `debug` info with with clockwork

# v7.2.2
### Bugfix
 - #517 - properly check the conditions when executing a mail to be checked based on the user who entered the record that triggered the action and generating the job. This update corrects the condition check during mail execution. Previously, the system validated the wrong user when determining whether to execute the mail check. The job generation remains unchanged, but now the condition is properly verified using the user who entered the triggering record, ensuring accurate and reliable execution.

# v7.2.1
### Bugfix
 - Fixed Cron Job Email Notifications: Implemented output buffering (ob_start() and ob_end_clean()) to capture and discard any unintended whitespace or output from cron jobs, preventing unnecessary email notifications.

# v7.2.0
### New Feature
 - change the config column in formActions to `json`
 - replace `delete_scheduled` property in the config to `clear_existing_jobs_for_record_and_action` - When enabled, if the record is updated, any jobs associated with both the record and this action will have their status updated to 'deleted' before new jobs are scheduled. This ensures that outdated jobs are flagged and no longer executed, while still preserving their historical data.
 - add `clear_existing_jobs_for_record_and_action` action - When enabled, all jobs already scheduled for this action will have their status updated to 'deleted' before new jobs are scheduled. This prevents duplicates and conflicts while keeping a historical record of the jobs. 

# v7.1.1
### Bugfix
 - correctly check dynamic form values for actions based on the correct trigger type

# v7.1.0
### Bugfix
 - #509 - properly resize `showUserInput` when is inside a collapsed `card`
 - save `formAction` even if the config is really big. 

# v7.0.22
### Bugfix
  - properly save `formUserInputRecord` when there are multiple forms on the same page 

# v7.0.21
### Bugfix
  -  properly treat `null` values from `dynamic` data and replace it as an empty value

# v7.0.20
### New Feature
 - add `German` localization for the datepicker

# v7.0.19
### New Feature
 - #511 add `impersonate_user_code` as `overwrite_variable` in `form actions`. When enabled if the form submit this variable, the system search for a user with that code and if found, execute the action for that user. This is used for telephone interviews where the researcher links data to the participant.

# v7.0.18
### Bugfix
 - ensured that data received from a form is accurately type-checked, with each field's type properly validated and set accordingly.

# v7.0.17
### Bugfix
 - #499 - Add `.htaccess` file in the `assets` folder to enable CORS for mobile asset loading

# v7.0.16
### New Feature
 - add new `type-input` for style `input` called `anonymous-holder`. It convert the input into `******`

# v7.0.15
### Bugfix
 - adjust script `32_update_v6.17.0_v7.0.0` to work with older than MySQL v8

# v7.0.14
### Bugfix
 - properly schedule `reminders` based on actions

# v7.0.13
### New Feature
 - #505 properly set the `@user_email`

# v7.0.12
### New Feature
 - #505 add `@user_email` as global variable

# v7.0.11
### Bugfix
 - properly keep `JSON` structure when interpolating data

# v7.0.10
### Bugfix
 - properly upload assets as static data and delete them after the user_input refactoring

# v7.0.9
### Bugfix
 - fix ajax check call for `get_data_table` when registered. So far it is only used in `https://dab-data.edu.unibe.ch`. It is recommended not to be used as it gives access to the data.

# v7.0.8
### Bugfix
 - fix loading `showUserInput` without any data

# v7.0.7
### Bugfix
 - fix a bug in `32_update_v6.17.0_v7.0.0` script where in rare cases some columns did not have unique names.

# v7.0.6
### Bugfix
 - when a group or groups are assigned to a validation code, they are properly added to the registered user in combination with the groups in the `registration` style

# v7.0.5
### Bugfix
 - fix loading data from `data_config` as `all_as_array`

# v7.0.4
### Bugfix
- add end of line to all update SQL scripts

# v7.0.3
### Bugfix
 - add end of line to sql script v6.13.0

# v7.0.2
### Bugfix
 - properly install DB with names that are keywords for MySQL

# v7.0.1
### Bugfix
 - #503 - properly clear `user_input` data

# v7.0.0 - BIG UPDATE - please backup and in case of in issues contact stefan.kodzhabashev@unibe.ch
### Plugins Compatibility Requirements
 - SurveyJS v1.3.6+
 - Qualtrics v2.3.4+
 - R serve v1.2.4+
 - LabJS v1.1.2+

### New Feature
 - unify how all user data is saved
 - add `scope` to `dataConfig`, now for each data source could be added a separated scope. If a scope is added then the variables will be set as `scope.var_name` and later could be interpolated like this
 - add field `formName` to style `showUserInput`; Set the data from `source` field to the formName and remove the `source` field
 - rename style field `formName` to `data_table`
 - rename fieldType `select-formName` to `select-data_table`
 - update `hint` for field `data_table` in styles: `entryRecord` and `entryList`
 - add field `fields_map` in style `showUserInput`; Loads the defined fields from the mapper in the table visualization.
 - remove fields `submit_and_send_label`, `email_body`, `submit_and_send_email`, `email_address` and `email_subject` from form styles. This functionality can be achieved with actions
 - remove style `emailForm`
 - add new style `entryRecordDelete`
 - check if there is an `user_input` change that came from a controller somewhere. It is used to reload the view children for the dynamic styles like `entryList`, `entryRecord`, `dataContainer` and `Loop`
 - change `scope` to be add it with `.` instead of `_` as prefix
 - rename field `label_continue` to `confirmation_continue` and `label_message` to `confirmation_message`
 - show `name` and `displayName` for tables in `admin/data`
 - #492 - do not show `user_name` in `Admin\Data`. Instead now add `user_code`
 - #474 - rename field `source` to `img_src` and make it `content` field and it can be set differently for each language
 - #474 - add `height` and `width` fields for style `image`
 - #465 - add page `cache` from where the DB cache can be cleared when a DB update is run
 - #462 - add new `checkbox` field `markdown_editor` in style `textarea`. When enabled the textarea is loaded with a Markdown editor.
 - #479 - add new component `dataDelete` with new page url `/admin/data/[i:id_dataTables]`. At this page the user can mark data records as deleted, delete columns from the `dataTable` or delete the `dataTable`
 - Expand `StyleComponent`, now style from this type can be used internally when the style info is passed.
 - add field `own_entries_only` to style `showUserInput`
 - controller alerts properly load markdown and can load alert messages from session

### Bugfix
 - set values for `JSON` content fields properly in CMS
 - in function `replace_calced_values`, when json object is sent use `JSON_UNESCAPED_SLASHES`
 - in function `replace_calced_values` check if the content is an json and if it is then do not add slashes
 - in function `replace_calced_values` properly escape `\n` and `\r`
 - in function `replace_calced_values` properly replace `"` with `'` for JSON objects
 - #498 - properly load home icon if set for mobile apps
 - in style `checkbox` if no value is set but there is a default one we use it
 - properly align items in a `card` header
 - when select a scheduled job with wrong id, properly show that a job with that id does not exists
 - properly set the language for validation 

# v6.17.0
 - #500 migrate firebase notifications from [php-fcm](https://github.com/EdwinHoksberg/php-fcm) to [firebase-php](https://github.com/kreait/firebase-php)

# v6.16.4
 - change function `get_user_group` in `Condition` to be a public function

# v6.16.3
### Bugfix
 - use `JSON_UNESCAPED_UNICODE` when replacing dynamic values

# v6.16.2
### Bugfix
 - improve loading `scheduledJobs`

# v6.16.1
### Bugfix
 - when a data record is changed and jobs should be deleted based on the `action` update, they are deleted only for the selected action and not all scheduled jobs for that record

# v6.16.0
### New Feature
 - add index `idx_transactions_table_name` to table `transactions` for column `table_name`

### Bugfix
 - improve `view_form`, it should be faster
 - improve `view_users`, it should be faster
 - properly saving special characters in `formUserInputLog` and `formUserInputRecord` styles

# v6.15.3
### Bugfix
 - properly retrieve `@user_name` in notification's subject

# v6.15.2
### Bugfix 
 - when a record is updated and `Delete jobs` is checked for an action, we delete all scheduled jobs for this record not only the one scheduled from this action.

# v6.15.1
### Bugfix 
 - return HTML decoded content for mobile for style `input`

# v6.15.0
### New Feature
 - #487 - keep the `record_id` for the scheduled actions. Add two columns one for `INTERNAL` data type - `id_user_input_record` and one for `EXTERNAL` data type - `id_uploadRows`
 - add extra info from which record a job was scheduled to `scheduledJobs` entry view
 - move `id_section_form` info from table `user_input` to table `user_input_record`. Normalize data. <span style="color:red">**Potential issues with very old SelfHelp versions. Some of the data may not be visible in Admin->Data. It should be visible in the old user input export.**</span>
 - make function `calc_condition` public and return the result in  `StyleModel`. This public function should be called to check the condition status when there is some custom logic in the `controller` or `component` of the style
 - #487 saving `INTERNAL` data checks if there is scheduled actions for this `record_id` and if there are any they are deleted (change status to deleted)
 - #487 add field `delete_scheduled` in `jobConfig.json`. When enabled previously scheduled jobs will be deleted if they are in status `queued` when the record is updated
 - #490 - add `repeater_until_date` in `jobConfig.json`. Define repetition of the blocks. This feature enables users to schedule recurring jobs or events based on different intervals. Users can select from options such as 'Every day,' 'Every week,' or 'Every month' to set up the recurrence pattern. For 'Every week,' users have the flexibility to choose specific weekdays on which the job should occur. For instance, they can select Monday, Wednesday, and Friday as the days for the job to repeat. Similarly, for 'Every month,' users can specify particular days of the month for the job to recur. For example, they might choose to repeat the job on the 1st, 15th, and 30th days of each month. This functionality allows users to customize their scheduling preferences according to their specific needs and requirements. Additionally, users must set a deadline date, which is mandatory and always used, to indicate the date after which no more jobs will be scheduled.
 - #487 - add `trigger_type` = `deleted`. When a record is deleted from `showUserInputForm`, it triggers the delete. All scheduled jobs in status `queued` related to the record are moved to status `deleted`.

# v6.14.0
### Bugfix 
 - when queuing notifications check if the parameter is array.
 - keep info for all executed blocks from all actions. Does not overwrite them.
 - check actions with repetitions for `weeks` or `months` if the days and week days selected. If they were not we will use the current week day or the current month day.
 - update `jobConfig.json` schema. Add information that on weekly or monthly repetition, in cases where nothing is selected it will use the current week day or current month day.
 - #491 - access to `ajax_set_user_language` is granted when a `DB role` with `core` access is created
 - #488 - fix default fallback for sections' translation
 - #488 - fix default fallback for pages' translation

### New Feature
 - do not show pages with action type `ajax` in CMS page index 

# v6.13.1
### Bugfix 
 - check if `SESSION_TIMEOUT` is defined
 - add `SESSION_TIMEOUT` to  `globals_untracked.default.php`

# v6.13.0
### Bugfix 
 - #482 - fix `CMS Preferences` typo
 - #480 - `READS SQL DATA DETERMINISTIC` to the functions and procedures
 - #483 - change the type of field `label` from `text` to `markdown-inline`
 - #477 - fix HTML tags in the style `markdownInline`
 - #476 - reload page after the section is deleted
 - #485 - add condition to reminder if the reminder is `mail`, now it was added only for `notifications`
 - #466 - fix dropdown selection in `Form Actions`

### New features
 - rename `Globals` to `Configurations`
 - #478 - add `SESSION_TIMEOUT` in `globals_untracked.php`, the default value is 3600 seconds = 1 hour.
 - #475 - remove `checkbox` option from `input` style. For the inputs already set to `checkbox` will continue to work.
 - #485 - add `condition` and `condition_on_execute` for reminders 

# v6.12.2
### New features
 - improve style `descriptionItem`. Now the help close only when click outside of the help modal. Add automatic button for code copy

### Bugfix 
 - strip slashes for `JSON` field only when the style is `select` 
 - #480 - fix SQL script `v6.12.0` by enabling `log_bin_trust_function_creators` and then disabling once the script is over

# v6.12.1
### New features
 - add global function to pull git version
 - return `is_headless` property for pages from a `mobile` request

### Bugfix 
 - improve `uploadTable` - EXTERNAL save
 - [sh-selfhelp_app issue](https://github.com/humdek-unibe-ch/sh-selfhelp_app/issues/11) - decode the special characters

# v6.12.0
### Bugfix 
 - fixes for php 8.3
 - increase `group_concat_max_len` to `32000000` in the dynamic data procedures

# v6.11.3
### Bugfix 
 - `stripslashes` - the JSON value for `select` style

# v6.11.2
### Bugfix 
 - properly set `scope` to `loopStyle`
 - properly escape `array` when is replaced as dynamic value

# v6.11.1
### Bugfix 
 - fix the usage of `array_merge` in `entryList`. Now next child properly overwrite the previous child
 - fix `cronjob` loading Hooks from `plugins`
 - check if the git version is retrieved before trying to show it

# v6.11.0
### Bugfix 
 - #455 - fix the `altorouter` link in create new page
 - fix `altorouter` links in `impressum`
 - #458 - fix delete page bug
 - #459 - do not load the links in CMS edit mode
 - #453 - set default gender to `admin`
 - #454 - change password - not sanitized
 - #461 - `entryRecord` - show sections from `missing` page when `entryRecord` with wrong id is loaded. The `missing` page can be customized with conditions based on page `keyword` to show different outputs
 - #389 - fix `label_cancel` in `formUserInputLog` and `formUserInputRecord`
 - #387 - fix the redirect issue. Now function `get_url` from the `router` is used
 - #385 - fix delete user account from profile
 - #388 - fix special character that were not loaded correctly when dynamic items were used and had special characters
 - #384 - add localization to `bootstrap-select`

### New features
 - #461 - add field `url_param` to style `entryRecord` - The `url_param` field specifies the name of the URL parameter that will be extracted from the URL. This parameter is utilized to filter the form based on the `record_id` and return a single entry. When the specified URL parameter is present in the URL, its value is used as the `record_id` to fetch the corresponding entry from the database. This allows for dynamic filtering of the form entries based on the value provided in the URL.
 - #461 - add field `scope` to styles `entryRecord`, `entryList` and `loop`. The 'scope' field serves as a prefix for variable naming within the context of the style. If set, it is appended to the beginning of variable names, allowing for better organization and distinction of variables within the style. For example, if the 'scope' is set to "item", variables within the style will be prefixed with "item_", such as "item_title", "item_description", etc. Using a scope helps to avoid naming conflicts and provides clarity in variable usage within the style.
 - #461 - add as global variables all parameters that comes form the URL. The parameters variable name is with prefix and suffix `__`. Example for URL: `/nested/[i:main_id]/[i:sub_id]` will generate global parameters: `__main_id__` and `__sub_id__`
 - #460 - add new style `htmlTag` which supports HTML elements: `figure`, `figcaption`, `ul`, `ol`, `li`, `table`, `tr`, `td`, `th`, `dd`, `dl`
 - new `installation` instructions in README.md and new install.sh script

# v6.10.0
### New features
 - #456 add style `dataContainer` - all prepared data in that style is propagated to all children 

### Bugfix
 - #457 - do not overwrite `device_token` when tested with preview app

# v6.9.4
### Bugfix
 - properly `interpolate` variables which has value `0`, `false` or `''`

# v6.9.3
### New features
 - in `debug` mode print the `global` values in console.log
 - improve `interpolation` when a variable is used between 4 brackets it will return 2 brackets with the value. In this case it could be pulled form global variables one more time. Example: `{{my_var}}` returns `my value` while `{{{{my_var}}}}` will return `{{my value}}`

# v6.9.2
### New features
 - add internal field `json_mapper` in style  `textarea`. When false, no mapper is loaded
 - add `get_plugin_db_version` in `BaseHooks` and now load the information from the plugin instead of SelfHelp

# v6.9.1
### New features
 - add `.docx` files for installation guides

### Bugfix
 - properly load `hooks` in cronjobs
 

# v6.9.0
### New features
 - set field type for field `count` in style `progressBar` to `text`. This way the field can be dynamically loaded with interpolation. It still should be a number otherwise it is assigned to `0`

# v6.8.0
### New features
 - when queuing jobs from actions for `INTERNAL_FORM`, send the record_id of the newly inserted record
 - add new style `checkbox`, deprecate  the `checkbox` type in style `input`
 - add better `help` text to all fields `redirect_at_end`
 - remove `toggle_switch` field from style `input` after creation of ne style `checkbox`. Now the new style contains the field `toggle_switch`
 - add `map_fields` in `data_config` when a `JSON` is returned.
 - add fields `color_background`, `color_border` and `color_text` in style `div`. They can be used to set the color for the div and its children. The fields can be set dynamically with `interpolation` input. Ex.: {{var_name}}
 - add field `load_as_table` in style `entryList` - If enabled, the children are loaded inside a table.
 - show `entry_record` in the debug
 - add parent data from `entryLists` and `loop` when used in nested situations. It is added with prefix `p_`. Check the values with debug in the console.
 - add `confirmation_title`, `label_cancel`, `label_continue`, `label_message`, `url_cancel` fields for styles `formUserInputLog` and `formUserInputRecord`

### Bugfix
 - #379 - properly escape the naming pattern
 - #381 - fix the extra space in all `textarea` inputs
 - #378 - update help text for field `url` in styles: `link` and `button`
 - #383 - delete `reminder` only the data trigger is `finished` and not `started`
 - `card` - properly use `keyword` in field `url_edit`
 - `redirect_at_end` url for forms work properly based on #keywords
 - `ui-preferences` - improve the check for settings
 - deleting `entry` with `DELETE_RECORD_ID` is possible only if the entry belongs to the user, or the `form`'s property `own_entries_only` is disabled
 

# v6.7.0
### New features
 - add `toggle_switch` field to style `input`, when enabled and the type is checkbox, then the input will be loaded as toggle switch

# v6.6.1
### New features
 - add in `data_config` new return type - `JSON`. It returns all the data as one array parsed as `JSON`. The variable is stored as Type.table. For example: INTERNAL table `test`, the data can be piped with  {{INTERNAL.test}}

# v6.6.0
### New features
 - `data_config` - `all_fields` is enabled by default and it is set to `true`
 - add `live_search` to `tables` and `fields` in the `data config builder`
 - remove `actionConfig`, it was deprecated and replaced by `jobConfig`
 - remove field `jquery_builder_json`
 - add field `meta` in `sections_fields_translation` which is used for meta building custom fields that need more data
 - #369 - Add extra mapping for JSON fields
    -  add [jstree](https://github.com/vakata/jstree) library
 - field's tooltip is shown on `click` not `hover` anymore

 ### Bugfix
  - dropdown select - wrap long options

# v6.5.2
### Bugfix
 - properly set default language on a new user 
 - `REDIRECT_ON_LOGIN` do not redirect if the last keyword was starting with `ajax_`

# v6.5.1
### New features
 - #368 - when `debug` is enabled in `console.log` is printed the field object and what data is retrieved. 

# v6.5.0
### New features
 - move data config fetch in `BaseModel` from `StyleModel` 
 - #362 - add option for `Last Login`, where we can use `never` or we can use date as `__current_date__` where it is replaced by the current date or `__current_date__@-5 days` where it takes the date for 5 days ago. It only can be used with days + and - days after `@`
 - #331 - add fields `min` and `max` for characters size in style `textarea`
 - #331 - add fields `min` and `max` for characters size in style `input`
 - #330 - check the user locale and if the locale exists it is loaded as default for request
 - #330 - check the user locale and if the locale exists it is loaded as default for request (for mobile)
 - add get all fields function in the basic `StyleView`
 - add global variable `SELECTED_RECORD_ID`
 - !16 - add `impersonate` functionality (only for `TPF` user)

### Bugfix
 - #364 - fix settings for notifications in SelfHelp mobile app

# v6.4.9
### Bugfix
 - `showUserInput` - properly show the label of the field
 - `select` - properly display items for mobile
 - massively improve loading large amount of data in `admin/data` view and remove the limit to `10000` rows

# v6.4.8
### Bugfix 
  - fix in `formActions` proper selection for `Schedule type`

### New features
  - merge `db version` and `git version` in one row for `Impressum`

# v6.4.7
 - add slashes to json strings when loaded from form actions

# v6.4.6
 - enable `log_bin_trust_function_creators` during installation

# v6.4.5
### Bugfix
 - fix giving permissions to a new user on SelfHelp installation for MySQL8
 - adjust old SQL scripts containing groups to be `groups` in order to work with MySQL8

# v6.4.4
### Bugfix
 - updating external row data is for the current user only
 - insert external row or update external row return the row id on success
 - fix notification body when the action is sent


# v6.4.3
### Bugfix
 - #363 - fix callback requests and data export requests

# v6.4.2
### Bugfix
 - fix upload static data file handling and error handling
 - fix default user for automated tasks' executions

# v6.4.1
### Bugfix
 - properly load edit and delete mode for entry in mobile app

# v6.4.0
### New features
 - add user types to the user. All existing users will be set of type `user`
 - update the Group management description
 - create class `Selfhelp` that initialize the application.
 - add column `id_users` in table `uploadRows`. Adjust all upload table functionality to use the user from this column
 - add extra filtering on `EXTERNAL_FORMS` via keywords: `LAST_HOUR, LAST_DAY, LAST_WEEK, LAST_MONTH, LAST_YEAR`
 - add option to wrap internal `output_alerts` in container
 - add transaction log when a user is deleted
 - style `form` add internal confirmation data 

### Bugfix
 -  adjust `entryRecord` to load children like `entryList` and now it properly load values of records in edit mode
 - #358 - improve the time needed to check if multiple people are editing the same page
 - bring back secured cookies with same site: Lax

# v6.3.1
### Bugfix
 - fix an error when checking how many users are working on the same page

# v6.3.0
### New features
 - dynamically load the schema for the `jobConfig`
 - adjust scheduling `jobs` to be expandable and used by `plugins`
 - modify column `config` to be `longtext` in table `tasks`
 - catch `checkbox_value` if sent for a `input` from type `checkbox`
 - add `fieldType` `password`
 - move the alert for saving CMS fields on the properties column
 - improve the drag and drop of elements in the CMS page
 - add new field type `panel`. In this field we can add extra elements in customization mode
 - #353 - adding transactions info to scheduled job id page
 - #352 - filtering actions on calendar view
 - #350 - add table `libraries`. The data in the table is loaded in the style `version` to visualize which libraries are used.
 - move all `globals` from the main CMS menu to the pages on the left side on a separate holder
 - add global page with `security questions`
 - add `anonymous users` option
 - add `anonymous users` option to reset password if the security questions' answers match
 - add `mobile_redirect_url` in the session that is sent to apps if needed

### Bugfix
- bugfix the live search in the dropdown for selecting groups for job actions from type `add_group` or `remove_group`;
- now `condition_on_execute` is properly used for jobs form type `tasks`
- add margin to the home button on missing page
- #357 - is_multiple in select does not save data properly.

# v6.2.0
### New features
 - make function `calc_dynamic_values` protected in `StyleModel`
 - add class `selfHelp-locale-language_code` example: `selfHelp-locale-de-CH` in the style
 - in `admin/data` hide all columns starting with "_"
 - track activity for admin pages and show notifications when multiple people work on the same page

###  Bugfix
 - save external data on update properly add new columns if they do not exists
 - fix the size of the `markdown` fields in a style in the CMS
 - #356 - fix condition check from cronjob

# v6.1.6
###  Bugfix
 - adding input fields as children in style `validate` are saved in the DB as user input data

# v6.1.5
###  New features
 - add `__keyword__`, `__platform__`, `__language__` to the global variables and they can be loaded with `{{}}`, ex `{{__keyword__}}` for the `data_config`

# v6.1.4
###  New features
 - add `__keyword__`, `__platform__`, `__language__` to the global variables and they can be loaded with `{{}}`, ex `{{__keyword__}}`

# v6.1.3
###  New features
 - `reminders` in `Jobs` inherit `on_execute_condition` from the `notification`;

# v6.1.2
### Bugfix
 - fix the bug when dynamic data overwrite the variable with the retrieved value in the form action and later the variable is gone for further caught actions.

# v6.1.1
###  New features
 - add extra logging when time is calculated for scheduling actions 

# v6.1.0
###  New features
 - add user_id to the jobs when an email is sent from the system
 - add `View calendar` to `scheduled_jobs` where all scheduled jobs can be shown in a calendar for a user
 - add button `View Action` on scheduled job view, if the job was scheduled from an action. The button leads to the action that scheduled the job
 - in style `register` - now for group we can select multiple groups which will be assigned to the user
 - separate `groups` in `groups` and `db_roles`. The groups can give access to `experimental` pages and can be used in conditions. DB roles are used to give privileges and are used for management tool.
 - `conditions` are based now only on `groups` from type `group`. The DB roles groups cannot be used in conditions and they cannot be automatically add or removed from an user.
 - #348 - In user profile there are 2 new fields `Do not send emails` and `Do not send push notifications`. When they are enabled the user will not receive the selected type of messaging

### Bugfix
 - #347 - fix the tabs loading
 - #346 - fix that the condition is not refreshed when the form is submitted and the condition is in the form

# v6.0.0
###  New features
 - rework module `Form Actions`. If you scheduled form actions in the past please contact support
  - old actions should be manually checked after the update. They will be in table `old_formActions`. The related tables should be checked `formActions_groups` and `formActionsReminders` and once the migration is done these tables can be deleted
 - update `jsoneditor.min.js` from `2.6.1` to `2.9.1`
 - better labeling and colors for `data_config` and `condition` buttons based on if a configuration is set or not
 - add new internal style `jobConfig`
 - refactor user input data to be with types: `internal`, `external` instead of `dynamic`, `static`

###  Bugfix
 - properly load form reminder in `action` with `reminders`

### Plugins
 - <code>`fitrockr`</code> plugin should be updated to v1.0.4

# v5.11.3
### Security Update
 - make cookies secure and samesite = strict

# v5.11.2
###  Bugfix
 - add `cache` for loading user_input forms

# v5.11.1
###  New features
 - add `_index` in `entryList` which keep the index of the array elements

# v5.11.0
### Security Update
 - adjust csp_rules to include `unsafe-inline` instead of `unsafe-eval`. Update jQueryBuilder with this [version](https://github.com/lol768/jQuery-QueryBuilder)

###  New features
 - add db function `drop_table_column`
 - add db function `add_foreign_key`
 - add db function `drop_foreign_key`
 - add field `internal` to styles: `formUserInput`, `formUserInputLog` and `formUserInputRecord`. If internal is enabled the form data is not shown and can be used only internally.
 - #342 add an option to set a default value for `gender` and `name`(user_name) in style `validation`. If the default value is set the fields will be hidden.
 - #343 add a field `email_activate_email_address` in `Email Templates`. If the field is set, it will be used as an email from where is sent the message and where it can be replied.
 - #344 add fields in `Email Templates` for sending emails when a profile is deleted. If the fields are filled the email will be sent to the user. If the field `email_delete_profile_email_address_notification_copy` is set, another email will be sent to this address. This functionality is used to notify admin users that user in the system deleted their profile.

### Bugfix
 - `select` when `required` now properly check if it is filled
 - style `showUserInput` show `timestamp` instead of `record_id`
 - properly assign the value for `field_not_found` for custom fields in `data_config`;

# v5.10.1
###  New features
 - add a method for executing parent methods in `hooks`
 - add `help` tooltip loading for style `descriptionTime` 

### Bugfix
 - show correctly when one user is selected in `user data`
 - fix `i` tooltip placement on top and its loading

# v5.10.0
### Bugfix
 - fix errors when sending validation email (php8)
 - fix add children to style `validate` using new UI;
 - do not load `globals` and `modules` pages in the mobile app
 - fix `css` upload files in the assets when there are no `css` files

###  New features
 - add backend changes for mobile preview in WEB
 - add `custom_css` page where a raw `css` can be added
 - for `backend` pages hide the middle-ui

# v5.9.0
### Bugfix
 - properly check if form for use_preferences exists on a new setup

###  New features
 - add field `redirect` to style `validate`. If a page is selected in the validate style, the user will be logged in and redirected to that page after a successful validation of the user account
 - add option to clear selected value in `select` input

# v5.8.0
### Bugfix
 - Properly order a static table data

# v5.7.0
### Bugfix
 - Show field `valid` for notifications scheduled from action for form. The filed is used for notifications that have reminders attached to them.

###  New features
 - Add an option to group assets in folders

# v5.6.1
###  New features
 - add return option `all_as_array` in the `data_config_builder`. This will be used for easy graph data loading

# v5.6.0

- change the type of field `filter` from `text` to `code`
- adjust dynamic store procedures to work better with `filters`

# v5.5.0
###  Bugfix
 - fix `source` field for images to be copied form the display values (after changing the field type to display none)

# v5.4.1
###  Bugfix
 - proper loading New UI buttons for navigation section children

# v5.4.0
###  Bugfix
 - set `admin-link` to be a `backend` page
 - fix remove `entry_list` from page or another section

 ###  New features
 - add `confirmation_title`, `label_cancel`, `label_continue`, `label_message` fields for style `button`
 - add style `loop` to core Selfhelp
 - add styles: `table`, `tableRow`, `tableCell`;

# v5.3.0 - PHP 8 Support
###  New features
 - Check if a JSON value is dynamically set with {{}} and if it is accept it
 - All dynamic variables can be accessed with {{var_name}} where the var_name is the name of the variable
 - Fix the `entry_list` style for the new UI
 - add field `all_fields` in `data_config`. Now if this is true it loads all fields as variables which can be accessed with {{var_name}} where var_name is the name of the field/column
 - add page `translations` where the users can define global translation keys and use the key to load the proper translation based on the selected language. A key is accessed by {{key_name}}, and this will be replaced with the value for the selected language
 - separate CMS from website, now the CMS can be accessed at `/admin/cms` when manually added
 - move page `email` to page `globals` and convert the page to `backend` page
 - clear user data now clear the static data for the user too
 - **BREAKING** - now when we retrieve all data from data config it return a coma separated string instead of "['ex1','ex2','ex3']"
 - add an option to show php_info. If the global `SHOW_PHP_INFO` is set to `true` in `globals_untracked.php`
 
 ###  Bugfix
 - update flatpickr to v4.6.13, now time values can be cleared

# v5.2.4
###  Bugfix
 - bring back extendedPDO for nested transactions

# v5.2.3
###  Bugfix
 - Load properly groups in `actions`

# v5.2.2
###  Bugfix
 - In `conditionBuilder` a field can have empty string (`''`) as value in comparison

# v5.2.1
###  New features
 - #333 - show `avatar` image in profile id a form `avatar` exists and the user selected an avatar picture

# v5.2.0
###  New features
 - delete reminders for form actions when the correct form is filled
 - add `email_activate_subject` and `email_reminder_subject` fields for configuration when sending emails
 - add an option to attach files when schedule a mail action for forms
 - add language check `condition`
 - add an option for multiple selection of jobs in `scheduledJobs` and then `execute` them or `delete` them
 - for `formActions` list on right click open edit or view action in a new tab
 - add `searchBuilder` for `formActions`;
 - add `searchBuilder` for `scheduledJobs`;
 - add `searchBuilder` for `users`;
 - add header position for page edit in the old UI. Fix page editing in old UI to remove pages from menu
 - saving form with `ajax` enabled will refresh the inputs based on the values 
 - #332 - add language class based on the locale to all `styles` with `css` property

# v5.1.5
### Bugfix
 - Fix form children loading when is in CMS and when is on normal page
 - `cronjob` - the cronjob should be changed to enable php cli to use apc module: example (`* * * * * php --define apc.enable_cli=1  /home/project/server/cronjobs/ScheduledJobsQueue.php`)

# v5.1.4
### Bugfix
 - Overwrite time when scheduling action from form input

# v5.1.3
### Bugfix
 - Fix clearing cache by type

# v5.1.2
### Bugfix
 - Fix style `conditionFailed` not showing in new UI edit mode
 - Fix mobile language load

 ###  New features
  - send the default language id to the mobile app
  - reset `cache` on CMS preferences update
  - cache style_name when searched by id and cache if the style can have children

# v5.1.1
 ### Bugfix
 - Fix login service

# v5.1.0
 ###  New features
  - `hooks` - now it is possible to have multiple hooks for the same `method`

 ### Bugfix
  - Fix `tabs` loading. Now correctly load the first tab if none is selected. 
  - Fix `simpleMDE` text-area line selection on click.
  - Fix `help` MDE parse
  - #326 - Fix markdown parse for fields `markdown-inline`.

# v5.0.0

### BREAKING CHANGES
 - after updating an older version to 5.0.0 please check the impressum and if needed install the required plugins
 - in `globals_untracked.php` change `define('LANGUAGE', 'de-CH'); // German` to `define('LANGUAGE', 2); // German`
 - add in the apache config: 

 `<Directory "${PROJECT_PATH}/server/plugins">    
    <Files ~ "\.json$">
        Require all granted
    </Files>    
</Directory>`

### New Features
 - #321 - improve installation script
 - #317 - add field `condition` for all styles. Add also `debug`.
 - move field `platform` to be checked in the conditions
 - gulp files are refreshed every time when a new version is uploaded
 - add option for `section_name` change
 - add option for `keyword` change
 - add option for `page_access_type` change
 - add option for page `is_headless` change
 - add markdown editor for fields from type `markdown`
 - add `cache` - require module `php-apcu` (`sudo apt install php7.2-apcu`)
 - add `hooks` - require module `php-uopz` (`sudo apt install php7.2-uopz`)
    - add `hook_on_function_execute` which can be added on function enter.  
    - add `hook_overwrite_return` which can overwrite the return value. 

### Bugfix 
 - fix json condition builder for `in_one_of` type used with other condition
 - autocomplete is not read only anymore and can be deleted
 - improve the loading of UserInput by reducing the queries number
 - a style `link` can have empty `label`
 - `git tag` fix - set ownership to www-data (example `sudo chown -R www-data:www-data /home/www/selfhelp_v5_0_0/`)

### Internal
 - rework the `entryList` and `entryRecord` styles and how they work
 - add new internal style `conditionBuilder`
 - add new internal style `dataConfigBuilder`
 - add new internal style `actionConfigBuilder`
 - add new internal style `qualtricsSurveyConfigBuilder`

### Changes
 - deprecate style `trigger`. From now on, the new plugins autoload based on their name
 - deprecate style `conditionFailed`. Now all styles have conditions.
 - move style `mermaidForm`to a separate plugin
 - move style `book`to a separate plugin
 - move styles `graph`, `graphBar`, `graphLegend`, `graphPie`, `graphsSankey` to a separate plugin `plotly-graphs`

# v4.9.6
### New Features
 - style `qualtricsSurvey` can accept url parameters in the same way a normal Qualtrics survey can do. Ex: `url?code=test&session=1`;

# v4.9.5
### Bugfix
 - BMZ calculations add default trace name for the user

# v4.9.4
### Bugfix
 - fix cronjob `ScheduledJobsQueue` after the condition change

# v4.9.3
### Bugfix
 - load all children of the `conditionalContainer` in the CMS

### New Features
 - add page keyword comparison in conditional container

# v4.9.2
### Bugfix
 - fix `conditionalContainer` computation for entry records

# v4.9.1
### Bugfix
 - style `conditionalContainer` compute information about its children only if the condition is fulfilled. Otherwise only load children if any of them are `conditonFailed` style.

# v4.9.0
- improve the performance of the functions and procedures which are used to show the user data (dynamic and static);

# v4.8.4 

### Bugfix
 - #307 - When the language is changed it is saved for the user in DB and when the user login somewhere else it will automatically load the selected language

# v4.8.3

### New Features
 - An activation email can be send from CMS/admin. Go to users then select the user that you should receive an activation link and click button `Send Activation Email`;

# v4.8.2

### Bugfix
 - when scheduling `task` based on `QualtricsAction` or `FormAction` for target groups, it does not schedule the task for the person who triggered the action unless the person is in the targeted group
 - add scroll to `showUserInput` table

# v4.8.1

### New Features
 - add variable `custom_time` to the list with variables that can be overwritten in `QaltricsAction` and `FormAction`;

# v4.8.0
 - style `book` check required fields only for the current page and already passed pages when save the values
 - add `ajax_set_user_language` page permissions to admin, subject and therapist group, otherwise these groups has less rights than any newly created group 

# v4.7.2
 - add `user_name` to the user list and selected user view

# v4.7.1
 - Add variable pairs configuration for Qualtrics to overwrite data information
 - Add variable pairs configuration for Forms to overwrite data information

# v4.7.0
 - Bugfix: add ajax call as open page for changing the language

# v4.6.6
 - Bugfix: properly change `@user_name` to the real user name when we send notifications

# v4.6.5
 - Bugfix: Lobby chat group can be renamed
 - Bugfix: Show user info on selected user

# v4.6.4
 - Added embedded data `code` for qualtrics surveys from type `follow-up`. The variable is needed fot anonymous types of surveys.

# v4.6.3
 - get router params for styles `FormUserInputLog` and `FormUserInputLog` even if they are in conditional container.
 - fix mobile loading formField values for entry records

# v4.6.2
 - `@user_code` is replaced with the real user code in the body of the scheduled notifications or emails by Qualtrics Callback

# v4.6.1
 - keep user_name or email in the session. Execute the query only once.
 - bug fix: when input is used in `refContainer` and then in `formUserInputRecord` now properly load if there are entered values

# v4.6.0
 - fix `etryRecord` load. Form id now is successfully extracted from the parameter and remove the dynamic, static suffix
 - add field `filter` to styles `entryRecord` and `entryList`;
 - add field `css_mobile` to all styles that have fields `css`
 - add field `children` to style `link`. Now it can be used to define custom clickable objects.
 - improve performance for selfhelp mobile calls for guest users

# v4.5.0
 - #305 - Add all ajax requests to the page ACL. If you need an ajax request for style `graph` a page with ajax call url should be created.

# v4.4.4
 - disable graphs Ajax calls 

# v4.4.3
 - bug fix wrong reminder scheduling for surveys and forms

# v4.4.2
 - bug fix search style url loading when there is no BASE_PATH

# v4.4.1
 - bugfixing slow user_code loading
 - bugfix message board error
 - bugfix cronjob sending mails 

# v4.4.0
 - Fix style `conditionFailed` loading for mobile apps
 - Adjust `entry` styles to use static data for visualizing


# v4.3.0

### New Features
 - #302 - add a sub styles `formUserInputLog` where `is_log` is `true` and add a sub style `formUserInputRecord` where `is_log` is always `false`
 - #299 - add JSON Editor.
    - add shcema for `dataConfig`
    - add schema for `json-logic`
 - #295 - add `moduleFormsActions`. It is similar to Qualtrics actions. Now we can attach notifications, reminders and tasks to form when is loaded(started) or when is finished(submitted).
 - #301 - add for fields `data_config` a UI builder for easier JSON generation 
 - #300 - add UI builder for `conditionalContainer`. Add fields `jquery_builder_json` and `data_config` in style `conditionalContainer`.
 - `conditionContainer` can compare dates to the current time
 - static data (Qualtrics data) can be seen in the data panel (Admin->Data)
 - #303 - add new style `conditionFailed`. It should be used as a child in style `conditionalContainer`. It is a holder for other styles and it is loaded only if the condition in the `conditionalContainer` is not met.
 - now the user code could be accessed by `@user_code`. This string is automatically replaced with the user code. It is used in the same way that `@user` replace the user name.
 - add Qualtric Survey config JSON builder
 - add action (Qualtrics and Form) config builder
 - add condition check to scheduled mails from Qualtrics and Form
 - add condition check to scheduled taks from Qualtrics and Form
 - add field `exec_time` in table `user_activity` and record the time needed from the server to execute the request

### Bugfix
 - in style `book`, `next` button is hidden when there are no more pages and `back` is hidden when it is the first page

# v4.2.0

### New Features
 - add a new style `book`. It holds children that are displayed as pages based on [turn.js](http://www.turnjs.com)
 - add a new style `refContainer`. It wraps styles and make them available on multiple places in selfhelp.
 - add field `locked_after_submit` in style `input`. If selected and if the field is used in a form that is not `is_log`, once the value is set, the field will not be able to be edited anymore.
 - add field `locked_after_submit` in style `radio`. If selected and if the field is used in a form that is not `is_log`, once the value is set, the field will not be able to be edited anymore.
 - add field `locked_after_submit` in style `select`. If selected and if the field is used in a form that is not `is_log`, once the value is set, the field will not be able to be edited anymore.
 - add field `locked_after_submit` in style `slider`. If selected and if the field is used in a form that is not `is_log`, once the value is set, the field will not be able to be edited anymore.
 - add field `locked_after_submit` in style `textarea`. If selected and if the field is used in a form that is not `is_log`, once the value is set, the field will not be able to be edited anymore.
 - add `groupTarget` for Qualtrics actions from type `task`. If a target group/s is selected all the users in that group will receive the task.

### Bugfix
 - in style `radio` the field `is_required` is proeprly checked

# v4.1.2

### New Features
 - add an option to set default date and time for the `input` style. If in value is typed `now`, it will load the current datetime.
 - rename the default label for the leading record for `showUserInput` from `Date` to `Record Id`.

# v4.1.1

### Bugfix
 - fix insert script for `update_v3.10.0_v4.0.0.sql`

# v4.1.0

### New Features
 - add an option for a menu icon for the website
 - add `pageAccessTypes`; It separates pages to mobile, web or mobile_and_web
 - add style `entryList`; The style visualize entries from a formUserInput used as admin tool for inserting entries.
 - add style `entryRecord`; The style visualize selected entry. It needs a `page` with advanced settings and path containing `record_id`. Example: `/courseViewAdvanced/[i:record_id]?`
 - add style `calendar`; The style is only for mobile and it shows the calendar in the app.
 - add new method `output_content_entry` and `output_content_mobile_entry` with param the entry value. Then the style can be used to visualize the value as an entry. The value of these styles can be dynamically loaded as entry if the form name is set in the value field with the `$` sign (ex. if we have a form with inpiut name `firstName`, in order to visualize that input, we should use `$firstName`). The styles which have this new method are:
    - `markdown`
    - `heading`
    - `image`
    - `div`
    - `button`
    - `conditionalContainer`
    - `form`
    - `formUserInput`
    - `input`
    - `container`
    - `markdownInline`
    - `card`
    - `plaintext`
    - `alert`
    - `link`
    - `rawtext`
    - `textarea`
 - load all custom css files in the mobile app
 - set locale from mobile calls
 - add field `own_entries_only` in style `formUserInput`. 
 - add field `platform` in style `conditionalContainer`. The style can filter calls from mobile, web or both.

### Changes
 - `formUserInput` can be added to a page with path containing `record_id`. Example: `/courseViewAdvanced/[i:record_id]?`. When the id is loaded the entry will be in edit mode. Also an option for delete will apear.
 - add `icon` to style `tab`.
 - `form` without label does not load the button anymore
 - add field `email_address` to style `formUserInput`. Use `@email_user` to retrieve automatically the user email. Emails are separated by the MAIL_SEPARATOR. It is `;`. 

# v4.0.3

### Bugfix
 - show the number of the messages over the users in the chat and order the users by the number of the new messages

# v4.0.2

### Bugfix
 - fix new line in field used in JSON logic in `conditionalContainer`

# v4.0.1

### Bugfix
 - fix sending attachments for emails

# v4.0.0

### Bugfix
 - Resend a verification email on already invited users
 - Fix show datetime calendar when click on button for style input type date
 - Add basePath to mobile request; if there is no last_user_page in router it gave an error -  now i check if is set before used

### Changes

 - Refactor `mailModule` into `scheduledJobsModule`
    - add `Tasks` to the `scheduledJobs`
        - `add_group` task
        - `remove_group` task
    - add `Notifications` to the `scheduledJobs`        
    - add `Emails` to the `scheduledJobs`
 - Add conditions to the jobs, which are checked before execution and only if it is fulfilled it is executed
 - Add `timestamp` filed to table `uploadRows`
 - Add field `use_as_container` to style `qualtricsSurvey`
 - Add field `children` to style `qualtricsSurvey`
 - Add field `restart_on_refresh` to style `qualtricsSurvey`
 - Add field `reedirect_at_end` to style `qualtricsSurvey`
 - Add an option to schedule notifications after time period on specific time

### New Features

 - Add an option for mobile calls. If the `POST` request contains parameter `mobile` which is `true`, then the request return JSON object
 - Adjust all styles to be able to return JSON structure when a mobile call is made 
 - Add `device_id` and `device_token` to table `users`. It is used for sending notifications to the user
 - Add PHP-FCM library
 - Expand style qualtricsSurvey; add schedule times and once per user or once per schedule options
 - Add style `MessageBoard`
 - Add image select to select style
 - Add taggedElement to qualtrics_templates for the iframe_resizer; improve checking actions for  qualtrics survey_repsonse and now make maximum one request to the survey data and only if it is needed

# v3.10.2

### Changes
 - Style `input` type `date` and `datetime`, the calendar now is without week numbers and the week starts on Monday instead of Sunday.

# v3.10.1

### New Features
 - Add property `filter` in data_config. It improves the customization of all styles that has field `data_config`; Issue: #293;

# v3.10.0.1
### Bugfix
 - fix new line in field used in JSON logic in `conditionalContainer` (this version was created for workwell project, the bug was fixed in v4.0.2)

# v3.10.0

### New Features
 - Synchronize single action/survey in Qualtrics; Issue: #292;


# v3.9.2

### Changes
 - Add new global `REDIRECT_ON_LOGIN` In `globals_untracked.php`. When it is set to `false` the user is always redirected to home otherwise it is redirected to the last page.

# v3.9.1

### Bugfix
 - In style `conditionalContainer` get the last input value instead of the
   first if multiple values are available for one form field (e.g. with
   `is_log` enabled).

---------
# v3.9.0

### Changes
 - For now, disable the field `ajax` from style `formUserInput` as it does not
   work with anchors.

### New Features
 - Allow to jump to tabs by using the location hash (!46). Such an anchored tab
   will be activated.
 - Allow to disable style fields in the DB. This will only disable the display
   and should be used with care because it will be difficult to change a style
   field once it is disabled.

---------
# v3.8.0

### Changes
 - In order reduce the ACL DB connections, the ACL of the current user is cached in the ACL service (!41).
 - Handle the style field css like any other field (!45, #290).
 - Reduce DB requests by caching page information fetched from the DB.

### New Features
 - Added a utility script to generate the boilerplate code for a new style.

---------
# v3.7.0

### Changes
 - Add field format to style `input`. It is used for all date, time and datetime formats. [Info](https://selfhelp.psy.unibe.ch/demo/style/471)

---------
# v3.6.1

### Bugfix
 - Bad Scaling of UserInput Service (#284, !37).
 - Catch Argument Count Error in conditionalContainer (!36).

### Changes
 - Redesign of the Navigation bar to reduce DB requests (!38).

---------
# v3.6.0

### Bugfix
 - Export section now corectly exports CSS values.

### Changes
 - Inputs with types: date, datetime and time now are based on [flatpickr](https://flatpickr.js.org)

---------
# v3.5.0

### Bugfix
 - Issue:#288; Move time check in the global sanitize; in the future it should be adjusted to the new gulp version and array structure
 - Issue: #286; Export sections containg fields without content.

### New Features
 - Cretae Plugin functionality for Selfhelp. All installed plugins can be seen in `impressum` 
 - Add `triggerStyle`. It is used in order to call a `plugin` when a criteria is fulfilled.

---------
# v3.4.1

### Bugfix
 - Conditional container fix for null values (This fix was not applied in v3.4.0).

---------
# v3.4.0

### New Features
 - Issue: #240; Add export section functionality. A JSON file is generated for the sections and its children.
 - Issue: #240; Add import section functionality. A JSON file can be imported and then a section is generated. It can be found in unused sections. 

---------
# v3.3.0

### New Features
 - Issue: #203; Delete all unassigned sections and their children
 - Issue: #238; Improve security server configuration
 - Issue: #277; Add option to send data to the user in style `formUserInput`

### Changes
 - Change ACL from view to procedure; add chatTherapist and chatSubject pages to moduleChat
 - Issue: #283; Redesign of the data export page. Now the ueser and the forms are in adropdown list and they should be selected.
 - Redesign chat, now it works with groups and not with chat rooms. All existing chat rooms were converted to groups
    - A therapist should have the chatTherapist permision
    - A subject should habe chatSubject permision
    - All groups which has chats and the user is in them are loaded as tabs
    - All messages are sent to the group, if there are multiple therapist in the group all of them will recieve the message
    - All old chat rooms are created as groups and users are assigned to them
    - The therapist should be in the same groups with the subject in order to send message to him/her
    - All groups that had access to contact now have access to `chatSubject`
    - Remove pages: 'contact', 'chatAdminDelete', 'chatAdminInsert', 'chatAdminSelect', 'chatAdminUpdate'
    - All notification mails are send with the new mail module and they can be seen in the list
    - Subject group can be renamed in the chat style.
 - Issue: #201; Add style version that visualize the database version and the application version [Link](https://selfhelp.psy.unibe.ch/demo/style/806#section-806)
 - Issue: #196; add new link `#last_user_page` for buttons and links; It links to the last unique visited page `#last_user_page`
 - Issue: #199 ; remove `user_name` form the MySQL proceudure;

### Bugfix
 - Issue: #285 When an users is deleted all scheduled emails for that users are deleted too.
 - Issue: #282 Faster loading on page users
 - Issue: #281 Add config for rendering singleLineBreaks for SimpleMDE. Noe the preview in the markdown editor will show correctly new lines

---------
# v3.2.0

### New Features
 - In `QualtricsModule` - Add on option for annonymous survey.
 - `For group(s)` in `Qualtrics Action` is not mandatory anymore.
 - Add new field `data_config` in style `graph`. [More information](https://selfhelp.psy.unibe.ch/demo/style/631)
 - Add new field `data_config` in style `markdown`. [More information](https://selfhelp.psy.unibe.ch/demo/style/454)
 - Add `PDF Export` checkbox in style `container`. [More information](https://selfhelp.psy.unibe.ch/demo/style/447)
 - Add new style `search`. It gets the typed paramter and append it to the url
 - Add field `config` in `Qualtrics Surveys`. [More information](https://selfhelp.psy.unibe.ch/demo/style/802)
 - Add function `[BMZ] Evaluate motive` which can be assigned in `Qualtrics Action`. [More information](https://selfhelp.psy.unibe.ch/demo/cms_feature/799)

### Changes
 - When a user create new CMS page he/she recieves a full access to that page.

### Bugfix
 - fix the case where `ACL` does not show all possbile pages but just shows what the group has access.
 - `ACL` chekcs if the page is open access and if it is open access, we give select mode for the user even if there is no special ACL rule, issue #274.
 - Fix #239; The chat room's name can contain numbers, letters, - and _ characters.

---------
# v3.1.0

### New Features

 - Generate PDF files as output for spesific callback functions
    - It is used for `Workwell` project. A folder `workwell_cg_ap_4` should be created in folder `assets`. The new folder should have 777 rights
    - It is used for `Workwell` project. A folder `workwell_cg_ap_5` should be created in folder `assets`. The new folder should have 777 rights
    - It is used for `Workwell` project. A folder `workwell_eg_ap_4` should be created in folder `assets`. The new folder should have 777 rights
    - It is used for `Workwell` project. A folder `workwell_eg_ap_5` should be created in folder `assets`. The new folder should have 777 rights

---------
# v3.0.1

### Bugfix

 - Fix slow loading of `Groups` module

---------
# v3.0.0

### Changes

 - In style `register` add default `group` for new users
 - In style `register` add `open_registration` property. If it isselected, a new user can register without a code. A new one will be generarted for him/her automatically
 - Add export for datatables
 - In style `select` add a field `live_search`. It eneable text filtering. The style is based now on bootstrap-select.js

### New Features

 - Add page CMS preferences
 - Add user language selection
 - Create/edit/delete language
 - Add Module Mail
    - Mail queue that show all shceduled emails
    - Schedule email manually
    - Cronjob that check and send mails
- Add Module Qualtrics
    - Add projects
    - Add surveys
    - Add actions
    - Qualtrics synchronization
- Add transcations
- Add jQuery confirm dialog
- Add flatpicker - now time can be selected too
- Add new style `qualtricsSurvey`. It displays a Qualtroics Survey in iFrame. It uses iframeResizer.js
- Add `lookups` table
- Generate PDF files as output for spesific callback functions
    - It is used for `Workwell` project. A folder `workwell_evaluate_personal_strenghts` should be created in folder `assets`. The new folder should have 777 rights
    - It uses php-pdftk library
    - It requires pdftk installed on the server <https://www.pdflabs.com/tools/pdftk-the-pdf-toolkit/> Ubuntu 18.04 installation command: `sudo snap install pdftk` (if there are some issues a symbolic link maybe needed `sudo ln -s /snap/pdftk/current/usr/bin/pdftk /usr/bin/pdftk` )
- For Qualtrics synchronizations:
    - `php-dom` is needed: `sudo apt-get install php7.2-xml`
    - `php-curl` is needed: `sudo apt-get install php7.2-curl`

---------
# v2.0.6

### Bugfix

 - Fix style `filterToggle` to persist filter state after page reload (view
   only).
 - In filter styles, ignore invalid filter names instead of always returning
   false.


### Changes

 - In style `autocomplete` disable browser input autocomplete.
 - Change style `filterToggle` to an inline-block element.

### New Features

 - In style `input` provide an internal field to allow disabling browser input
   autocomplete.


---------
# v2.0.5

### Bugfix

 - Add support for igraphs and filters in IE11 and Edge.

### Changes

 - Use gulp-babel to transpile ES6 to ES5 (and thus enable support for IE11)


---------
# v2.0.4

### Bugfix

 - Fix problem when AJAX calls were denied for CMS preview page.
 - For graphs, only use dynamic data which is not marked as removed.

### Changes

 - Remove graph debug logs.
 - Add missing style field documentation.
 - Open style field description on hover and focus.

### New Features

 - Add field `single_user` to style `graphBar`.
 - Add field `single_user` to style `graphPie`.


---------
# v2.0.3

### Bugfix

 - Fix a problem with form names and the style `showUserInput` where deleting
   entries was not possible.

### New Features

 - Allow to order graphs by providing an array of value types
 - Allow to define a custom anchor in style `formUserInput` (#197)
 - Allow to define a custom anchor in style `showUserInput`


---------
# v2.0.2

### Bugfix

 - Fix a security issue

### Changes

 - Don't show login button if login Title name is empty
 - Order dynamic data fetched with AJAX call by user ID first


---------
# v2.0.1

### Bugfix

 - Fix resizing problem with style `graphSankey`


---------

# v2.0.0

### Bugfix

 - Fix ACL-checks on AJAX requests. It is now possible to use AJAX request in
   any style. The AJAX requests inherit the ACL of the page from which they are
   called.
 - Fix bug when multiple tab styles are used on the same page.

### Changes

 - Alter the table `user_input` to allow fields to be grouped by row with a
   record id instead of the timestamp.
 - Open AJAX requests for everyone by default.
 - Use new style `autocomplete` in `ChatAdminUpdate` component.


### New Features

 - New style `graph` (#254). This style allows to render all kind of graphs
   using the library [Plotly.js](https://plotly.com/javascript/). The data used
   to draw the graphs can either be
    - manually entered numbers
    - from an uploaded CSV file
    - from dynamic user input data
 - New style `graphBar` (#259). This style is based on style `graph` but
   provides a more convenient interface to render bar graphs than the rather
   complex style `graph`. However, it is lacking in terms of flexibility.
 - New style `graphPie` (#258). This style is based on style `graph` but
   provides a more convenient interface to render pie graphs than the rather
   complex style `graph`. However, it is lacking in terms of flexibility.
 - New style `graphSankey` (#253). This style is based on style `graph` but
   is specialised to render Sankey diagrams. This style offers more flexibility
   with respect to Sankey diagrams than the style `graph` is capable of
   offering.
 - New style `graphLegend` (#260). This style allows to render a static legend
   which can be used as a global legend for multiple graphs.
 - New styles `filterToggle` and `filterToggleGroup` (#257). These styles
   allow to filter graph data and store the active filters in the session.
 - New style `autocomple` (#256). This style allows to use AJAX calls in a
   convenient way to search for items in the database.
 - Extension of the `AssetComponent` to allow uploading CSV files which can
   then be used to render graphs (#255).
 - Add a symbol to the header of a collapsible card to indicate that the card
   is collapsible.


---------

# v1.3.5

### Bugfix

 - catch exception in `conditionalContainer` (#233)

### Changes

 - update to Bootstrap 4.4.1 to fix issues wit Internet Explorer (#230)


---------
# v1.3.4

### Bugfix

 - fix export data page (#228)

### Changes

 - add timestamp in front of the file name for the exported files


---------
# v1.3.3

### Changes

 - add `validation_code` to the user name in all chats


---------
# v1.3.2


### New Features

 - add conditional container based on user groups (#229)
    - `$` sign is used to define the group name - returns true/false
    - example: `{ "==" : [true,"$subject"] }`


---------
# v1.3.1

### Bugfix

 - interested user now can register (#223)

### New Features

 - any data view request is logged into user activity


---------
# v1.3.0

### Bugfix

 - delete content and delete title load properly in the modal form when you
   delete `showUserInput`'s entry

### Changes

 - `showUserInput` is a datatable now.

### New Features

 - `showUserInput` is a datatable now. By default all functionality is
   stripped. If you want to add configuration you have to use css classes in
   the `showUserInput` form
    - `dt-sortable` - make all column sortable
    - `dt-searching` - add the search field
    - `dt-bPaginate` - add the page grouping
    - `dt-bInfo` - add the info footer
    - `dt-order-0-asc`, `dt-order-1-desc` - order the desired column asc or desc
    - `dt-hide-0` - hide the desired column
 - data page added under admin tab. It visualize all user input data


---------
# v1.2.0

### Bugfix

 - Chat add user to room with multiple groups - duplicate view (#214)
 - fix new lines in chat messages

### Changes

 - Visualize all additional groups (different from admin, subject and
   therapist) which has access to the chat in the chat - similar to how chat
   rooms are visualized

### New Features

 - therapist can initialize communications with user in chat rooms and group tabs
 - add groups and chat group to the user list table for visualization
 - Add callback `set_group_for_user` which assign a group to existing user
   using the registration code (#224).
 - add chatRoom title
 - visualize chatGroup Name where the description was


---------
# v1.1.10

### Changes

 - create page - the page keyword can contain numbers, letters, - and _ characters (#215)
 - added update script which remove all spaces and dots from already existing page names 


---------
# v1.1.9

### New Features

 - Improved group ACL:
   - A group can now be customized with detailed rules per page.
   - When creating a new group a more coarse ACL selection can be used.
 - adding callback functionality
 - allow to assign a group to a verification code via a callback. This will
   then be used to assign the specified group to the user consuming the
   verification code


---------
# v1.1.8.3

### Changes

 - added new install.ch script
 - database initial do not contain views, functions and procedure. There is another sql script.
 - removed the privileges sql file. Not needed anymore. The new user has grant access all.


---------
# v1.1.7.2

### Changes

 - include interested users to the user overview table (#207)
 - update GULP to version 4.0.2

### Bugfix

 - do not redirect login when coming from an open page (#206)
 - fix a php error (pass the email address as param) (#208)
 - only render the page overview on actual pages
 - also allow child pages for open pages (#204)


---------
# v1.1.7

### Bugfix

 - In style `mermaidForm` adjust visible node size and size of the final `svg`
   to correct overlapping text (#189).
 - Fix the style `userProgerss` (#192).
 - Fix redirect after Login (#187).
 - Fix style `mermaidForm` id handling (#190).
 - Allow all types of characters in select and radio buttons (#193).
 - Fix styles `formUserInput` and `mermaidForm` to handle special characters as
   form name (#194).

### New Features

 - Add a back to the top button (#191).


----------
# v1.1.6

### Bugfix

 - Fix typos and misinformation in DB with respect to the fields on page `home`.

### Changes

 - Only store the last URL in the DB if the URL points to an experimenter page
   (#187).

### New Features

 - Allow to customize navigation buttons (#186).


------------
# v1.1.5

### Bugfix

 - Several fixes with the style `mermaidForm`:
   - Support all types of input styles as child elements (#185)
   - Allow all kind of characters as node content. One exception: `"` is
     automatically replaced with `'` (#182).
   - Fix a bug where multiple input fields used the same title (#183).

### New Features

 - The style `mermaidForm` uses the label of a child input field as a title of
   a mermaid node (#184).


------------
# v1.1.4

### Bugfix

 - Improve asset deletion handling and fixing a bug where filenames with umlaut
   could not be deleted (#180).

### Changes

 - Add an option `none` for all bootstrap style selections. This allows for
   more bootstrap classes which would be used instead of the default styles
   (#181).


------------
# v1.1.3

### Bugfix

 - Separate mermaid js file from the minified style js file to avoid breaking
   scripts on IE (#179).
 - Make users clickable on all pages of the user table (#178).
 - Fix a problem with the minified js file of the style `nestedList` (#176).
 - Fix a bug in the style `mermaidForm` where always the last label was shown as
   modal title instead of the label of the node that was clicked.


------------
# v1.1.2

### Bugfix

 - Fix umlaut problem with SMS service (#164).
 - Workaround for Safari bug with audio and video controls (#166).
 - Fix a problem when trying to add a user to a chatroom without having a user
   selected.
 - Only show contact icon when logged in.
 - Fix chat subject dropdown on small screens.

### Changes

 - Change CSP rule to allow images from `https://via.placeholder.com/`.
 - Update Bootstrap to version v4.3.1.
 - Distinguish between export and experiment activity.
 - Change the image syntax in markdown to allow more linking options.
 - Use PHPMailer for sending mails. A new service `mail` was created for this
   purpose.
 - Only grant select rights to experimenter group when creating a new page.
 - New user state and slightly changed user state handling. Note that this
   **requires updated DB privileges**.
 - Move the `email_reset` form from the email CMS to the style `resetPassword`
   which allows to provide more options on how the email is sent (html,
   subject).
 - Move the `email_notification` form from the email CMS to the style `chat`
   which allows to provide more options on how the email is sent (html,
   subject).
 - Changed the way how services are passed along the styles and components.
 - Create a common css and js collection for styles. These files are loaded
   before the specific ones from a style.

### New Features

 - Remember the target url when not logged in (#150).
 - Remember the last url of a user and redirect to it after login (#147).
 - Add a `json` style which allows to define base styles with JSON (covers #168).
 - Add user overview table with user activity information to the user admin
   menu (#163).
 - Add a `userProgress` style which allows to display the current user progress
   (#80).
 - Allow to customize the `meta:description` tag (#164).
 - Add a `mermaidForm` style which allows to describe graphs and allows a
   subject to change node labels (#162).
 - Improve the CMS:
   - add a schematic page overview.
   - allow to jump to the real page.
   - if acl allows it, a user sees a small edit icon on to bottom right of each
     section page which allows an experimenter to switch back to the CMS.
 - Improve Markdown
   - Allow more linking options (same syntax as with linking styles).
   - Allow to fetch user form input fields (covers #154).
 - Allow to mark user inputs as deleted (when `is_log` is checked) (#118).
 - Allow to create a open access page (related to #174).
 - New style `emailForm` which allows a user to enter an email address and
   receive emails which are customizable in the CMS (#174).
 - Allow to store emails of interested users (#174). This introduced a new
   user state.
 - Improved users overview and user overview.
 - Improved the validation code handling (#157).
 - Allow to clean user data (remove activity and user input of a user) (#172).
 - Use a language-specific CSV separator (#161).


------------
# v1.0.4

### Bugfix

 - Slider lables need to recompute their position on slide size change (#153).
 - Gender specific information was not displayed correctly (#159).

### New Features

 - Add field placeholder to the style textarea (#160).


------------
# v1.0.3

### Bugfix

 - Allow the reminder script to update the `is_reminded` flag and reset the
   flag on user login, depending on the user settings.


------------
# v1.0.2

### Bugfix

 - Fix validation behaviour when no custom input field is present.
 - Fix bad url in chat notification email.
 - Fix bug where CMS menu was overlapping with navbar.


------------

# v1.0.1

### Bugfix

 - Reuse ununsed navigation container (#139)
 - Make the CMS content dependant on the language and gender selection (#130)

### Changes

 - Add a style description for each style and generate the style list for each
   Style group.
 - Make CMS page and section navigation sticky.
 - Set the default of the `text_md` field of style `navigationContainer` to
   `# @title`.

### New Features

 - Allow to enable/disable the navigation menu on navigation pages (#75)


------------

# v1.0.0

### Bugfix

 - Add missing email description.
 - Change the colour of the `progressBar` label when the `type` is set to
   *light* or *warning*.
 - Add custom css classes in style `nestedList` also if collapsed on small
   screens.
 - For females, the input label for the style `showUserInput` was not shown if
   no female version was available. Now it defaults back to the male label.
 - User inputs are now properly checked in the style `fromUserInput`.

### New Features

 - Improve the style `progressBar` (enable/disable label and stripes)
 - Improve the style `carousel` (enable/disable crossfade, allow captions)
 - Allow custom input fields in the style `validate` (#124).


------------

# v0.9.13

### Bugfix

 - Validation style is now displayed correctly in CMS

### Changes

 - In the `input` style add the type `password` to the list of possibilities
 - Add the user name next to the profile label
 - Use styles to design the profile page (instead of a hardcoded template)
 - Remove page `user_input_success`
 - Section names must be unique

### New Features

 - Allow to change notification settings on the profile page
 - Allow to change the user name on the profile page
 - Notify a user by email or SMS on chat message reception (#144)
 - Allow to upload CSS files on the assests page (#107)
 - Allow to overwrite existing asset and css files
 - Allow to remove asset and css files from the server
 - A new style `carousel` to display images in a slide show (#125)


------------

# v0.9.12

### Bugfix

 - In style `conditionalContainer` also fetch db fields with special caracters
   in their name

### Changes

 - Move the contact menu link to the right and use a envelope symbol
 - Activate POST on `home` and all experimenter pages
 - Activate GET on `request` page and change the request url
 - Rename the group `experimenter` to `therapist`
 - Change the ACL of group `therapist`
 - Make the chat administration ACL seperate from content pages

### New Features

 - Indicate whether new chat messages are here (#65)
 - When submitting with `formUserInput` jump back to the form (#140)
 - In style `conditionalContainer` add a field `debug` which displays the
   result of the condition and the values of the involved db fields
 - Allow to create chat rooms (#78). This includes
   - An adimn section to create and delete rooms, add users to a room, remove
     users from a room
   - A changed chat interface where rooms can be selected if available.


------------

# v0.9.11

### Bugfix

 - Fix typo

### Changes

 - When exporting user inputs and user activities use the unique user code
   instead of a hash (#77)

### New Features

 - When manually adding a new user, provide a unique user code (#77)
 - Allow to modify email content in the admin section (#141)
 - Implement automatic email reminder (#79)


------------

# v0.9.10

### Bugfix

 - Fix a bug with the style `conditionalContainer`

### Changes

 - Update style descriptions (#138)


------------

# v0.9.9

### Bugfix

 - Fix an issue with the validation process (#132)
 - Fix `showUserInput` language and gender problem (#131)

### New Features

 - Create HTML anchors for wrapper and form sections (#109)
 - Add linking support for assets, anchors, and nav pages (#114)
 - New style `conditionalContainer` which allows to attach a condition to
   content such that the content is only displayed if the condition resolves to
   true (#128)
 - New style audio (#116)


------------

# v0.9.8

### New Features

 - Navigation pages can be added to the header menu (links to the first entry)
   (#134)


------------

# v0.9.7

### Bugfix

 - Fix the textarea size problem (#119)

### Changes

 - Style `login` is now a normal style that can be assigned to a section (#122)
 - UserInput checkbox when creating a new page is now obsolete (#129)

### New Features

 - New style `div` (#112)
 - New style `register` which allows a user to register (#121)
 - The login page can now be customized fully (#122)
 - A headless page can be created (#123)
 - A list of validation codes can be generated which can be used to register
   (#121)


------------

# v0.9.6

### Bugfix

 - Fix some typos (#89)
 - Fix CSS field in style `formUserInput` (#127) and the `markdown` styles
   (#126)
 - Fix `quiz` and `tabs` styles (#115)

### Changes

 - Allow gender and language variations for the fields source and sources (#111)
 - Improve the `showUserInput` style

### New Features

 - Allow to add css classes to the navigation menu of a nav page with the field
   `nav\_css` (#105)
 - Allow to generate links to nav sections (#104)


------------

# v0.9.5

### Bugfix

  - Handle multiple forms on the same page

### Changes

 - A new style `formUserInput` which combines `formDoc` and `formLog` (#87)

### New Features

 - A new style `showUserInput` to display user input (#87)


------------

# v0.9.4

### Bugfix

 - Improve the list of non-used secions in the CMS (#94)

### Changes

 - Minify JS and CSS files (#97)
 - Seperate create form for navigation sections (#84)

### New Features

 - Style descriptions and style groups (#99)
 - Load default values of style fields from the db (#98)


------------

# v0.9.3

### Bugfix

 - Default value of checkbox and radio buttons (#100)
 - Unique ids for sortable lists (#86)
 - HTML-escape markdown in CMS (#83)
 - JS error in collapsed nested list (#81)

### Changes

 - Card titles are now of type `markdownInline` (#93)
 - Automatically load style include files (#92)
 - User input is only stored to the database if the style `formDoc` or
   `formLog` is used
 - Allow HTML in `markdown` (#82)
 - Restrict rights for group assignements (#102)

### New Features

 - Allow to open links in a new tab (#91)
 - Show progress when uploading files (#90)
 - Two types of user input styles `formDoc` and `formLog` to handle user input
   data (#87)
 - Allow experimenter to make group assignments (#101)
