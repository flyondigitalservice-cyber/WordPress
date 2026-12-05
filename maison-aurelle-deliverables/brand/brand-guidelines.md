# Maison Aurelle — Brand guidelines

*Fine jewellery, Paris. Since 1994.*
Maison Aurelle is a fictional brand created for this theme. All names, people and copy are invented.

---

## 1. Story

Maison Aurelle was founded in 1994 by Hélène Aurelle, a setter trained in the workshops around the
Palais-Royal. She began with a single bench, a loupe and one conviction: **a jewel is finished only when it disappears
into the person who wears it.**

The maison still works that way. Each piece is drawn by hand, carved, cast and set by a single master
jeweller, who signs the inside of the shank when the work is done. It uses recycled gold and platinum and
responsibly sourced diamonds, and makes fewer jewels, more slowly.

**Positioning.** Contemporary Parisian fine jewellery, quietly luxurious and editorial. It sits between heritage
houses and minimalist direct-to-consumer brands: atelier-made and personal, never loud.

**Brand idea.** *Jewels that hold the light.* It is about light, lightness and lasting value.

### Collections

| Collection | Idea | Signature cues |
|---|---|---|
| **Lumière** | Diamonds, weightless | Knife-edge bands, claws drawn to a point, hidden halos |
| **Sillage** | Gold that moves like silk | Fluid chains, domes, twisted hoops |
| **Aube** | For the bride, and after | Pavé halos, pearls, champagne diamonds, rose gold |
| **Héritage** | Archive forms, redrawn | Signets, huggies, engraved details |

## 2. Logo

- **Primary wordmark.** MAISON AURELLE in Cormorant Garamond Medium, tracked at +260, above a fine
  rule framing FINE JEWELLERY in Jost, tracked at +420. The file has outlined paths, so it needs no font. `logo-wordmark.svg`
- **Secondary mark.** The monogram "A" in a double ring, with a small diamond at the zenith (the "point of
  light"). Use it for favicons, social avatars, seals, packaging closures and the ring-box lid. `logo-mark.svg`, `logo-mark.png`
- **Colour.** The marks use `currentColor`. Use Ink (#1f1d1b) on light grounds and Parchment
  (#efe8dc) on Night; gold foil is for packaging only.
- **Clear space.** Keep space equal to the height of the "A" on every side. **Minimum size:** wordmark 120 px or 30 mm
  wide; monogram 24 px or 8 mm.
- **Don't** recolour the mark in bright colours, add effects, stretch it, re-track the letters or place it over busy imagery.

## 3. Colour

| Name | Hex | Role |
|---|---|---|
| Ivory | `#f7f3ec` | Primary background |
| Parchment | `#efe8dc` | Alternate sections, cards |
| Sand | `#e3d8c6` | Lines, subtle fills |
| Champagne | `#c9b48a` | Accents on dark grounds |
| Muted gold | `#a8895a` | Brand accent, icons, rules (decorative, not for small text) |
| Gold text | `#7f6440` | Accessible gold for eyebrows and small type on ivory (contrast 5.0:1) |
| Taupe | `#6b635a` | Secondary text (5.4:1 on ivory) |
| Ink | `#1f1d1b` | Primary text, buttons |
| Night | `#191817` | Footer, hero, signature sections |

Use roughly 70% ivory and parchment, 20% ink and night, and 10% gold. Gold is a highlight, never a fill.
The five core colours (background, surface, text, accent, dark) can be edited in **Appearance › Customize › Colors**.

## 4. Typography

| Role | Typeface | Use |
|---|---|---|
| Display | **Cormorant Garamond** 400/500, roman and italic | Headlines, product names, prices in the bag, quotes |
| Text & UI | **Jost** (variable 100–900, used at 380–500) | Body, navigation, buttons, labels |

Both typefaces are open-source (SIL OFL 1.1) and self-hosted in the theme, with no third-party font requests.

- Headlines use sentence case with tight leading (1.0–1.1). Italic is for one emphasised word or a signature line.
- Eyebrows and buttons are in uppercase Jost 500 at 11–12 px, tracked +160 to +240.
- Body text is 16 px, leading 1.7, and paragraphs are at most about 70 characters wide.

## 5. Voice

The voice is that of a jeweller talking across the bench: warm, precise and unhurried.

- **Precise.** Give carats, millimetres and claw counts. Specifics are the luxury.
- **Quiet.** No exclamation marks, no "must-have", no false urgency.
- **Human.** Talk about hands, light and moments, not "products".
- **Short.** Sentences carry a single idea.

| Instead of | Write |
|---|---|
| "Shop our stunning must-have rings now!" | "Rings, drawn to let the stone float." |
| "Add to cart" | "Add to bag" |
| "Free shipping" | "Complimentary insured delivery" |
| "Error: invalid email" | "Please check your email address." |

## 6. Packaging direction

- **Coffret.** A rigid two-piece box in uncoated ivory board (Gmund Cotton or similar), with the monogram blind-debossed
  on the lid and a fine muted-gold foil rule on the band.
- **Ring box.** Matte night lacquer, a parchment suede interior and the monogram foiled on the lid in champagne.
- **Pouch.** Undyed organic cotton with a drawstring in ivory grosgrain.
- **Ribbon.** Ivory grosgrain closed by a wax seal in muted gold, carrying the monogram.
- **Card.** A hand-written note on letterpress card, with the certificate and care guide in a slim parchment folder.
- **Shipping.** Plain outer carton with no branding (for security), and recycled tissue inside.
- **Sustainability.** FSC board and plastic-free materials. Boxes are designed to be kept.

## 7. Photography

See `IMAGE-BRIEF.md` for the full shot list, sizes and replacement workflow. In short:

- Use soft directional daylight on ivory, sand or silk, with an occasional deep night ground.
- Shoot four frames per product: hero, detail, three-quarter view and on skin or night ground.
- Keep metal true to life and diamond fire natural. No text in images.

## 8. Asset list

```
logo-wordmark.svg   primary wordmark (outlined, currentColor)
logo-mark.svg       monogram (vector)
logo-mark.png       monogram 512 px, transparent
brand-sheet.png     one-page overview (marks, palette, type)
placeholder.webp    neutral product placeholder
fonts/              Cormorant Garamond + Jost WOFF2 with OFL licences
```
