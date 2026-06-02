#!/usr/bin/env python3
"""
recolor.py — automatically recolor the Impulse theme from a small palette.

Give it 3-5 hex colors. It infers roles (primary / accent / dark-surface /
neutral-text / light-surface) from the colors' lightness & saturation, computes
every paint variable across all three themes (white, light, dark) following
references/color-rules.md, and *programmatically nudges* any text/surface or
button pair that fails WCAG AA until it passes — so the output is accessible by
construction (no dark text on a dark background, ever).

It never uses a vivid/saturated color as a page background; loud colors become
actions/accents. Role inference is printed so you can see (and override) it.

Usage:
    # dry run — print the role mapping + contrast summary, write nothing:
    python3 recolor.py --colors "#ff2d55 #1a1a2e #16213e #e94560 #f5f5f5" \
        --file src/css/helpers/_variables.scss

    # apply (rewrite the file in place):
    python3 recolor.py --colors "#1d4ed8 #f59e0b #0f172a #1e293b #f8fafc" \
        --file src/css/helpers/_variables.scss --apply

    # override any inferred role (hex), e.g. force the primary:
    python3 recolor.py --colors "..." --primary "#1d4ed8" --accent "#f59e0b" \
        --dark-surface "#0f172a" --text "#1e293b" --light-surface "#f8fafc" \
        --success "#2f7d22" --warning "#c20e2a" --file ... --apply
"""

import argparse
import colorsys
import re
import sys

# --- color primitives -------------------------------------------------------

def hex_to_rgb(h):
    h = h.strip().lstrip("#")
    if len(h) == 3:
        h = "".join(c * 2 for c in h)
    return (int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16))

def rgb_to_hex(rgb):
    return "#" + "".join(f"{max(0, min(255, round(c))):02x}" for c in rgb)

def to_hls(rgb):
    r, g, b = (c / 255 for c in rgb)
    return colorsys.rgb_to_hls(r, g, b)  # (h, l, s)

def from_hls(h, l, s):
    r, g, b = colorsys.hls_to_rgb(h, max(0, min(1, l)), max(0, min(1, s)))
    return (r * 255, g * 255, b * 255)

def lighten(rgb, amt):
    h, l, s = to_hls(rgb)
    return from_hls(h, l + amt, s)

def darken(rgb, amt):
    h, l, s = to_hls(rgb)
    return from_hls(h, l - amt, s)

def desaturate(rgb, amt):
    h, l, s = to_hls(rgb)
    return from_hls(h, l, s - amt)

def mix(c1, c2, t):
    return tuple(a + (b - a) * t for a, b in zip(c1, c2))

def composite(fg_rgb, alpha, bg_rgb):
    return tuple(f * alpha + b * (1 - alpha) for f, b in zip(fg_rgb, bg_rgb))

def luminance(rgb):
    def ch(c):
        c = c / 255
        return c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = (ch(x) for x in rgb)
    return 0.2126 * r + 0.7152 * g + 0.0722 * b

def contrast(fg, bg):
    l1, l2 = luminance(fg), luminance(bg)
    hi, lo = max(l1, l2), min(l1, l2)
    return (hi + 0.05) / (lo + 0.05)

def best_text_on(bg):
    """White or near-black, whichever clears AA best on bg."""
    white, black = (255, 255, 255), (17, 17, 17)
    return white if contrast(white, bg) >= contrast(black, bg) else black

def nudge(color, bg, target=4.5, max_steps=60):
    """Shift color's lightness toward the readable end until it clears `target`
    against bg. Darken on a light bg, lighten on a dark bg."""
    if contrast(color, bg) >= target:
        return color
    bg_is_light = luminance(bg) > 0.18
    h, l, s = to_hls(color)
    step = -0.015 if bg_is_light else 0.015
    cur = color
    for _ in range(max_steps):
        l += step
        l = max(0.0, min(1.0, l))
        cur = from_hls(h, l, s)
        if contrast(cur, bg) >= target:
            return cur
        if l <= 0.0 or l >= 1.0:
            break
    return cur

# --- render helpers ---------------------------------------------------------

def hexv(rgb):
    return rgb_to_hex(rgb)

def rgba(rgb, a):
    r, g, b = (max(0, min(255, round(c))) for c in rgb)
    return f"rgba({r}, {g}, {b}, {a})"

