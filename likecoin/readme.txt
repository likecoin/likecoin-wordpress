=== Web3Press - 3ook.com books for WordPress ===

Contributors: likecoin,williamchong007,ckxpress
Tags: web3, blockchain, publishing, decentralized, books, 3ook, bookstore
Donate link: https://github.com/sponsors/likecoin
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 5.0.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Show 3ook.com books in your posts with referral links, and back up every post to the Internet Archive.

== Description ==

Web3Press connects your WordPress site to [3ook.com](https://3ook.com), the decentralized bookstore from the LikeCoin community, and helps you preserve what you publish.

= 3ook.com Book block =

Paste a 3ook.com store link into the **3ook.com Book** block, or use the `[3ook_book url="https://3ook.com/store/0x..."]` shortcode, to show the book's cover, title, author, description and price in your post. Details come from the book's store page and refresh daily; you can override any of them.

The block also lists the books published under the author's 3ook.com @handle, so you can pick one with a click.

= A book in every post =

Turn on "Book in every post" in the settings to show a 3ook.com book at the end of every post. Each post can turn it on or off in the **3ook.com Book** panel of the post editor, and pick which of the author's books to show; by default it shows the author's latest book.

= Referral links =

Set your 3ook.com @handle, and every book link carries your referral (`?from=@yourname`), so you earn affiliate commission on the sales your posts bring. Each author can set their own handle in their user profile; the site handle is used otherwise.

= Share to social media, word for word =

The **Share** panel in the post editor opens a share kit with the post ready to copy: a Threads thread of posts under 500 characters, an Instagram caption under 2,200, and the whole post as plain text for Facebook. Your words are never rewritten: each piece is cut between sentences, checked against the post, and ends with its link. Nothing is sent anywhere and no account is needed.

= Publish to Internet Archive =

Add your Internet Archive S3 keys, and every post, page or other public post type you publish or update is saved to the Wayback Machine. The result shows in an Internet Archive column in your post lists.

= Web Monetization =

Add your wallet address to receive payments from visitors who use a [Web Monetization](https://webmonetization.org) provider.

= Upgrading from 4.x =

The LikeCoin button, the ISCN badge and the Writing NFT blocks are retired, because the like.co services behind them have shut down. Posts that still contain them show nothing in their place, so you don't need to edit old posts. Read the [Liker Land to 3ook.com migration guide](https://review.3ook.com/p/liker-land-3ookcom) for more.

== Contribution ==

Web3Press is open source. You are welcome to contribute on [GitHub](https://github.com/likecoin/likecoin-wordpress).

== Installation ==

1. In your WordPress admin, go to Plugins > Add New Plugin and search for "Web3Press".
2. Click Install Now, then Activate.
3. Go to Web3Press > Plugin Setting to set your 3ook.com handle, Internet Archive keys and Web Monetization wallet address.

== Frequently Asked Questions ==

= Where do the book details come from? =

3ook.com has no public API, so the plugin reads the Open Graph tags of the book's store page from your server and caches them for a day. If the page can't be read, the block shows a plain link to the book, or the details you filled in yourself.

= How does the plugin find an author's books? =

It looks up the author's @handle with the LikeCoin API (api.like.co) to find the wallet that publishes their books, then lists that wallet's books from the LikeCoin indexer (indexer.v3.like.co). Both calls run from your server, only in the editor or when a post shows a book, and the results are cached for hours. No visitor data is sent.

= Which @handle gets the referral? =

The post author's 3ook.com handle, set in Users > Profile. If the author has none, the site handle from the plugin settings is used. You can turn referrals off in the settings.

= What happened to the LikeCoin button and Writing NFT widgets? =

They relied on like.co services that have been retired. Since 5.0 they are no longer shown. Existing Writing NFT blocks stay in your posts but render nothing, and the editor marks them as retired so you can remove them.

= Does the plugin track visitors? =

No. It sets no cookies and collects no visitor data. See the suggested privacy policy text under Settings > Privacy.

== Changelog ==

= 5.0.0 =

**3ook.com**
- New 3ook.com Book block and `[3ook_book]` shortcode, with details from the store page and author overrides.
- The Book block lists the books published under the author's 3ook.com @handle to pick from.
- New "Book in every post" setting adds a book at the end of every post: the author's latest, or one picked for the post. Each post can turn it on or off in the editor sidebar.
- Book links carry a `?from=@handle` referral: the author's handle, or the site's.
- A 3ook.com @handle replaces the Liker ID, for the site and for each author.

**Removed**
- The LikeCoin button, its settings and the `[likecoin]` shortcode output.
- The ISCN badge and the likecoin:* meta tags.
- The Writing NFT Widget and Collect Button output; existing blocks render nothing.
- The Liker ID pages and the editor sidebar.

**Improved**
- Publish to Internet Archive covers pages and all public post types, runs in the background, and records each result in a post list column.
- Web Monetization uses the current `<link rel="monetization">` tag with a wallet address; $ payment pointers are converted.
- Security: removed a REST route that let any logged-in user read ISCN data of any post.
- No longer raises the timeout of every HTTP request on the site to 100 seconds.
- Tested with WordPress 7.2. Requires WordPress 6.6 and PHP 7.4.

= 4.0.0 =

**FINAL LEGACY VERSION - READ-ONLY MODE**

This is the **FINAL VERSION** of the LikeCoin WordPress plugin before the transition to 3ook.com. This version removes publishing capabilities and serves as a read-only legacy version.

**BREAKING CHANGES:**
- **REMOVED**: All NFT publishing and ISCN registration features
- **REMOVED**: Matters.news integration
- **READ-ONLY MODE**: No new content can be published to blockchain
- **LEGACY STATUS**: This is the last version before 3ook.com transition

**WHAT STILL WORKS (Legacy Features):**
- Display control for existing LikeCoin buttons and NFT widgets
- ISCN ID and Arweave ID metadata updates for existing posts
- Liker ID assignment (legacy functionality)
- Internet Archive integration and backup functionality
- Web monetization and payment pointer features

**LEGACY MAINTENANCE:**
- Existing content and widgets remain fully functional
- Portfolio access maintained at liker.land
- All display settings and configurations preserved
- No new features will be added to this version

**WHAT'S NEXT:**
The next major plugin version will be the 3ook.com version with new functionality:
- Book collection displays from 3ook.com
- Book recommendation features
- Enhanced discovery and community tools
- Full EVM blockchain integration

**IMPORTANT NOTES:**
- This is a **maintenance/legacy version only**
- No new blockchain publishing capabilities
- Existing users can continue managing current content
- Future 3ook.com features will be in a new major plugin version release

= 3.3.0 =

- Remove matters integration. We will develop new features with matters after LikeCoin is migrated to EVM chain.
- Fix a security vulnerability that might allow contributors to access arbitrary file on host. Now only images under the WordPress upload directory will be processed and uploaded to Arweave when the post is published on decentralized storage.

= 3.2.0 =

- Show widget from [likecoin] shortcode even if widget display is disabled

= 3.1.3 =

- Fix metabox js not enqueued properly


= 3.1.2 =

- Fix undefined restful API path issue
- Fix duplicated import of sidebar js

= 3.1.1 =

- Update NFT Widget block icons
- Allow overriding ISCN related post metadata in sidebar

= 3.1.0 =

- Migrate to app.like.co for the whole publishing flow.
- Add Writing NFT Widget, Writing NFT Widget (Mini) and Writing NFT Collect Button blocks in Gutenberg editor.

= 3.0.6 =

- Add widget settings in editor sidebar. Please allow per post widget settings in plugin advanced settings first.

= 3.0.5 =

- Fix too many tags error when submitting post to matters.

= 3.0.4 =

- Fix invalid array index access when post images contain redirect
- Mitigate API crash when PHP DOM extension is not installed. Note that DOM extension is required for image upload to work properly when publishing.

= 3.0.3 =

- Add newsletter section in getting started and about page
- Add welcome notice on plugin activation

= 3.0.2 =

- Update Web3Press icon
- Fix admin setting checkbox layout
- Update sidebar wordings and icons
- Improve admin setting menu navigtion experience

= 3.0.1 =

- Fix plugin name was not replaced in metabox and sidebar

= 3.0.0 =

- Web3Press is now the new name for LikeCoin WordPress Plugin

= 2.8.5 =

- Fix a case where published post cannot be updated when auto publish to Matters.news is enabled
- Fix an issue where ISCN ID is not updated after published
- Support updating NFT Class ID in ISCN publish flow
- Update query string format in app.like.co NFT portal

= 2.8.4 =

- Fix broken action links in plugins page
- Auto redirect to Getting Started page on activation
- Add feedback form on deactivation

= 2.8.3 =

- Update getting start page and tutorial video
- Improve UI layout in admin pages
- Add likecoin html meta tags to posts
- Add likecoin and open graph html meta tags to posts on decentralized storage

= 2.8.2 =

- Add auto publish to Internet Archive
- Simplify publish setting page


= 2.8.1 =

- Fix LikeCoin button not shown when option is set to post only.

= 2.8.0 =

- Redesign simplified plugin settings pages
- Remove site Liker ID override feature

= 2.7.1 =

- Add web monetization to revamped other setting page

= 2.7.0 =

- Add license field when publishing to ISCN
- Remove matters and IPFS column from post list
- Remove web monetization settings
- Move ISCN badge option into main setting page
- Move Liker ID settings into a single setting page
- Simplify editor sidebar layout
- Update copywriting

= 2.6.4 =

- Improve support to WordPress < 5.7
- Add ISCN update from metabox
- Fix an issue where non character image name might cause Arweave upload error

= 2.6.3 =

- Improve feature image and general image upload reliablity when uploading to Arweave.

= 2.6.2 =

- Change LikeCoin button iframe size for NFT widget support
- Reorganize LikeCoin button/NFT widget display settings to allow enabling site LikeCoin button without forcing site Liker ID

= 2.6.1 =

- Improve Writing NFT minting UX. Support postMessage NFT class ID update event when minting Writing NFT

= 2.6.0 =

- Add Writing NFT Support

= 2.5.7 =

- Fix issue with login to matters

= 2.5.6 =

- Refactor restful API
- Use ISCN ID as key for LikeCoin button if exists
- Fix ISCN description would be missing if excerpt is not set
- Move Web Monetization into Other Settings

= 2.5.5 =

- Use custom excerpt as description if available
- Fix ISCN information was not passed correctly to widget
- Fix ISCN description might contain HTML escape code
- Fix strange NaN/0 in sidebar UI
- Fix site LikeCoin button display setting was not respect if per post setting is enabled
- Fix broken layout in LikeCoin button setting
- Add plugin information in iscn record note

= 2.5.4 =

- Add update function to DePub, you can now update metadata in ISCN after a post is updated.
- Fix ISCN title might contain esacpe string when using DePub
- Fix LikeCoin button default display behaviour. Now after setting a LikerID and without explicitly disable LikeCoin button, it will default to display.
- Fix unable to see Matters and ISCN column name when using filtering in admin post list page

= 2.5.3 =

- Fix metabox DePub does not work
- Fix Arweave ID not updated after submission
- Use app.like.co for all ISCN popup
- Add featured image into DePub post

= 2.5.2 =

- Fix DePub did not use latest post information.

= 2.5.1 =

- Revamp ISCN publising flow with new iscn-ar widget
- Improve publishing UX and performance for metabox and sidebar
- Fix issue with Matters draft saving and auto image uploading
- Improve Matters auto draft/publish performance
- Allow user with post editing right to set their own LikeCoin button LikerID
- Update ISCN badge link to app.like.co ISCN viewer
- Known issue: Distribution subpanel in post editor sidebar does not reflect actual Matters auto-publish settings
- Known issue: LikeCoin button per post setting does not work in post editor sidebar

= 2.5.0 =

- Revamp post editor interface and publishing flow
- Add Gutenberg siderbar for DePub.

= 2.4.6 =

- Fix confusing default select in LikeCoin button and ISCN badge display settings

= 2.4.5 =

- Fix matters publish settings does not work

= 2.4.4 =

- Added error message when ISCN widget popup is blocked by browser
- Allow re-triggering popup widget after refresh

= 2.4.3 =

- Improved user experience for Arweave and ISCN submission
- Fix broken admin settings links
- Fix ISCN button was not available if Matters options are not enabled
- Fix missing i18n string
- Added ISCN description


= 2.4.2 =

- Fix handling of files already exist Arweave
- Fix restful API error handling
- Fix parsing of post image src with querysring

= 2.4.1 =

- Fix invalid error notice in post editor
- Fix wrong license in ISCN for Arweave integration

= 2.4.0 =

- Integrate upload to Arweave + ISCN feature

= 2.3.1 =

- Fix matters CORS issue

= 2.3.0 =

- Revamp plugin admin pages

= 2.2.2 =

- Fixed an issue where matters publish status won't auto refresh when entering post editor

= 2.2.1 =

- Support url field in ISCN widget

= 2.2.0 =

- Add ISCN status column in post list
- Support ISCN FoTan upgrade

= 2.1.2 =

- Fix buggy LikeCoin button display logic

= 2.1.1 =

- Add display of ISCN badge in posts submited to ISCN testnet.
- Simplify Matters and IPFS column in admin panel post list.
- Fix a bug that affects parsing of post tags to ISCN transaction.

= 2.1.0 =

- Add publish to ISCN testnet feature

= 2.0.8 =

- Fix "Illegal string offset 'matters_id'" error
- Fix invalid noopener syntax

= 2.0.7 =

- Add refresh publish status button in post metabox
- Add Web Monetization setting

= 2.0.6 =

- Add Matters and IPFS status display in metabox and post management list
- Add class to LikeCoin button <figure> to allow CSS customization

= 2.0.5 =

- Fix LikeCoin button size issue in Twenty Twenty-One

= 2.0.4 =

- Fix Matters session expiration message is unreadable
- Sync post tags to Matters

= 2.0.3 =

- Unify Matters.news brand name
- Improve Matters publish support for classic editor
- New option to add post link in footer when publishing

= 2.0.2 =

- Fix publish to matters checkbox status does not display properly

= 2.0.1 =

- Fix typo in matters.news description
- Fix users' LikeCoin button setting cannot be updated

= 2.0.0 =

- Try to fix title encoding issue when saving draft to matters
- Fix cannot save draft to matters when publishing article
- Improve formatting of matters ID display
- Add short introduction on matters.news

= 2.0.0-b.2 =

- Add display of current matters ID in settings
- Add sponsor information

= 2.0.0-b.1 =

- Add publish to matters function beta

= 1.3.3 =

- Add become civic liker button and update help url

= 1.3.2 =

- Add liker-id param in [likecoin] shortcode
- Rename Like Rewards banner to LikeCoin button

= 1.3.1 =

- Use LikeCoin wallet when updating user info.

= 1.3.0 =

- Allow user to input Liker ID directly
- Remove Metamask related code

= 1.2.4 =

- Fix Like Rewards banner not showing when using site Liker ID

= 1.2.3 =

- Add shortcode [likecoin] for displaying Like Rewards banner

= 1.2.2 =

- Fixes options in metabox did not follow current config

= 1.2.1 =

- Fixes Android Facebook Browser stuck in redirect issue
- Inject sandbox attributes in iframe only in AMP mode

= 1.2.0 =

- Support Metamask privacy mode

= 1.1.7 =

- Update names and branding
- Do not display Like Rewards banner in password-protected post

= 1.1.6 =

- Remove button referrer when in preview mode

= 1.1.5 =

- Support AMP plugin in paired/native mode

= 1.1.4 =

- Support new LikeButton setting available like.co
- Better compatibility with old php versions
- Add action shortcut to help and settings links

= 1.1.3 =

- Better support for page builder like elementor and beaver
- Fine-tune LikeButton display priority and default display option

= 1.1.2 =

- Fix localization not working

= 1.1.1 =

- Fix typos

= 1.1.0 =

- Add LikeCoin Plugin Settings page
- Add site LikeButton functionality
- UI revamp

= 1.0.2 =

- Minify JS
- Update localizations

= 1.0.1 =

- Add localization headers

= 1.0 =

- Initial release

== Upgrade Notice ==

= 5.0.0 =
The retired LikeCoin button, ISCN badge and Writing NFT widgets are removed and no longer shown. Adds the 3ook.com Book block, a book in every post, and referral links.
