=== Studio Digital PDF Archive ===
Contributors: sinisa23
Tags: pdf archive, document library, pdf viewer, publications, document search
Requires at least: 6.8
Requires PHP: 8.1
Tested up to: 7.1
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Organize unlimited PDF documents in a searchable archive with categories, year filters, manual cover images, and a built-in PDF viewer.
== Description ==

**Studio Digital PDF Archive FREE** turns a collection of PDF documents into an organized, searchable archive on your WordPress website. Manage publications in one place and let visitors find, open and read PDFs without leaving your site.

Instead of maintaining lists of file links, create a dedicated entry for each PDF with its own title, document number, optional date, keywords, categories and manual cover image. Display your collection in responsive document cards with the `[studio_digital_pdfarchive]` shortcode.

= What you can do with the free plugin =

* **Publish unlimited PDF documents.** No document quota, expiration date, license key or paid subscription is required.
* **Organize documents.** Assign document numbers, optional dates, search keywords and one or more hierarchical categories.
* **Help visitors find PDFs.** Search titles, document numbers, keywords and category names, with category and year filters and pagination.
* **Show a responsive archive.** Display PDF publications as cards with cover images and key details, including on mobile devices.
* **Add your own covers.** Choose a manual cover through the standard WordPress Featured Image workflow, or use the default PDF placeholder.
* **Read PDFs on your website.** Use the built-in PDF.js viewer, bundled locally with the plugin. Allow visitors to open or download the original file when enabled.
* **Publish without coding.** Add the `[studio_digital_pdfarchive]` shortcode to a page or post, including a page designed with a shortcode-compatible page builder.

Suitable for reports, educational materials, newsletters, digital publications, catalogs, document collections and other PDF libraries.

= Free without restrictions =

All Free features remain functional without a license, account, activation fee or trial period. The plugin does not require an external PDF-processing API or JavaScript CDN. Your PDF attachments and document entries stay in your WordPress installation, and uninstalling the plugin does not delete them.

= Need more advanced archive tools? =

**PDF Archive PRO** is a separate commercial edition that adds automatic PDF cover generation, Table View, Book View, advanced search and sorting, Saved Views, CSV/XLSX export, optional one-card mobile layout and additional administration tools.

[Explore PDF Archive PRO features](https://products.dpstudio.co.rs/en/pdf-archive-professional-document-archive/)

The Free edition works independently and does not require PRO.

== Installation ==

1. Install and activate Studio Digital PDF Archive from the WordPress Plugins screen.
2. Open **PDF Archive > Add New PDF document**, enter a title and select a PDF from the WordPress Media Library.
3. Optionally enter a document number and date, choose document categories and keywords, and add a manual cover image.
4. Add `[studio_digital_pdfarchive]` to a WordPress page and publish it.
5. Open the page to browse and search your PDF archive.

If PDF Archive PRO is active, the Free edition stays in standby to prevent conflicting content types and shortcodes. Deactivate PRO before using Free. Existing PDF archive content is preserved.

== Frequently Asked Questions ==

= What if an older page used a different archive shortcode? =

Use `[studio_digital_pdfarchive]` on pages managed by this plugin. If your site previously used the generic `[pdf_archive]` shortcode, edit those pages and replace it with `[studio_digital_pdfarchive]`. The generic alias is not registered by this Free edition to prevent shortcode conflicts with other plugins.

= Is the free version limited by time or number of documents? =

No. All included Free features are available without an expiration date, document quota or license key.

= Does search index the text inside PDF files? =

No. Free search uses the WordPress document title, document number, keywords and category names, not the text inside PDF pages.

= Can I display my own PDF cover images? =

Yes. Use a WordPress Featured Image as the manual cover for each document. Automatic cover generation from PDF pages is a PRO feature.

= Do visitors need to download PDFs to read them? =

No. PDF documents can be read in the built-in browser viewer based on locally bundled Mozilla PDF.js. Original-file access and downloading depend on the document's configured permissions.

= Does password protection secure the underlying PDF file? =

Password-protected WordPress publications are omitted from the public archive and its search API, and their detail pages display the standard WordPress password form. However, WordPress Media Library upload URLs are normally public when known. WordPress post passwords do not restrict direct access to those files; use separate access-controlled file storage for sensitive PDFs.

= Will uninstalling the plugin delete my documents? =

No. The plugin preserves PDF document entries, PDF attachments, featured images and archive metadata on uninstall.

= Can I switch between FREE and PRO? =

Yes. The editions are designed to preserve shared archive data. Only one edition should be active for archive functionality at a time.

== Screenshots ==

1. PDF document editor: document title, publication metadata, categories and attached PDF file.
2. Search keywords and manual cover image management in the document editor.
3. Responsive PDF archive with document search, category and year filters, and cover images.
4. Document cards showing issue details, categories and actions for viewing or downloading PDFs.
5. FREE vs PRO comparison showing the features available in each edition.

== Changelog ==

= 0.1.1 =
* Add the standard WordPress.org plugin details popup link when WordPress does not provide it automatically.
* Add a direct PDF Archive PRO product link to the installed plugin metadata.
* No changes to PDF archives, document data, frontend display or search behavior.

= 0.1.0 =
* Initial FREE release with unlimited PDF documents, manual covers and optional document dates.
* Basic metadata search, category and year filters, pagination and responsive Cards View.
* Locally bundled PDF.js viewer and optional direct PDF download.
* Preserve document records and attachments when transitioning between FREE and PRO.
* Translation-ready English strings. Community translations will be delivered through WordPress.org language packs.
* Public archive and REST results exclude password-protected documents; single PDF pages respect WordPress password prompts.
* Use the unique `[studio_digital_pdfarchive]` shortcode; legacy generic aliases are not registered.

== Upgrade Notice ==

= 0.1.1 =
Adds plugin details and a link to the separate PRO product. Archive functionality is unchanged.

= 0.1.0 =
Initial public release of Studio Digital PDF Archive FREE.