# --- role inference ---------------------------------------------------------

def name_color(rgb):
    """A short human name for a color, e.g. 'vivid amber', 'deep navy blue',
    'pale sky blue', 'light grey'. Lets the skill ask 'which is primary?' without
    making the user read hex."""
    h, l, s = to_hls(rgb)
    deg = h * 360
    if s < 0.12:
        base = "grey" if 0.2 < l < 0.85 else ("near-white" if l >= 0.85 else "near-black")
        return base
    hues = [
        (15, "red"), (40, "orange"), (52, "amber"), (66, "yellow"), (95, "lime"),
        (150, "green"), (175, "teal"), (200, "cyan"), (225, "blue"), (255, "indigo"),
        (290, "purple"), (320, "magenta"), (345, "pink"), (361, "red"),
    ]
    base = next(name for edge, name in hues if deg < edge)
    # navy = dark blue/indigo
    if base in ("blue", "indigo") and l < 0.3:
        base = "navy " + base if base == "blue" else "navy"
    if l < 0.2:
        light = "very dark "
    elif l < 0.35:
        light = "deep "
    elif l > 0.85:
        light = "pale "
    elif l > 0.7:
        light = "light "
    else:
        light = "vivid " if s > 0.55 else ""
    return (light + base).strip()


def chroma(rgb):
    return to_hls(rgb)[2]

def lightness(rgb):
    return to_hls(rgb)[1]

def hue(rgb):
    return to_hls(rgb)[0]

# How much of the provided hue a light page surface is allowed to keep, by tint
# level. (lightness target, saturation cap). `none` is the historical behavior —
# wash almost to white. `soft`/`bold` keep a genuinely visible tint, which is what
# people mean by "a soft blue background" or "a pink page". The lightness is still
# treated as a floor that we raise if needed so dark body text clears AA, but dark
# text on any of these stays well above 4.5:1 — the real accessibility work happens
# downstream, where links/buttons/state colors are nudged against whatever surface
# this returns (see build_paints). That's why a bolder surface "just works": the
# pipeline already adapts every foreground to it.
TINT_LEVELS = {
    "none": (0.94, 0.20),
    "soft": (0.92, 0.45),
    "bold": (0.87, 0.92),
}


def make_light_surface(src, text, tint="none", target=4.8):
    """Turn a provided color into a light page surface at the requested tint level:
    keep its hue, pull lightness/saturation into the level's band, then make sure
    dark `text` still clears `target` on it. At `none` this reads as
    near-white-with-a-hint-of-hue; at `bold` it's a real pastel wash."""
    h, _, s = to_hls(src)
    l, s_cap = TINT_LEVELS.get(tint, TINT_LEVELS["none"])
    cand = from_hls(h, l, min(s, s_cap))
    while contrast(text, cand) < target and l < 0.985:
        l += 0.01
        cand = from_hls(h, l, min(s, s_cap))
    return cand


