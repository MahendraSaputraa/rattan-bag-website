---
name: "Bali Beli Handycraft — Design System"
description: "Quiet, editorial, and tactile design system for a family-run Balinese handwoven rattan bag catalog."
---

## Overview

Bali Beli Handycraft is a quiet, editorial product catalog for a family-run Balinese workshop crafting handwoven rattan and ata bags. Inspired by Aesop's architectural restraint and the warmth of an artisan studio, the interface lets natural photography and generous whitespace lead while keeping UI chrome minimal and grounded.

The visual language is strictly flat and unhurried: warm cream surfaces, rattan-toned dividers, and dark earth-brown typography. There are no shopping carts, checkouts, user accounts, star ratings, or promotional badges—every interaction leads calmly toward browsing the collection or contacting the owner directly via WhatsApp.

## Colors

The palette uses five exact tones in a 60 / 30 / 10 proportion—roughly 60% warm cream grounds, 30% rattan and sand tones, and 10% deep earth brown—with crisp white reserved exclusively for text on filled primary buttons.

- **Surface & Surface Alt:** `#FFFBF5` serves as the main canvas; `#F3E9DC` provides subtle tonal separation for alternate editorial bands such as the reseller section.
- **On-Surface & Footer:** `#4A2F1B` anchors all primary text, headings, and the full-bleed footer, where cream (`#FFFBF5`) carries all footer copy.
- **Primary & On-Primary:** `#8B5E3C` is used for filled primary buttons (with `#FFFFFF` text), inline text links, and the subtle `"Habis"` out-of-stock label.
- **Accent:** `#C8A27A` is reserved for 1px hairline rules, header bottom borders, and quiet structural dividers.

```yaml
colors:
  surface: "#FFFBF5"
  surface-alt: "#F3E9DC"
  on-surface: "#4A2F1B"
  primary: "#8B5E3C"
  on-primary: "#FFFFFF"
  accent: "#C8A27A"
  footer: "#4A2F1B"
  on-footer: "#FFFBF5"
```

## Typography

Typographic contrast replaces decorative containers. **Fraunces**, a soft, warm editorial serif, sets the voice for display and section headings with tight line height. **Plus Jakarta Sans** handles all navigation, body copy, product titles, prices (`tabular-nums`, medium weight), and UI controls. Every display or headline level above `32px` defines a `-mobile` counterpart.

```yaml
typography:
  display-xl:
    fontFamily: "Fraunces"
    fontSize: 92px
    fontWeight: 400
    lineHeight: 96px
    letterSpacing: -2px
  display-xl-mobile:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.5px
  display-story:
    fontFamily: "Fraunces"
    fontSize: 80px
    fontWeight: 400
    lineHeight: 86px
    letterSpacing: -1.5px
  display-story-mobile:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.5px
  display-lg:
    fontFamily: "Fraunces"
    fontSize: 56px
    fontWeight: 400
    lineHeight: 62px
    letterSpacing: -1px
  display-lg-mobile:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.5px
  display-page:
    fontFamily: "Fraunces"
    fontSize: 72px
    fontWeight: 400
    lineHeight: 78px
    letterSpacing: -1.5px
  display-page-mobile:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.5px
  display-legal:
    fontFamily: "Fraunces"
    fontSize: 64px
    fontWeight: 400
    lineHeight: 70px
    letterSpacing: -1.5px
  display-legal-mobile:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.5px
  display-md:
    fontFamily: "Fraunces"
    fontSize: 52px
    fontWeight: 400
    lineHeight: 58px
    letterSpacing: -1px
  display-md-mobile:
    fontFamily: "Fraunces"
    fontSize: 30px
    fontWeight: 400
    lineHeight: 36px
    letterSpacing: -0.5px
  headline-xl:
    fontFamily: "Fraunces"
    fontSize: 40px
    fontWeight: 400
    lineHeight: 48px
    letterSpacing: -0.5px
  headline-xl-mobile:
    fontFamily: "Fraunces"
    fontSize: 28px
    fontWeight: 400
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Fraunces"
    fontSize: 36px
    fontWeight: 400
    lineHeight: 44px
    letterSpacing: -0.5px
  headline-lg-mobile:
    fontFamily: "Fraunces"
    fontSize: 26px
    fontWeight: 400
    lineHeight: 32px
    letterSpacing: -0.25px
  headline-legal:
    fontFamily: "Fraunces"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 40px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Fraunces"
    fontSize: 22px
    fontWeight: 400
    lineHeight: 30px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 24px
    fontWeight: 500
    lineHeight: 32px
    letterSpacing: 0px
  title-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 500
    lineHeight: 24px
    letterSpacing: 0px
  body-reading:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 400
    lineHeight: 32px
    letterSpacing: 0px
  body-xl:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 400
    lineHeight: 31px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 28px
    letterSpacing: 0px
  body-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 15px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0.2px
  label-caps:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 2px
  label-sm:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 13px
    fontWeight: 500
    lineHeight: 18px
    letterSpacing: 0.2px
```

