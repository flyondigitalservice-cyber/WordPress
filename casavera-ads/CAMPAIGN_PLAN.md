# Casa Vera — Paid Ads Campaign Plan (Meta: Instagram + Facebook)

> Assumptions to confirm before launch: market = Dubai / UAE, offer = **free home visit & measurement**, contact = WhatsApp. Budgets below are starting suggestions in AED — adjust to your spend.

---

## 1. Campaign structure

| Level | Setting |
|---|---|
| **Campaign** | `CV_Leads_HomeVisit_Dec26` · Objective: **Leads** (Instant Form) *or* **Engagement → Messages** (WhatsApp click-to-chat) · Advantage+ campaign budget ON |
| **Budget** | Start **AED 150/day** for 7 days (learning phase), then scale winning ad set +20% every 3 days |
| **Placements** | Advantage+ placements (Reels, Stories, Feed) — creatives supplied in 9:16, 4:5 and 1:1 |
| **Schedule** | Always-on; review every Monday |

### Ad sets

| Ad set | Audience | Creatives | Budget share |
|---|---|---|---|
| **AS1 — Homeowners · Blinds** | Dubai + Sharjah + Abu Dhabi, 28–60, interests: interior design, home improvement, smart home, villas, real estate, IKEA, Home Centre, Pottery Barn | Static A, B, D · Video VA1 | 40% |
| **AS2 — Homeowners · Curtains** | Same geo, 28–60, interests: luxury goods, home décor, interior styling, recently moved (Life events) | Static C · Video VA2 · Static F | 35% |
| **AS3 — Commercial / Offices** | Dubai, 30–60, job titles: facility manager, office manager, interior designer, fit-out, property manager | Static E · Reel 06 (office) | 10% |
| **AS4 — Retargeting** | Video viewers 50%+ (30 days), IG/FB engagers (60 days), website visitors (if Pixel installed) | Static F (trust) · Video VA3 | 15% |

Exclude: existing customers list (upload phone numbers as Custom Audience) and leads from the last 30 days.

---

## 2. Creatives (in this folder)

### Static ads — `static/` (each in 1:1, 4:5, 9:16)
| ID | Concept | Headline on image |
|---|---|---|
| A | Before / After motorized blinds | Same window. One touch. |
| B | Day & night zebra blinds | Light or privacy? One pull. |
| C | Tailored curtains | Curtains made for your windows |
| D | Skylight & roof shades | Beat the heat from above |
| E | Folding doors | Turn one room into two |
| F | Trust / our team (checklist) | Measured, made & installed by our team |

### Video ads — `video/` (15s, 9:16, original royalty-free music)
| ID | Concept | Hook (first 2s) |
|---|---|---|
| VA1 | Motorized blinds | Same window. One touch. |
| VA2 | Luxury curtains | Your windows deserve better curtains |
| VA3 | Behind the scenes (trust) | This is how we install at your home |

The 8 longer reels in `../casavera-reels/` can also run as ads (best: 01, 05, 07).

---

## 3. Ad copy

### Primary text (pick 3 per ad for Dynamic/Advantage+ creative)

**P1 — Transformation**
Same window, totally different room ✨ Casa Vera makes motorized blinds, curtains and shades to measure for UAE homes — and our own team installs them.
👉 Book your free home visit & measurement today.

**P2 — Problem / solution**
Too much sun, too little privacy? 🌞 Our made-to-measure blinds and curtains fix glare, heat and privacy in one visit. Free measurement, expert installation, clean finish.

**P3 — Trust**
We protect your floors, measure every window precisely and leave your home spotless. That's the Casa Vera way 🛠️ Curtains · Blinds · Folding doors. Message us for a free home visit.

**P4 — Short (Reels / Stories)**
Curtains & blinds, made to measure 📏 Free home visit — tap to book.

**P5 — Commercial**
Office blinds, partitions and folding doors — measured, supplied and installed by one team 🏢 Get a commercial quote with a free site visit.

### Headlines (≤ 40 chars)
- Book a Free Home Visit
- Made-to-Measure Curtains & Blinds
- Motorized Blinds, Installed Right
- Free Measurement in Your Home
- Turn One Room Into Two

### Descriptions
- Free measurement · Expert installation
- Curtains · Blinds · Folding Doors
- One team, from measuring to finish

### CTA button
- Leads objective → **Get Quote** or **Book Now**
- Messages objective → **Send WhatsApp Message**

### Arabic headline options
- احجز زيارة منزلية مجانية
- ستائر وبلايندز حسب المقاس
- تركيب احترافي بأيدي فريقنا

---

## 4. Lead form (if using Instant Forms)
- Intro: "Get a free home visit & measurement"
- Questions: Full name · Phone (WhatsApp) · Area / community · What do you need? (Curtains / Blinds / Motorized / Folding doors / Office) · Number of windows (1–3 / 4–8 / 9+)
- Form type: **Higher intent** (adds a review step → better-quality leads)
- Thank-you screen: "We'll WhatsApp you within 2 hours to book your visit" + button "Chat on WhatsApp"

---

## 5. Testing plan (first 14 days)
1. **Week 1:** let Advantage+ pick between statics A–F and videos VA1–VA3 inside each ad set. Don't touch for 5–7 days.
2. **Week 2:** turn off creatives with CTR < 0.8% or cost per lead 2× above average. Duplicate the best one with a new hook line.
3. Test **Leads form vs WhatsApp messages** as two campaigns if budget allows (AED 75/day each).

## 6. KPIs to watch
| Metric | Healthy starting target |
|---|---|
| Hook rate (3-sec views ÷ impressions) | > 30% |
| CTR (link) | > 1% |
| Cost per lead / conversation | Benchmark after week 1, then aim to cut 20% |
| Lead → home visit booked | > 35% |
| Home visit → sale | track in a simple sheet |

## 7. Naming convention
`CV_[Objective]_[Offer]_[MonYY]` → `AS[n]_[Audience]` → `[CreativeID]_[Format]_[HookVariant]`
Example: `CV_Leads_HomeVisit_Dec26 / AS1_Homeowners_Blinds / A_1x1_SameWindow`

## 8. Launch checklist
- [ ] Confirm offer (free home visit) and service areas
- [ ] Add phone/WhatsApp to Business page and lead-form thank-you screen
- [ ] Install Meta Pixel / Conversions API on the website (if sending traffic there)
- [ ] Upload existing-customer list for exclusion
- [ ] Upload creatives: statics (all 3 ratios per concept, as one ad with placement asset customization) + videos
- [ ] Set up a lead follow-up routine: reply within 2 hours