def infer_roles(hexes, ov, tint="none"):
    colors = [hex_to_rgb(h) for h in hexes]
    used = set()

    def take(rgb):
        used.add(rgb_to_hex(rgb))

    def unused():
        return [c for c in colors if rgb_to_hex(c) not in used]

    # --- dark-surface: a genuinely deep color (prefer some chroma = brand depth),
    #     else synthesize a near-black tinted by the palette's dominant hue.
    if ov.get("dark_surface"):
        dark_surface = hex_to_rgb(ov["dark_surface"])
    else:
        darkish = [c for c in colors if lightness(c) < 0.32]
        if darkish:
            dark_surface = min(darkish, key=lightness)
        else:
            base = max(colors, key=chroma)
            dark_surface = from_hls(hue(base), 0.13, min(0.6, chroma(base)))
    take(dark_surface)

    # --- text: a supplied dark color works as body text on light themes; if the
    #     palette has nothing dark enough, SYNTHESIZE a near-black (faintly tinted
    #     toward the dark surface so it feels part of the scheme). Palettes rarely
    #     include black — that doesn't mean we go without one.
    if ov.get("text"):
        text = hex_to_rgb(ov["text"])
    else:
        dark_enough = [c for c in colors if lightness(c) < 0.30]
        if dark_enough:
            text = min(dark_enough, key=lightness)
        else:
            text = from_hls(hue(dark_surface), 0.11, 0.18)  # synthesized near-black
    take(text)

    # --- light-surface: prefer a supplied light color, made usable for dark text
    #     (lighten/desaturate). If none is lightish, synthesize a near-white tint
    #     hinting at the dominant hue. White itself is always the `white` theme bg.
    if ov.get("light_surface"):
        light_surface = make_light_surface(hex_to_rgb(ov["light_surface"]), text, tint)
    else:
        lights = [c for c in colors if lightness(c) > 0.62]
        if lights:
            chosen = max(lights, key=lightness)
            light_surface = make_light_surface(chosen, text, tint)
            take(chosen)
        elif tint == "none":
            light_surface = from_hls(hue(dark_surface), 0.965, 0.16)
        else:
            # No light color to tint, but the user asked for a tinted page. Build
            # the wash from the most saturated brand hue so the tint still reads.
            brand = max(colors, key=chroma)
            light_surface = make_light_surface(from_hls(hue(brand), 0.6, 0.9), text, tint)

    # --- primary: the strongest mid-lightness color among what's left.
    if ov.get("primary"):
        primary = hex_to_rgb(ov["primary"])
    else:
        pool = unused() or colors
        primary = max(pool, key=lambda c: chroma(c) * (1 - abs(lightness(c) - 0.5)))
    take(primary)

    # --- accent: another vivid color with a distinct hue from primary; else a
    #     derived tint of the primary.
    if ov.get("accent"):
        accent = hex_to_rgb(ov["accent"])
    else:
        cands = [c for c in unused() if chroma(c) > 0.2 and abs(hue(c) - hue(primary)) > 0.05]
        accent = max(cands, key=chroma) if cands else lighten(primary, 0.12)
    take(accent)

    # --- secondary: any remaining vivid provided color, so nothing useful is
    #     dropped; used for secondary graphics. Falls back to the accent.
    leftovers = [c for c in unused() if chroma(c) > 0.2]
    secondary = max(leftovers, key=chroma) if leftovers else accent

    return {
        "primary": primary,
        "accent": accent,
        "secondary": secondary,
        "dark_surface": dark_surface,
        "text": text,
        "light_surface": light_surface,
    }

# --- build the full paint set ----------------------------------------------