## Layout & Spacing

Desktop layouts use a **Fixed-Max-Width Grid** (`max-w-[1200px]` centered) with generous `64px` horizontal page margins and `96px` vertical section rhythm, or `1440px` editorial layouts with `80px` horizontal margins and `140px` vertical section spacing. Mobile layouts (`390px`) collapse multi-column grids to a single column with `20px` horizontal margins and `56px` section spacing. The hero uses an asymmetric two-column split where the tall product photograph extends slightly to overlap the top edge of the following section.

```yaml
spacing:
  gutter-xs: 8px
  gutter-sm: 16px
  gutter-md: 24px
  gutter-lg: 32px
  gutter-xl: 48px
  section: 96px
  section-lg: 120px
  section-xl: 140px
  section-mobile: 56px
  page-margin: 64px
  page-margin-xl: 80px
  page-margin-mobile: 20px
```

## Elevation & Depth

This system is strictly flat. No drop shadows, blurs, glassmorphism, or glowing layers are used anywhere. Depth and hierarchy are achieved solely through generous negative space, asymmetric photography overlap in the hero, 1px hairline borders in `#C8A27A`, and tonal shifts between `#FFFBF5`, `#F3E9DC`, and the `#4A2F1B` footer.

## Shapes

Corners are crisp and architectural, using either sharp `0px` edges (for editorial photography frames and dividers) or a restrained `4px` radius for buttons. Pill shapes and large rounded corners are strictly avoided.

```yaml
rounded:
  none: 0px
  sm: 4px
  DEFAULT: 4px
```

## Motion & Micro-interaction

Interactions are quiet and immediate. Text links and button states shift opacity or color smoothly without layout movement or decorative bounce.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: ease-out
  image-hover:
    duration: 300ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
```

## Voice & Content Strategy

Copy is written in natural, understated Indonesian, speaking directly like a Balinese family workshop rather than an e-commerce marketer.

- **Tone:** Calm, grounded, honest, and specific to Balinese craft (ata, rotan, anyaman tangan).
- **Avoid:** Marketing buzzwords ("Elevate your style", "Discover the magic"), urgency banners, star ratings, testimonials, emojis, or decorative icons.
- **Pricing & Stock:** Prices use Indonesian Rupiah format (`Rp 185.000`) in `Plus Jakarta Sans` medium weight with `tabular-nums`. Out-of-stock items display only the quiet text `Habis` in `#8B5E3C` beside the price.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`

## Do's and Don'ts

- **Do** let 4:5 product photography and whitespace carry the page.
- **Do** keep product cards to photo, product name, price (plus `Habis` only when out of stock), with the entire card acting as a single link.
- **Don't** use gradients, glassmorphism, drop shadows, emojis, decorative icons, badges, pills, chips, ribbons, or centered hero + two buttons layouts.
- **Don't** add cart, checkout, login, search, or review features.
