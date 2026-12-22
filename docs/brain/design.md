# Design

**Idea:** a well-kept jastip counter. The logo's orange and navy, warm paper, and the *nota* every Indonesian shopper knows.

This describes the redesign branch. Before it is merged, `main` still has the grey starter look.

| Part | Rule |
|---|---|
| Colours | In `resources/css/app.css`. The `zinc` scale is overridden: 50–200 is warm paper, 500–950 is the logo's navy. Flux follows by itself, so never write hex colours in a view |
| Orange | `brand` (#ff8a1f) is for fills, always with **navy** text on it (6:1). White on orange fails contrast. For orange text use `accent-content` |
| One orange button | The next step on a page is orange. Other buttons are outlined |
| Font | Plus Jakarta Sans, from Bunny Fonts through `vite.config.js`. Headings 700–800 |
| `card` | White panel with a thin border |
| `nota` in `nota-shadow` | Torn receipt. Only for an order: checkout, order page, home page example |
| `nota-line` | Dashed divider inside a nota |
| `tape` | Striped parcel tape along the edge of navy areas. Once per page |
| Touch | Buttons and links at least 44 px high (`h-11!`). Most buyers are on a phone |
| Motion | One: the receipt "prints" on the home page. Off when the visitor prefers reduced motion |
| Icons | Flux's Heroicons. No emoji |

Check each page at 390 px and 1280 px wide, in light and dark.

## Pictures that would help

- Real product photos: square, at least 800 × 800 px. The demo ones are drawings.
- One photo of a real seller packing orders, landscape, at least 1600 px wide, for the home page.
- The logo without its navy box, as SVG, and a 1200 × 630 px picture for link previews.