def build_paints(roles, success_hex=None, warning_hex=None, dark_form_field="light",
                 tint="none"):
    P = roles["primary"]
    A = roles["accent"]
    S = roles.get("secondary", A)
    D = roles["dark_surface"]
    T = roles["text"]
    L = roles["light_surface"]
    WHITE = (255, 255, 255)

    # Heading on light themes: prefer the deep brand surface (navy-style heading),
    # else the body text color. Always dark on light, so AA is easy.
    HEAD = D if lightness(D) < 0.22 else T

    # Primary button — resting (filled on light themes).
    p_text = best_text_on(P)
    # Hover: lighten unless that breaks the white-text pairing; then darken.
    hov = lighten(P, 0.13)
    if p_text == WHITE and contrast(WHITE, hov) < 4.5:
        hov = darken(P, 0.15)
    p_text_hov = best_text_on(hov)
    # Dark-theme inversion: light bg, primary-colored text.
    inv_text = nudge(P, WHITE, 4.5)  # primary readable on a white button

    # Semantic states (deep enough on light, lighter on dark).
    warn_base = hex_to_rgb(warning_hex) if warning_hex else (209, 17, 42)
    succ_base = hex_to_rgb(success_hex) if success_hex else (47, 125, 34)

    def on(theme):
        return {"white": WHITE, "light": L, "dark": D}[theme]

    def link(theme):
        if theme == "dark":
            return WHITE
        return nudge(P, on(theme), 4.5)

    def link_hover(theme):
        if theme == "dark":
            return nudge(lighten(P, 0.4), D, 4.5)
        return nudge(lighten(P, 0.12), on(theme), 4.5)

    def accent_on(theme):
        return nudge(A, on(theme), 3.0)

    paints = {}

    def set3(role, w, l, d):
        paints[role] = {"white": w, "light": l, "dark": d}

    # Foreground panels (cards, sticky-media, form fields) relative to their page.
    # At `none` the surface is near-white, so the historical "swap" (tinted card on
    # the white page, white card on the light page) reads fine. But once the page
    # carries a real tint (`soft`/`bold`), that swap becomes a jarring jump — a bold
    # card on white, a stark-white card on a colored page. So when tinted, derive
    # each panel as a GENTLE offset from its own page instead: a card barely lifts
    # off the surface rather than contrasting with it. box_white sits just off white;
    # box_light is the page tint nudged a touch toward white so it still separates.
    if tint == "none":
        box_white, box_light = hexv(L), hexv(WHITE)
        ff_white = hexv(L)
    else:
        box_white = hexv(mix(WHITE, L, 0.4))   # faint hint of the tint on a white page
        box_light = hexv(mix(L, WHITE, 0.35))  # page tint lifted slightly so the card reads
        # A form field reads best as a clean place to type, so keep it crisp white
        # on the light themes rather than carrying the page tint.
        ff_white = hexv(WHITE)

    # Backgrounds & surfaces
    set3("general-bg", hexv(WHITE), hexv(L), hexv(D))
    set3("general-body-bg", hexv(WHITE), hexv(L), hexv(D))
    set3("general-box-bg", box_white, box_light, rgba(WHITE, 0.1))
    set3("general-box-bg-sticky-media", box_white, rgba(T, 0.07), rgba((0, 0, 0), 0.17))
    # Form fields: RULE — on the dark theme the field stays LIGHT with DARK text
    # (a field reads as an input affordance, not part of the dark surface). This is
    # the default; pass dark_form_field="dark" to opt into a dark field instead.
    if dark_form_field == "dark":
        df = lighten(D, 0.06)
        set3("general-form-field-bg", ff_white, hexv(WHITE), hexv(df))
        set3("text-form-placeholder-text",
             hexv(nudge(T, _parse(ff_white, WHITE), 4.5)), hexv(nudge(T, WHITE, 4.5)),
             hexv(nudge((255, 255, 255), df, 4.5)))
    else:
        set3("general-form-field-bg", ff_white, hexv(WHITE), hexv(WHITE))
        set3("text-form-placeholder-text",
             hexv(nudge(T, _parse(ff_white, WHITE), 4.5)), hexv(nudge(T, WHITE, 4.5)),
             hexv(nudge(T, WHITE, 4.5)))

    # Text
    set3("text-heading", hexv(nudge(HEAD, WHITE, 3.0)), hexv(nudge(HEAD, L, 3.0)), hexv(WHITE))
    set3("text-body", hexv(nudge(T, WHITE, 4.5)), hexv(nudge(T, L, 4.5)), hexv(WHITE))
    set3("text-supertext", rgba(HEAD, 0.8), rgba(HEAD, 0.8), rgba(WHITE, 0.7))
    set3("text-menu-item", hexv(nudge(HEAD, WHITE, 4.5)), hexv(nudge(HEAD, L, 4.5)), hexv(WHITE))
    set3("text-menu-item-hover", hexv(link("white")), hexv(link("light")), rgba(WHITE, 0.7))
    set3("text-menu-item-current-page", hexv(link("white")), hexv(link("light")), rgba(WHITE, 0.7))

    # Links
    set3("text-link", hexv(link("white")), hexv(link("light")), hexv(WHITE))
    set3("text-link-hover", hexv(link_hover("white")), hexv(link_hover("light")), hexv(link_hover("dark")))

    # Actions
    set3("general-action", hexv(P), hexv(P), hexv(P))
    set3("general-action-hover", hexv(hov), hexv(hov), hexv(hov))

    # Primary button
    set3("buttons-primary-bg", hexv(P), hexv(P), hexv(WHITE))
    set3("buttons-primary-bg-hover", hexv(hov), hexv(hov), hexv(hov))
    set3("buttons-primary-text", hexv(p_text), hexv(p_text), hexv(inv_text))
    set3("buttons-primary-text-hover", hexv(p_text_hov), hexv(p_text_hov), hexv(p_text_hov))
    set3("buttons-primary-icon", hexv(p_text), hexv(p_text), hexv(inv_text))
    set3("buttons-primary-icon-hover", hexv(p_text_hov), hexv(p_text_hov), hexv(p_text_hov))
    set3("buttons-primary-border", rgba(WHITE, 0), rgba(WHITE, 0), rgba(WHITE, 0))
    set3("buttons-primary-border-hover", hexv(hov), hexv(hov), hexv(hov))

    # Secondary (outline)
    set3("buttons-secondary-bg", rgba(WHITE, 0), rgba(WHITE, 0), rgba(WHITE, 0))
    set3("buttons-secondary-bg-hover", hexv(P), hexv(P), hexv(WHITE))
    set3("buttons-secondary-border", hexv(link("white")), hexv(link("light")), hexv(WHITE))
    set3("buttons-secondary-border-hover", hexv(P), hexv(P), hexv(WHITE))
    set3("buttons-secondary-text", hexv(link("white")), hexv(link("light")), hexv(WHITE))
    set3("buttons-secondary-text-hover", hexv(best_text_on(P)), hexv(best_text_on(P)), hexv(inv_text))
    set3("buttons-secondary-icon", hexv(link("white")), hexv(link("light")), hexv(WHITE))
    set3("buttons-secondary-icon-hover", hexv(best_text_on(P)), hexv(best_text_on(P)), hexv(inv_text))

    # Tertiary (text/underline)
    set3("buttons-tertiary-bg", rgba(WHITE, 0), rgba(WHITE, 0), rgba(WHITE, 0))
    set3("buttons-tertiary-bg-hover", rgba(WHITE, 0), rgba(WHITE, 0), rgba(WHITE, 0))
    set3("buttons-tertiary-border", rgba(WHITE, 0), rgba(WHITE, 0), rgba(WHITE, 0))
    set3("buttons-tertiary-border-hover", hexv(link_hover("white")), hexv(link_hover("light")), hexv(link_hover("dark")))
    set3("buttons-tertiary-text", hexv(link("white")), hexv(link("light")), hexv(WHITE))
    set3("buttons-tertiary-text-hover", hexv(link_hover("white")), hexv(link_hover("light")), hexv(link_hover("dark")))
    set3("buttons-tertiary-icon", hexv(link("white")), hexv(link("light")), hexv(WHITE))
    set3("buttons-tertiary-icon-hover", hexv(link_hover("white")), hexv(link_hover("light")), hexv(link_hover("dark")))

    # Icon button (filled circle — not inverted)
    ib_icon = best_text_on(P)
    ib_icon_hov = best_text_on(hov)
    set3("buttons-icon-button-bg", hexv(P), hexv(P), hexv(P))
    set3("buttons-icon-button-bg-hover", hexv(hov), hexv(hov), hexv(hov))
    set3("buttons-icon-button-icon", hexv(ib_icon), hexv(ib_icon), hexv(ib_icon))
    set3("buttons-icon-button-icon-hover", hexv(ib_icon_hov), hexv(ib_icon_hov), hexv(ib_icon_hov))
    set3("buttons-icon-button-border", rgba(WHITE, 0), rgba(WHITE, 0), rgba(WHITE, 0))
    set3("buttons-icon-button-border-hover", hexv(hov), hexv(hov), hexv(hov))

    # Lines & accents
    set3("general-line", hexv(mix(T, WHITE, 0.82)), hexv(mix(T, WHITE, 0.62)), rgba(WHITE, 0.2))
    set3("general-accent", hexv(accent_on("white")), hexv(accent_on("light")), hexv(accent_on("dark")))

    # Semantic states
    set3("text-warning", hexv(nudge(warn_base, WHITE, 4.5)), hexv(nudge(warn_base, L, 4.5)),
         hexv(nudge(lighten(warn_base, 0.25), D, 4.5)))
    set3("text-success", hexv(nudge(succ_base, WHITE, 4.5)), hexv(nudge(succ_base, L, 4.5)),
         hexv(nudge(lighten(succ_base, 0.25), D, 4.5)))

    # Graphics (decorative — kept visible)
    set3("graphics-shape-1", hexv(accent_on("white")), hexv(accent_on("light")), hexv(accent_on("dark")))
    set3("graphics-shape-2",
         hexv(nudge(S, WHITE, 3.0)), hexv(nudge(S, L, 3.0)), hexv(nudge(S, D, 3.0)))
    set3("graphics-iconography", hexv(accent_on("white")), hexv(accent_on("light")), hexv(WHITE))
    set3("graphics-star-rating", "#f3c63c", "#f3c63c", "#f3c63c")
    set3("graphics-stepped-tabs-complete", hexv(P), hexv(P), hexv(WHITE))

    # Overlays (preserve the theme's alpha pattern, swap the base color)
    set3("general-overlay-solid", rgba(WHITE, 0.6), rgba(L, 0.6), rgba((0, 0, 0), 0.6))
    set3("general-overlay-gradient-stop-1", rgba(WHITE, 0.7), rgba(L, 0.7), rgba((0, 0, 0), 0.7))
    set3("general-overlay-gradient-stop-2", rgba(WHITE, 0.35), rgba(L, 0.35), rgba((0, 0, 0), 0.35))
    set3("general-overlay-gradient-alt-stop-1", hexv(WHITE), hexv(L), hexv(D))
    set3("general-overlay-gradient-alt-stop-2", rgba(WHITE, 0.7), rgba(L, 0.7), rgba(D, 0.7))

    return paints

