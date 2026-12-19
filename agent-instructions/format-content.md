# Format local WDT show content

Use only the requested steps for the selected show on `wdt.local`. For credits and poster identification, use the [WDT production archive](https://www.wdttoneel.nl/gespeelde-stukken/) as a read-only reference. For performance dates and galleries, use the show’s own content.

## Identify the production

1. Use the REST base `https://wdt.local/wp-json/wp/v2/`. Authenticate with the local Editor account and an application password supplied through a hidden prompt or secret store. Keep credentials out of files, logs and command arguments. Verify the account with `GET users/me`.
2. Read `GET shows/{postId}?_fields=id,title,status,directors,authors`. Confirm the ID and title. Save the original term arrays for comparison and recovery.
3. For credits, match the title and production year in the archive. If multiple productions match, check the local performance dates. Ask for clarification before writing if the production or a person's role is ambiguous.

| Archive column | Show field and REST endpoint | WordPress taxonomy |
| --- | --- | --- |
| Regisseur | `directors` | `director` |
| Auteur(s) | `authors` | `author` |

Preserve spelling, accents and name prefixes. Distinguish original authors from adaptation credits. Leave an unclear or missing credit unchanged.

## Assign the terms

1. For each person, search the corresponding endpoint with `GET {endpoint}?search={encodedSurname}&hide_empty=false&_fields=id,name,slug`. Check all result pages and compare full names. Check the slug as well before creating a term. Reuse an existing match even if it has no assigned shows.
2. If the person is missing, send `POST {endpoint}` with `{"name":"Full name"}`. Record the returned ID. If WordPress reports a duplicate, look up the existing term and verify its name before using it.
3. Read the show again before saving. WordPress replaces each submitted taxonomy array. Merge the new IDs with the current IDs for that field and remove duplicates. Skip unchanged fields and skip the entire update if both already match.
4. Send one `POST shows/{postId}` with only the changed `directors` and/or `authors` arrays. Leave the post owner, ACF fields, content and publication status alone.
5. Read the show back and resolve the assigned IDs through `GET directors/{id}` and `GET authors/{id}`. Verify the names, previous assignments and status. Report the local show link, source, names, IDs and any unresolved or partially completed changes.

## Remove duplicate director and author credits when requested

1. Read `GET shows/{postId}?context=edit` and save a private backup of `content.raw` and the existing term IDs outside Git. Confirm each credit is already assigned to the correct taxonomy before removing it from the body.
2. Remove only duplicate attributions, including introductory phrases and standalone credit lines. Preserve meaningful mentions, other credits, punctuation, Gutenberg block comments and unrelated markup. Skip the update if nothing changed.
3. Recheck the source for concurrent edits. Send only `content` in a separate `POST shows/{postId}`. Read the show back and compare the raw content with the intended edit. Verify the terms and publication status are unchanged.

## Move performance dates and times into ACF

1. Read `GET shows/{postId}?context=edit` using the default ACF format. Inspect `content.raw` and `acf.dates`. **If the body has no performance schedule and the ACF dates field is empty,** match the show to its entry in `content/shows.json` and use the entry’s `year`. Set one fallback row for 1 April of that year at 00:00 local time, using `YYYY-04-01 00:00:00`. Report it as a fallback date. If the year or show match is unclear, leave the field empty and report it. Preserve existing ACF dates and leave the body untouched when using this fallback.
2. Look for headings such as “Speeldata en aanvangstijden”. Confirm the year from the production context and check weekdays. Apply a shared start time only to the dates it clearly covers. Keep separate matinées and evening performances. For a confirmed date without a start time, follow the missing-time procedure below. Leave ambiguous calendar dates in the body and report them.
3. Save a private backup of the original source, ACF rows and `premiere_date` metadata outside Git. Merge confirmed performances, including date-only entries, with existing rows, deduplicate by date **and** time and sort chronologically. Preserve existing rows absent from the text unless the user confirms removal. Recheck the raw source and rows before writing.
4. If the rows changed, send only `acf.dates` to `POST shows/{postId}`. The repeater replaces the entire list. Include every retained performance as a local wall-clock value in `YYYY-MM-DD HH:MM:SS` format. A single-row example is `{"acf":{"dates":[{"date":"2025-04-12 20:00:00"}]}}`.
5. Read the show back and verify every intended row and the première as described below before removing any text. If verification fails, leave the schedule in place. Otherwise remove only the migrated schedule, including its heading and Gutenberg block if empty. Preserve introductory prose, venue, ticket details and other markup. Send only `content` if it changed.
6. Verify the final raw content, dates, unrelated ACF fields, credits and publication status. Recheck the première after the final save. On the frontend, confirm that date-only entries display the correct calendar day without a midnight start time.

### Verify missing start times and move partial schedules

- Look for companion pages linked in the show body, the production archive or `content/shows.json`. Use the original pages or their XML export copies. Confirm the same production, year and performance date before using a companion page’s start time. Check that the time applies to that exact date, including matinées, try-outs and repeat performances. Report conflicting times and leave those entries in the body for review.
- If a companion page is offline, search `content/toneelverenigingwdtwageningen.WordPress.2026-12-16.xml` for the original URL in an `<item>` element’s `<link>`. You can also match its `wp:post_name` (slug), title or event wording. Read the original body in `content:encoded`. Archived announcements can have a different title from the show. Confirm the production using the date, year, venue or festival name and matching description. Use the event date in the body. The item’s publication date records when the announcement was posted.
- When the day, month and year are confirmed but no start time can be found, save that date at local midnight (`YYYY-MM-DD 00:00:00`). Report `00:00` as a placeholder for an unknown time. Never invent a curtain time or substitute the 1 April year-only fallback for a known date.
- Preserve verified times already in ACF. Avoid adding a midnight row for a performance already recorded with a time. If a time is later confirmed, replace the known placeholder for that performance. Keep distinct performances on the same day. If they cannot be distinguished, preserve the source text and flag it for review.
- After verifying the rows and première, remove only the corresponding schedule text. When one sentence mixes verified and unresolved dates, keep the sentence if removing part of it would make the remaining text unclear.
- Keep unresolved entries, cancellations, venue and booking details. Treat booking form options and open-evening announcements as separate from performance schedules. Report which entries moved and what remains in the body.
- For *De Jossen* and *Lijk*, companion pages confirmed the start times. For *Volpone*, only the four timed April performances moved. The cancellation notice and unresolved October reprise stayed in the body.
- For *Nachtmerrie of daghengst?* (local show 4476), the original body named Leeffestival and 7 July 2019. The offline companion page *Eenakterfestival voor widget* (export item 4312, slug `eenakterfestival-voor-widget`) matched the festival, date and description, and listed 14:00, 15:00 and 16:00. All three performances were saved and verified in ACF before the inline date was removed. The venue wording stayed in the body.

### Verify the première against the earliest ACF date

1. Read `GET shows/{postId}?acf_format=standard`. Check all saved `acf.dates[].date` values against the intended schedule. Parse their ISO offsets and find the earliest timestamp across all rows, even if the rows are out of order. Interpret raw ACF values without offsets in `wp_timezone()`.
2. Compare that timestamp with the stored Unix timestamp in `premiere_date`. Confirm that the admin **Première** column shows the earliest local calendar date using `wp_date( 'j F Y', $timestamp, wp_timezone() )`. Local midnight can fall on the previous UTC day. Never adjust the stored timestamp by hand to change its display.
3. If the repeater is empty, verify that `premiere_date` is absent and the column is blank. If the metadata is stale after a REST write, confirm the local site and show ID, then run `wp eval 'wdt_set_performance_dates(473);'` with the actual show ID. Read back the metadata and admin column. If either still differs, keep the schedule in the body and report the discrepancy.

For *Apocalypso* (473), all eight performances lacked start times. The first row was `2015-05-08 00:00:00` and the admin première was **8 May 2015**. For *Verlies, verlangen & opnieuw beginnen* (2819), five date-only rows yielded **18 February 2017**. In both cases the frontend displayed dates only.

## Move gallery images into ACF

1. Read `GET shows/{postId}?context=edit` and back up `content.raw` and `acf.gallery` privately outside Git. Look for Gutenberg `wp:gallery` blocks and classic `[gallery ids="…"]` shortcodes. Skip shows without galleries. Handle standalone posters separately.
2. Extract the nested `wp:image` IDs or shortcode IDs in saved order. Rendered galleries may shuffle images. Resolve each reference using the checks below. Keep the source gallery intact if removing it would lose captions, custom links or other meaningful content.
3. Preserve existing ACF order and append verified local IDs in source order without duplicates. Recheck both fields for concurrent edits. If the list changed, send only the complete ID array in `POST shows/{postId}`, for example `{"acf":{"gallery":[6730,6729]}}`. Reuse existing Media Library attachments. Never upload, modify or delete image files during migration.
4. Read the show back. Verify the full ordered ID list in the default response and each image ID and URL with `acf_format=standard`. If verification fails or the source changed, keep the body intact.
5. Remove only fully verified gallery shortcodes or blocks, including paired Gutenberg comments. Send only `content` in a separate update. Confirm the remaining raw content matches the intended edit exactly. Recheck gallery order, other ACF fields, credits and publication status.

### Verify existing attachments and resolve missing IDs

- Check `GET media?include=...` across all result pages. Confirm each local attachment is an image with a readable file. Compare the original gallery page and XML attachment records with local upload paths, filenames and image metadata. IDs can differ between installations.
- Compare SHA-256 hashes of the original files to confirm exact matches. For renamed, resized or cropped versions, use visual comparison to confirm the same photograph. Check framing, poses and distinctive details. A shared production, filename prefix or image count alone is insufficient.
- If a visible source image has no verified local match, or the original gallery cannot be confirmed, preserve the shortcode or block and existing ACF gallery. Report the unresolved IDs and any candidates separately.
- If an ID is missing locally and the original page also omits it, check the export for evidence of a missing photograph. Omit a confirmed stale reference only when every displayed image has a verified local match. Record the skipped ID and verify the resulting ACF gallery before removing the source markup.

For *Het pleintje*, the shortcode listed 11 IDs. ID `2275` was missing locally and the original page displayed ten photographs. All ten matched local originals by SHA-256. The migration preserved their shortcode order and removed the shortcode after verification.

For *Tristan & Isolde*, both galleries contained 15 photographs from the same production. Visual comparison showed different shots. The existing ACF gallery and original shortcode were preserved.

## Set featured images from the show archive

1. Read `content/shows.json` and match each requested local show to its archive entry by original page URL. Use the WordPress XML export to recover the original URL when local slugs differ. If the URL is unavailable, confirm the title and production year. For a combined production, confirm on the original pages that its entries share the same poster. If the archive shows a generic logo or favicon, lacks a poster or lists conflicting posters, check the original show page and its XML export. If no production poster is available, follow the placeholder instructions below. If multiple plausible posters remain, report the conflict and leave the assignment unchanged.
2. Treat `poster.attachmentId` and `poster.url` as clues. Check `GET media/{id}` on `wdt.local`. If the ID is missing or points to another file, search the local Media Library by filename stem and show title across all result pages. Compare upload paths, original filenames and attachment metadata. Ignore URL query parameters and use the metadata to trace resized, scaled or edited copies to their originals.
3. Confirm the local attachment is an image with a readable file. Compare SHA-256 hashes of the source and local originals when available. If only derivatives are available, compare the artwork, lettering and framing visually. Use only a uniquely verified match. Report unresolved candidates and leave the show unchanged. Never upload, import, modify or delete media.
4. Back up `featured_media`, `content.raw` and publication status from `GET shows/{postId}?context=edit` privately outside Git. Recheck the assignment before writing. If a different image is set, ask before replacing it unless already authorized. If the correct image is already set, skip the assignment and continue with any requested duplicate check.
5. Send only `{"featured_media":6657}` to `POST shows/{postId}`, substituting the verified local ID. Read the show back and confirm the saved ID before editing the body.

### Use the WDT placeholder when no poster is available

1. On `wdt.local`, verify that `GET media/4355` returns the existing WDT placeholder (`favicon-1.png`) with a readable image file. If it is unavailable, report it. Never upload a replacement or promote an inline image, banner or gallery photo to stand in for a missing poster.
2. Follow the backup and replacement checks above. If the placeholder is already assigned, leave it in place. Otherwise send only `{"featured_media":4355}` to `POST shows/{postId}` once the assignment is authorized.
3. Keep all inline images in their original positions. Skip duplicate removal for shows using the placeholder. Read the show back and verify that `featured_media` is `4355` and `content.raw` is unchanged.

For *Nachtmerrie of daghengst?* (4476), keep placeholder `4355` as the featured image and photo `4337` (`leef.jpg`) in the body above the YouTube link.

### Remove inline duplicates when requested

Apply this step only when a verified production poster is the featured image.

1. Check standalone Gutenberg image blocks and classic `<img>` elements. Resolve the block ID, `wp-image-…` class and `src` against the verified attachment and its registered sizes. Confirm the same image even when the inline URL uses the original site’s domain or a resized variant. Keep uncertain matches, galleries, distinct banners and scene photos.
2. Recheck `content.raw` for concurrent edits. Remove only the confirmed duplicate and any wrapper left empty by its removal. Keep and report any block whose removal would lose a caption, meaningful link or other content. Preserve all remaining text, markup and line endings. Send only `content` if it changed.
3. Read the show back. Compare the saved body with the expected edit and verify the featured image, excerpt, ACF fields, credits and publication status. For a full audit, check every page of published shows and report the total, missing IDs and unreadable image files.

For *De trip - God in Frankrijk*, banner `1854` shares cast imagery with poster `2178` but has different artwork. Keep the banner and both scene photos. For *WDT speelt op open monumentendag*, the inline image was a resized copy of attachment `4474`. Remove only that image and preserve the credits list.

## Remove technical leftovers and expired booking notices when requested

1. Confirm the local show ID and title. Back up the raw body, excerpt, status, featured image, terms and ACF values privately outside Git. Review each match in context before editing. Run this step before the markup-only cleanup.
2. Remove stray verification text from the show body, such as the standalone `google-site-verification` line in *Ontspoord* (3283). Leave site verification files and settings alone. Remove an obsolete script only after checking for callers. Unwrap whitespace-only `Apple-converted-space` spans while retaining the exact spaces, including nonbreaking spaces.
3. Check all performance dates in ACF and the original schedule. Only remove expired booking instructions when the final performance has passed. A fallback date alone cannot confirm this. If dates conflict or a future performance is possible, flag the notice for review.
4. Remove obsolete reservation headings, ticket buttons, collection instructions, sold-out announcements and waiting list invitations. Check that a referenced form is absent before removing its instructions. In *Gekkenhuis* (5857), remove the unused popup script and booking controls but keep the admission prices and fees. In *Geloof, Liefde, Hoop* (5982), remove only the sentence about the missing form.
5. Preserve venue details, prices, credits, galleries and unrelated text. Keep shared links needed by retained text, such as the newsletter email address in *Vijfmaal verrassend* (6512). Leave structured ticket fields untouched unless separately requested.
6. Review the exact changes, recheck the saved source for concurrent edits and update only changed bodies. Read each show back and compare the raw body with the intended edit. Check the rendered result for orphaned headings or broken references and verify the excerpt, status, featured image, terms and ACF values are unchanged.

## Remove empty paragraphs and unnecessary whitespace

1. Read `content.raw` with `GET shows/{postId}?context=edit` and save a private backup outside Git. Work on the saved Gutenberg blocks, preserving the original line endings.
2. Remove an empty paragraph together with its matching `wp:paragraph` comments if it contains only whitespace or nonbreaking spaces such as `&nbsp;`. Keep anchors, media, intentional breaks and other meaningful markup.
3. Collapse accidental repeated spaces in ordinary text to one space. Preserve intentional nonbreaking spaces, `<br>` line breaks, preformatted text, block separators and HTML attributes. Leave wording and punctuation unchanged.
4. Skip the write if nothing changed. Otherwise compare the visible words and line breaks, recheck the original source for concurrent edits and send only `content` to `POST shows/{postId}`. Read it back and verify the exact edit, featured image, ACF fields, credits and publication status.

## Move the most important paragraph to the excerpt when requested

1. Read `GET shows/{postId}?context=edit` and back up the original content and excerpt outside Git. Check `excerpt.raw` for a manual excerpt. WordPress may generate `excerpt.rendered` even when the manual field is empty.
2. Choose the single paragraph that best introduces the production and makes sense on its own. Prefer the opening paragraph when it fits. If no paragraph works without rewriting, leave both fields unchanged and report why.
3. Copy the full paragraph verbatim, omitting only the Gutenberg comments and outer paragraph tags. Preserve spelling, capitalization, punctuation, names and sentence order. Never summarize, shorten or add text. If moving it would lose meaningful markup or leave a heading without content, pause for review.
4. Preserve a different manual excerpt unless the user approves replacing it. If the chosen paragraph is already the excerpt, remove only its exact duplicate from the body. If it has already been moved, skip the write.
5. Recheck both fields for concurrent edits. In one `POST shows/{postId}`, set `excerpt` to the original paragraph and remove only its block from `content`. Send only changed fields. Preserve all remaining blocks and their order.
6. Read the show back. Verify the excerpt matches the original paragraph, appears once across the rendered excerpt and body, and the remaining source is unchanged. Check that the featured image, ACF fields, credits and publication status are intact.

## Improve semantic HTML without changing the text

**Change only the markup.** Preserve every word, name, accent, capital letter, punctuation mark and the original reading order. Leave the excerpt unchanged during HTML cleanup. Run any separately requested content migrations first, then use the resulting text as the baseline for this step.

1. Read `GET shows/{postId}?context=edit`. Save a private backup of `content.raw`, `content.rendered` and the excerpt outside Git. Edit the raw Gutenberg blocks.
2. Nuxt supplies the show title as the page’s `<h1>`. Use existing section titles as `<h2>` and nest subsections logically. Never invent headings. Mark passages in another language in place, for example `<span lang="en">Watch who is watching you</span>`.
3. Use `<blockquote>` for quoted passages and separate `<p>` elements for distinct topics such as venue and ticket information. Preserve intentional line breaks within a passage. Keep existing links, emphasis and Gutenberg block boundaries where applicable.
4. Format role-based credits as a **definition list**. Put each original role label in a `<dt>` and its names in the following `<dd>`. Keep the cast together, including commas and the final conjunction. Preserve any colons exactly as written. If a pairing is unclear, leave it unchanged. Skip credits that are already correctly marked up.

The following two entries from Sick Brother illustrate the Gutenberg Custom HTML block used for credits. Include all existing role and name pairs when formatting a show.

```html
<!-- wp:html -->
<dl>
<dt>Film:</dt>
<dd>Lisa Oosterbeek</dd>
<dt>Techniek en Licht:</dt>
<dd>Mirko Borrias</dd>
</dl>
<!-- /wp:html -->
```

Before saving, compare the visible text of the original and proposed markup in reading order. Decode HTML entities and normalize only layout whitespace for comparison. Stop if the text differs. Skip unchanged content. Recheck for concurrent edits and send only `content` to `POST shows/{postId}`.

Read the show back. Check the saved blocks and rendered HTML, including each role and name pairing. Compare the rendered text with the original again. Verify the excerpt, ACF fields, featured image, taxonomy assignments and publication status remain unchanged.

## Add acts from the production archive

1. Group entries in `content/shows.json` by production year and poster image, using the attachment ID or original image URL to identify the poster. Skip entries with no identifiable production poster. A shared placeholder does not establish a connection between shows. Review groups with at least two entries.
2. Open each original page linked by the group. Use the corresponding page body in `content/toneelverenigingwdtwageningen.WordPress.2026-12-16.xml` when needed. Confirm that the titles belong to one production. A shared poster is a clue. Separate productions can reuse it. Match the confirmed production to its local show by title, year and archive slug. Prefer a combined production record when one exists. Report ambiguous or missing matches.
3. Read the local show in edit mode and save a private backup of `acf.acts` outside Git. Match existing rows by act title to avoid duplicates. Preserve their order and add missing acts in the order listed on the original production page, or in archive order if the page gives none. Keep the original titles and punctuation.
4. Take each author credit from the matching title and year in `shows.json`. Check the original page if the credit is ambiguous. Reuse an existing term in the `author` taxonomy or create one for a verified missing author. Store term IDs in each act’s `authors` array. Keep adaptation credits separate from authorship. Leave missing or ambiguous author credits unresolved and report them.
5. Copy only the passage specifically describing that act into its `content` field. Preserve wording, spelling, punctuation and paragraph breaks. Remove the surrounding HTML tags for the plain-text field. When the source has only a gallery or a shared production note, leave the description blank if empty and report the gap. If a populated field conflicts with the source, verify the discrepancy before changing it.
6. Recheck the repeater for concurrent edits. If anything changed, update only `acf.acts` with the full ordered array of rows, including existing rows. Each row uses `title`, `authors` and `content`. Read the show back and verify the titles, author term IDs and description text against the sources. Check that the post body and unrelated fields are intact.

### Remove duplicate act descriptions from the body when requested

1. Back up the body and ACF Acts rows outside Git. Compare each saved act description with the parent body, ignoring presentation markup and whitespace differences only for comparison. Leave excerpts and redundant draft posts untouched unless explicitly requested.
2. Remove only complete, verified duplicates from the raw body. Keep unique introductions, author biographies, adaptation credits, images and cast lists. Keep headings that identify act-specific credits. If only titles and authors remain under a shared heading, group them in a list as in *Vijfmaal verrassend* (6512). Flag partial or conflicting matches for review.
3. Recheck the source before saving only the changed body. Read the show back and verify the intended removals, unchanged ACF descriptions and credits, and intact remaining content.

## Merge standalone acts into a parent show

1. Confirm the parent and standalone posts belong to the same production. Compare the archive titles, year, page content and performance dates. Prefer the combined production page. When two standalone pages represent the same double bill and no combined page exists, use the parent selected for that production. Record the local post IDs and back up the originals, including publication status, act rows, dates and première metadata, outside Git.
2. Match each standalone act to an existing row in the parent’s `acf.acts` by title. Add missing rows once. Verify the author term IDs against the archive and confirm that each act-specific description matches the original page wording and punctuation. Preserve other credits and any additional material on the draft. Resolve conflicting credits or descriptions before drafting the standalone post.
3. Compare the parent’s ACF dates with the standalone posts, their original pages and any companion schedules. Carry over verified production dates and times, deduplicate by date and time, and sort chronologically. Replace an archive-year fallback when a verified schedule covers that production. Preserve other verified performances and leave uncertain or incomplete entries for review. Refresh `premiere_date` if needed and read back the ordered dates and earliest performance.
4. Verify the published parent’s act titles, author names, descriptions and dates before changing any standalone post’s status. When drafting is authorized, recheck the selected IDs and set only their WordPress status to `draft`. Keep their original bodies, media and metadata available for recovery.
5. Read both sides back. Verify the parent remains published and the selected standalone posts are drafts. Report the parent and standalone IDs, any dates carried over, and unresolved differences.

*Omstanders* (5174) stayed published with *Omstanders* by Toon Tellegen and *Scenes uit Doorgefokt* by Ko van den Bosch. After both descriptions and credits were verified, *Doorgefokt* (5165) moved to draft.

The three standalone acts for *Ontspoord* (3522, 3451 and 3463) moved to draft after their descriptions, credits and five February 2018 performances were verified on the combined show (3550). A later review identified a second combined record for the same production. See the duplicate merge below.

## Identify and merge duplicate shows

1. Look for published shows with matching titles or similar slugs, such as `ontspoord` and `ontspoord-2`. Use these as leads only. Compare the original pages in the XML export and the entries in `content/shows.json` with local performance dates and times, venue, cast, director, authors, acts and poster. Distinguish publication dates from performance dates. Keep separate revivals and standalone acts out of this workflow. Report conflicting evidence before merging.
2. Choose the record that best preserves the production’s content and public URL. Compare the body, excerpt, credits, comments, featured image, galleries and ACF fields. Check incoming links to both slugs and IDs. Flag links that would break and any unique material that needs a decision. For a review-only request, stop here and recommend which ID to keep and what to transfer.
3. Before an authorized merge on `wdt.local`, back up both records outside Git, including IDs, slugs, statuses, raw content, excerpts, terms, ACF values and media IDs. Recheck for concurrent edits. Transfer only verified missing material, preserving original wording and existing gallery order. Match inline images to existing Media Library attachments and append each missing photo once. Never reupload media or duplicate matching acts, dates or credits.
4. Read the retained show back in WordPress and through the REST API. Verify the transferred material, ordered gallery IDs, featured image, acts, authors, dates and première. Compare everything else with the backup. If verification fails, leave both records published and investigate.
5. Once verified and authorized, recheck the redundant record and change only its status to `draft`. Keep its body and attachments for recovery. Confirm the retained ID is published, the draft is absent from the public REST collection and only one record for this production remains public. Report both IDs, what moved and any outstanding links.

### Ontspoord (February 2018)

The January announcement (3283) and March retrospective (3550) described the same five February performances. Both listed Karel Schneider as director, the same three acts with identical authors and descriptions, and poster 3531. Record 3283 kept the original `ontspoord` slug and had the fuller production notes, excerpt, cast and crew credits, five comments and three gallery photos.

The retrospective’s inline photo `wdt5.jpg` matched local attachment 3293. We appended it to the ACF gallery on 3283 and verified the order `3495, 3455, 3444, 3293`. Only then did we move 3550 (`ontspoord-2`) to draft. Its retrospective text remains available there. Record 3283 is the sole published show for this production.

## Verified example

For [Sick Brother](https://wdt.local/wp-admin/post.php?post=6580&action=edit) (2025), both arrays were initially empty. The archive credits Karin Schardt as director and Aad van der Waal as author. The local update to `POST shows/6580` was:

```json
{"directors":[20],"authors":[21]}
```

These IDs belong to this local installation. Always resolve terms by name. Repeating this example should require no writes.

For Sick Brother, the April 2025 schedule listed 12, 16, 17, 22 and 24 April at 20:00 and 13 April at 14:30. The user confirmed that 28 January 2026 at 21:00 was test data and approved its removal for this show only. The first performance was 12 April 2025 at 20:00.

Sick Brother had one gallery with 18 images and random display order. All 18 went into the empty ACF gallery in saved block order. The archive poster `SB_Affiche_A3_v2_WT.jpg` matched local attachment 6657 by SHA-256. That existing attachment became the featured image and its standalone block was removed.

The Sick Brother cleanup removed one empty paragraph after the heading and an extra nonbreaking space in the cast list. All six intentional line breaks remained intact.

For Sick Brother, the opening paragraph introduced the production, month and venue. It was moved verbatim to the empty manual excerpt and removed from the body.
