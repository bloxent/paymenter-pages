# Pages for Paymenter

Own pages, a blog, a help centre and richer product pages for your shop, found by search engines, without writing code. By Bloxent, part of Zrzur.

<!-- cover -->
![Pages for Paymenter: help, news and pages without a file](art/cover.png)
<!-- /cover -->

- **Fifteen parts** to build a page from: opening, text, picture, cards, numbers, products with real prices, questions, table and more. Move them, copy them, hide them.
- **Pages, posts and help**, each in as many languages as you like. The visitor gets theirs.
- **Links** in the menu and at the foot of the shop, with groups and order.
- **Old addresses** keep working: when a page moves, visitors are sent to the new place.
- **Below each product** the same parts: questions, pictures, a table. Build it once, it stands on the product's page.
- **Search engines, page by page:** one list of every address of your shop, products too, with title, text and picture for each language, and what is still missing. Products say their price and stock in the way machines read.
- **Sitemap, feed and a plain list for answering programs** (`/llms.txt`), always up to date.
- **Comments** below posts: shown at once or after you looked, with answers from your team.
- **Short links** like `yourshop.com/go/summer`, with an end, a limit, a password, a QR code, and visits by day and site. Nothing about people is kept.
- **A first tour** for new customers, step by step across the page. One is ready in seven languages.
- **A picture library**: use a picture again, see where it stands, delete what stands nowhere.
- **Earlier versions**: the last twenty of each page, back with one press.
- For everybody, for customers, or only for you until it is ready.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Help pages with a search

In groups, with a search that finds words inside the pages.

![The help pages of a shop](art/page.webp)

### One page

Text, pictures, steps. At its end people say whether it helped.

![One help page](art/one.webp)

### Below a product

Numbers, questions, pictures: the parts of a page, on the page of the product.

![A product page with numbers and questions below it](art/product.webp)

### Every address, as search engines see it

What has a good title and text, and what still needs one.

![The list of addresses with their state](art/search.webp)

### The first tour

New customers see once where everything is.

![The first step of the tour on the dashboard](art/tour.webp)

### Short links

How many came, on which day, and from which site.

![The visits of a short link](art/short.webp)

### Your pictures

Used again with one press. What stands nowhere can go.

![The picture library](art/library.webp)

### All pages in one list

Help, news and pages of any kind, for each language.

![The list of pages](art/list.webp)

### Write a page

Made of blocks. See it before others do.

![The form for a new page](art/new.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install pages` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentPages`.
2. Turn on **Pages**. In the admin area you find *Pages*: pages, menu and footer, old addresses, search engines, comments, short links, pictures and tours.
3. Tours: press *The ready tour*, then switch on the languages you want.

Tried with Paymenter 1.6.3.

## Good to know

- Addresses that Paymenter needs itself cannot be taken.
- Removing the extension deletes its tables, so also your pages.
- A title and a text help search engines to understand a page. No extension can promise a place in their list.
- Short links do not count programs that only check a link. Somebody who hides that they are a program is counted.
- Not tried: how a real search engine shows the pages, because that needs a shop on the internet.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