# --- file rewrite -----------------------------------------------------------

def rewrite(scss_text, paints, bg_swatches):
    lines = scss_text.split("\n")
    out = []
    decl = re.compile(r"^(\s*)\$([a-z0-9-]+)-(white|light|dark)\s*:\s*[^;]+;(.*)$")
    for line in lines:
        m = decl.match(line)
        if m:
            indent, role, theme, tail = m.groups()
            if role in paints and theme in paints[role]:
                out.append(f"{indent}${role}-{theme}: {paints[role][theme]};{tail}")
                continue
        out.append(line)
    text = "\n".join(out)
    # Update $themes map swatches to the new per-theme backgrounds.
    for slug, hexval in bg_swatches.items():
        text = re.sub(
            r'("slug":\s*"' + slug + r'"\s*,\s*"color":\s*")#[0-9a-fA-F]{3,8}(")',
            lambda mm, hv=hexval: mm.group(1) + hv + mm.group(2),
            text,
        )
    return text

# --- visual preview ---------------------------------------------------------

def build_preview(paints, roles, palette_hexes):
    """Self-contained HTML rendering all three themes with real components, so a
    human can judge the result by eye instead of reading hex values."""
    def v(role, theme):
        return paints.get(role, {}).get(theme, "#000")

    swatches = "".join(
        f'<span class="sw" style="background:{h}"></span><code>{h}</code>'
        for h in palette_hexes
    )
    roles_html = "".join(
        f'<div class="role"><span class="sw" style="background:{rgb_to_hex(roles[k]) if isinstance(roles[k], tuple) else roles[k]}"></span>{k}</div>'
        for k in ("primary", "accent", "secondary", "dark_surface", "text", "light_surface") if k in roles
    )

    sections = []
    for theme, label in (("white", "White theme"), ("light", "Light theme"), ("dark", "Dark theme")):
        sections.append(f"""
      <section class="theme" style="background:{v('general-bg',theme)};color:{v('text-body',theme)}">
        <h3 class="tlabel" style="color:{v('text-heading',theme)}">{label}</h3>
        <p class="super" style="color:{v('text-supertext',theme)}">SUPERTEXT / EYEBROW</p>
        <h2 style="color:{v('text-heading',theme)};margin:.1em 0">Heading looks like this</h2>
        <p style="color:{v('text-body',theme)}">Body copy with a
          <a href="#" style="color:{v('text-link',theme)}">text link</a> inside it. The quick
          brown fox jumps over the lazy dog to show readability on this surface.</p>
        <div class="btns">
          <button style="background:{v('buttons-primary-bg',theme)};color:{v('buttons-primary-text',theme)};border:1px solid {v('buttons-primary-border',theme)}">Primary</button>
          <button style="background:{v('buttons-secondary-bg',theme)};color:{v('buttons-secondary-text',theme)};border:1px solid {v('buttons-secondary-border',theme)}">Secondary</button>
          <button class="tert" style="background:none;color:{v('buttons-tertiary-text',theme)};border:none;border-bottom:1px solid {v('buttons-tertiary-text',theme)}">Tertiary</button>
          <span class="iconbtn" style="background:{v('buttons-icon-button-bg',theme)};color:{v('buttons-icon-button-icon',theme)}">★</span>
        </div>
        <div class="card" style="background:{v('general-box-bg',theme)};border:1px solid {v('general-line',theme)}">
          <strong style="color:{v('text-heading',theme)}">Card / box surface</strong>
          <p style="color:{v('text-body',theme)};margin:.3em 0 0">Content sits on the box background.</p>
          <input placeholder="Form field placeholder" style="background:{v('general-form-field-bg',theme)};color:{v('text-form-placeholder-text',theme)};border:1px solid {v('general-line',theme)}"/>
        </div>
        <div class="states">
          <span style="color:{v('text-success',theme)}">✓ Success message</span>
          <span style="color:{v('text-warning',theme)}">✕ Warning message</span>
        </div>
        <div class="dots">
          <span class="sw" style="background:{v('general-accent',theme)}" title="accent"></span>
          <span class="sw" style="background:{v('graphics-shape-1',theme)}" title="shape-1"></span>
          <span class="sw" style="background:{v('graphics-shape-2',theme)}" title="shape-2"></span>
          <span class="sw" style="background:{v('graphics-star-rating',theme)}" title="star"></span>
        </div>
      </section>""")

    return f"""<!doctype html><html><head><meta charset="utf-8">
<title>Theme preview</title>
<style>
  body{{font-family:Inter,system-ui,sans-serif;margin:0;background:#2b2b2b;color:#eee;padding:24px}}
  h1{{font-size:18px;font-weight:600;margin:0 0 4px}}
  .meta{{font-size:12px;color:#aaa;margin-bottom:16px}}
  .palette,.roles{{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px}}
  .roles{{gap:14px}} .role{{display:flex;align-items:center;gap:6px;font-size:12px;color:#ccc}}
  .sw{{display:inline-block;width:18px;height:18px;border-radius:4px;border:1px solid rgba(255,255,255,.25);vertical-align:middle}}
  code{{font-size:11px;color:#bbb;margin-right:6px}}
  .themes{{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:8px}}
  .theme{{border-radius:12px;padding:20px;min-height:380px}}
  .tlabel{{margin:0 0 10px;font-size:13px;letter-spacing:.08em;text-transform:uppercase;opacity:.9}}
  .super{{font-size:11px;letter-spacing:.1em;font-weight:700;margin:0 0 2px}}
  .btns{{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:16px 0}}
  button{{padding:9px 16px;border-radius:7px;font-weight:700;font-size:13px;cursor:pointer}}
  .tert{{padding:4px 0}} .iconbtn{{width:36px;height:36px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center}}
  .card{{border-radius:10px;padding:14px;margin:10px 0}}
  .card input{{display:block;width:100%;box-sizing:border-box;margin-top:10px;padding:9px;border-radius:7px;font:inherit}}
  .states{{display:flex;gap:18px;font-size:13px;font-weight:600;margin:10px 0}}
  .dots{{display:flex;gap:8px;margin-top:8px}}
</style></head><body>
  <h1>Theme color preview</h1>
  <div class="meta">Review each theme by eye. Tell me what doesn't work — per theme — and I'll adjust.</div>
  <div class="palette"><strong style="font-size:12px;margin-right:6px">Palette:</strong>{swatches}</div>
  <div class="roles">{roles_html}</div>
  <div class="themes">{''.join(sections)}</div>
</body></html>"""


