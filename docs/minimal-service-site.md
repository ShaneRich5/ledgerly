# Building a minimal service site

## Try the Austin Psychiatry reference locally

1. Run the existing development app with Vite. Create two empty pages in a test organization (for example, Welcome and About).
2. Open Welcome and choose **Try Austin example**. The example appears only in development on an empty page. It loads a local Puck document without saving it. The intro uses initials until an authorized HTTPS portrait and description are supplied.
3. Edit a heading. Choose About in **Site map**, cancel the discard prompt, then save the draft. Switch to About and back. Confirm the saved heading survived, the other page stayed independent and no draft is publicly visible.
4. Publish only in the local test environment. Check the mobile and desktop page, section links and external link destinations without contacting the practice. Change the draft and verify the public page still shows the last published version.

The example adapts the [public reference](https://austinpsychiatryja.com/) for layout testing. Verify all content and links with the owner before any real use. The photograph is not bundled. Halaxy and WhatsApp stay external. There is no intake form or collection of patient information.

## Block inventory

The page draft owns placement and copy. The editor and public renderer both read the same component configuration.

- **Site links** (new) supplies the title and ordered links at the top and bottom. Each link has a label and an HTTPS destination or a local fragment such as `#services`. Use a unique section ID such as `services` on its target. This works for a studio portfolio or a café menu as well.
- **Spotlight** (new) handles the introduction, practitioner bio and final booking prompt. Select intro, section or banner, then set the eyebrow, heading, text, optional HTTPS image, image description, fallback initials and actions. A photographer can use this for a bio or link to an external inquiry service.
- **Highlights** (new) covers commitments and services with a grid of title/detail pairs. Switch to steps for booking instructions or a studio process.
- Existing Heading and Text remain available for simple prose. Contact, Locations, Opening hours and Upcoming appearances continue to use organization data. No duplicate practice-specific versions were introduced.

The editor's site map is separate from public navigation. It lists only the current organization's page metadata, puts home first and uses the existing edit routes. It never writes sibling content into the selected page. For larger sites consider moving shared links into organization-level navigation if repeated edits become a problem.
