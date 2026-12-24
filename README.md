# Grades.com Reviews for ProcessWire

Show your Google reviews and reviews from other sites on your ProcessWire site with a Grades.com review widget, added
from a template or with a shortcode in page content. Reviews update on their own, so new reviews appear without
editing your pages.

![Grades.com review carousel widget: Google review cards with star ratings and a 4.1 average from 260 reviews](https://raw.githubusercontent.com/smart-sites/grades-reviews-processwire/main/assets/screenshot.png)

## Layouts

Choose the design in Grades.com; the plugin shows whichever one you pick:

- Rating badge
- Review button
- Carousel
- Grid
- List with replies
- Spotlight quote
- Floating badge

See them all at [grades.com/widgets](https://www.grades.com/widgets).

## Requirements

- ProcessWire 3
- A Grades.com plan with Review Widgets (Starter and up)

## Installation

1. Download the latest release and unzip it into `site/modules/GradesReviews`.
2. In the admin, go to Modules > Refresh, then install "Grades.com Reviews".

## Setup

1. In Grades.com, open [Review Widgets](https://my.grades.com/review-widgets), choose a design and copy its code.
2. In the module settings (Modules > Configure > GradesReviews), paste the code into "Default widget code" and save.
3. Add `[grades-widget]` to the text of any page, or print the widget from a template.

## Shortcode

```
[grades-widget]
[grades-widget type="grid"]
[grades-widget type="carousel" key="YOUR_WIDGET_KEY" theme="dark"]
```

With no attributes it shows the default widget. `type` is the layout (`layout` works too) and `key` is the widget key;
a shortcode that gives only one of the two takes the other from the default widget. Any other setting in the embed code
can be given the same way, without the `data-` prefix. The shortcode is replaced in the output of front-end pages and
the loader is added once, before `</body>`. Turn the shortcode off in the module settings if you only use templates.

## Template

```php
echo $modules->get('GradesReviews')->render();
echo $modules->get('GradesReviews')->render(['type' => 'carousel', 'key' => 'YOUR_WIDGET_KEY']);
echo $modules->get('GradesReviews')->render($page->widget_code);
```

With no argument it shows the default widget. A string is read as pasted embed code, for example from a textarea
field, so each page can have its own widget.

## Tests

```
php tests/WidgetCodeTest.php
PROCESSWIRE_CORE=/path/to/processwire/wire/core php tests/ModuleTest.php
```

`ModuleTest.php` runs the module on the ProcessWire core classes.

## Privacy and security

Only the widget's settings (the `data-*` attributes of the widget element) are used from pasted code. Scripts, styles
and any other markup in the pasted code are never printed, and every value is escaped.

The page loads the Grades.com loader (`https://app.grades.com/embed/widget.js`), and the visitor's browser loads the
widget from app.grades.com. The loader sets no cookies.

No API key is needed. The key in the widget code is a publishable key that only reads public reviews.

## Support

- Integrations: [grades.com/integrations](https://www.grades.com/integrations)
- Help: support@grades.com
- Bugs: [GitHub issues](https://github.com/smart-sites/grades-reviews-processwire/issues)

## License

MIT; see `LICENSE`. The widget loaded from app.grades.com is part of the Grades.com service and is covered by the
[Grades.com Terms](https://www.grades.com/terms), not by this license.