# --- main -------------------------------------------------------------------

def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--colors", required=True, help="space/comma separated hex values (3-5)")
    ap.add_argument("--describe", action="store_true",
                    help="just name each palette color (no file/role needed) and exit")
    ap.add_argument("--file", help="path to _variables.scss")
    ap.add_argument("--out", help="write here instead of --file (implies a write)")
    ap.add_argument("--apply", action="store_true", help="write changes to --file in place")
    ap.add_argument("--preview", help="also write a visual HTML preview of the 3 themes here")
    ap.add_argument("--dark-form-field", dest="dark_form_field", choices=("light", "dark"),
                    default="light", help="dark-theme form field surface (default: light field, dark text)")
    ap.add_argument("--surface-tint", dest="surface_tint", choices=("none", "soft", "bold"),
                    default="none",
                    help="how much hue the light-theme page background keeps: none "
                         "(near-white, default), soft (gentle wash), or bold (a real "
                         "pastel). Cards/fields and AA adapt automatically.")
    for r in ("primary", "accent", "dark-surface", "text", "light-surface", "success", "warning"):
        ap.add_argument(f"--{r}", dest=r.replace("-", "_"), help=f"override the {r} role (hex)")
    args = ap.parse_args()

    hexes = [h for h in re.split(r"[\s,]+", args.colors.strip()) if h]

    if args.describe:
        print("Palette colors (use these names when asking the user about roles):")
        for h in hexes:
            print(f"  {h}  —  {name_color(hex_to_rgb(h))}")
        return 0

    if not args.file:
        ap.error("--file is required unless using --describe")

    ov = {k: getattr(args, k) for k in ("primary", "accent", "dark_surface", "text", "light_surface")
          if getattr(args, k)}
    roles = infer_roles(hexes, ov, tint=args.surface_tint)

    print("Inferred roles (override with --primary/--accent/--dark-surface/--text/--light-surface):")
    for k in ("primary", "accent", "secondary", "dark_surface", "text", "light_surface"):
        if k in roles:
            print(f"  {k:<14} {rgb_to_hex(roles[k])}")
    if args.surface_tint != "none":
        print(f"  surface-tint   {args.surface_tint} (light-theme page keeps a visible tint)")

    paints = build_paints(roles, success_hex=args.success, warning_hex=args.warning,
                          dark_form_field=args.dark_form_field, tint=args.surface_tint)
    bg_swatches = {
        "white": paints["general-bg"]["white"],
        "light": paints["general-bg"]["light"],
        "dark": paints["general-bg"]["dark"],
    }

    with open(args.file) as f:
        original = f.read()
    new_text = rewrite(original, paints, bg_swatches)

    target = args.out or (args.file if args.apply else None)
    if target:
        with open(target, "w") as f:
            f.write(new_text)
        print(f"\nWrote recolored theme to {target}")
    else:
        print("\n(dry run — no file written; pass --apply to write, or --out PATH)")

    if args.preview:
        with open(args.preview, "w") as f:
            f.write(build_preview(paints, roles, hexes))
        print(f"Wrote visual preview to {args.preview}")

    # Self-check contrast on the produced values.
    fails = self_check(paints)
    if fails:
        print(f"\nWARNING: {len(fails)} pair(s) still below AA after nudging:")
        for f_ in fails:
            print("  " + f_)
        return 1
    print("\nContrast self-check: all audited pairs pass WCAG AA.")
    return 0


