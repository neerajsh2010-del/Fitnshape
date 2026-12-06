# Calculation methodology (also published at /calculation-methodology/)

Systems are never mixed. Master numbers (11, 22…) are reduced to a single digit throughout.

| Calculator | System | Rule |
|---|---|---|
| Driver (Moolank) | Chaldean/Indian school | Day of birth, repeatedly digit-summed to 1–9. 29 → 11 → 2 |
| Conductor (Bhagyank) | Chaldean/Indian school | Sum all digits of DD/MM/YYYY; compound total kept, then reduced. 15/08/1990 → 33 → 6 |
| Name number | Chaldean | A-Z only (accents normalised; spaces, hyphens, apostrophes, digits ignored). 1 AIJQY · 2 BKR · 3 CGLS · 4 DMT · 5 EHNX · 6 UVW · 7 OZ · 8 FP · 9 none. Total = compound; digit-sum = root |
| Kua | Feng Shui (separate) | r = digit-sum of last two year digits, reduced. <2000: M 10−r, F r+5. ≥2000: M 9−r, F r+6; reduce if >9. Kua 5 → M 2, F 8 |
| Lo Shu | Lo Shu | Digits on 4-9-2/3-5-7/8-1-6. Zeros excluded. Repeats counted. Optional: add Driver+Conductor |

**Kua year boundary.** `Li Chun` (default): births before Li Chun use the previous year. Li Chun's day (3–5 Feb) is computed with the standard solar-term formula (`floor(Y·0.2422 + C) − floor((Y−1)/4)`, C = 4.6295 for 1900s, 3.87 for 2000s), verified against 1990, 2000, 2020–2025. It is day-accurate only: on the Li Chun day itself the result carries a warning to check an almanac for the exact hour. `1 January` uses the calendar year.

**Planets** (Indian convention): 1 Sun, 2 Moon, 3 Jupiter, 4 Rahu, 5 Mercury, 6 Venus, 7 Ketu, 8 Saturn, 9 Mars. Western schools use Uranus/Neptune for 4/7 – not implemented.

**Interpretation text** (`data/interpretations.json`) is starter copy written in hedged, traditional language. The numerologist should review and edit it (Admin → Destiny Numerric → Interpretation overrides). The friendship chart used for compatibility observations is one common version; schools differ.