def _parse(val, surface):
    """Resolve a stored paint string to opaque rgb, compositing over surface."""
    v = val.strip().lower()
    if v.startswith("#"):
        return hex_to_rgb(v)
    m = re.match(r"rgba?\(([^)]+)\)", v)
    if m:
        p = [x.strip() for x in m.group(1).split(",")]
        rgb = (float(p[0]), float(p[1]), float(p[2]))
        a = float(p[3]) if len(p) > 3 else 1.0
        return composite(rgb, a, surface) if a < 1 else rgb
    return surface


def self_check(paints):
    pairs = [
        ("text-body", "general-bg", 4.5), ("text-body", "general-box-bg", 4.5),
        ("text-heading", "general-bg", 3.0), ("text-link", "general-bg", 4.5),
        ("text-supertext", "general-bg", 4.5), ("text-menu-item", "general-bg", 4.5),
        ("text-warning", "general-bg", 4.5), ("text-success", "general-bg", 4.5),
        ("text-form-placeholder-text", "general-form-field-bg", 4.5),
        ("buttons-primary-text", "buttons-primary-bg", 4.5),
        ("buttons-primary-text-hover", "buttons-primary-bg-hover", 4.5),
        ("buttons-icon-button-icon", "buttons-icon-button-bg", 3.0),
        ("buttons-secondary-text", "general-bg", 4.5),
        ("buttons-secondary-text-hover", "buttons-secondary-bg-hover", 4.5),
        ("buttons-tertiary-text", "general-bg", 4.5),
    ]
    fails = []
    for theme in ("white", "light", "dark"):
        surface = hex_to_rgb(paints["general-bg"][theme])
        for fg_r, bg_r, minr in pairs:
            if fg_r not in paints or bg_r not in paints:
                continue
            bg = _parse(paints[bg_r][theme], surface)
            fg = _parse(paints[fg_r][theme], bg)
            ratio = contrast(fg, bg)
            if ratio < minr:
                fails.append(f"[{theme}] {fg_r} on {bg_r}: {ratio:.2f} < {minr}")
    return fails


if __name__ == "__main__":
    sys.exit(main())
