#!/usr/bin/env python3
"""
contrast_check.py — WCAG AA contrast audit for the Impulse theme's paints.

Parses the `$<role>-<theme>` paint variables in src/css/helpers/_variables.scss
and reports pass/fail contrast ratios for the meaningful text/surface and
text/button pairs in each theme (white, light, dark). Colors with alpha are
composited over their surface before the ratio is computed, so a translucent
value is judged by what the user actually sees.

Usage:
    python3 contrast_check.py path/to/_variables.scss
    python3 contrast_check.py path/to/_variables.scss --json

Exit code is non-zero if any required pair fails AA, so it can gate a build/eval.
"""

import argparse
import json
import re
import sys

THEMES = ("white", "light", "dark")

# Pairs to audit: (foreground_role, background_role, min_ratio, label)
# 4.5 = normal text; 3.0 = large text / headings / UI & meaningful icons.
PAIRS = [
    ("text-body", "general-bg", 4.5, "body text on page"),
    ("text-body", "general-box-bg", 4.5, "body text on box/card"),
    ("text-heading", "general-bg", 3.0, "heading on page"),
    ("text-heading", "general-box-bg", 3.0, "heading on box/card"),
    ("text-link", "general-bg", 4.5, "link on page"),
    ("text-supertext", "general-bg", 4.5, "supertext on page"),
    ("text-menu-item", "general-bg", 4.5, "menu item on page"),
    ("text-warning", "general-bg", 4.5, "warning text on page"),
    ("text-success", "general-bg", 4.5, "success text on page"),
    ("text-form-placeholder-text", "general-form-field-bg", 4.5, "placeholder in field"),
    # NOTE: input text color is var(--text-body), set by the form-input mixin we
    # don't control here, so the "text-body in field" pairing is intentionally not
    # audited — keep field bg and text-body consistent per the rules instead.
    # Buttons — resting and hover, both must clear AA.
    ("buttons-primary-text", "buttons-primary-bg", 4.5, "primary button"),
    ("buttons-primary-text-hover", "buttons-primary-bg-hover", 4.5, "primary button (hover)"),
    ("buttons-icon-button-icon", "buttons-icon-button-bg", 3.0, "icon button glyph"),
    # Secondary is an outline button: resting fill is transparent (reads on the
    # surface); on hover the fill appears.
    ("buttons-secondary-text", "general-bg", 4.5, "secondary button (resting, on page)"),
    ("buttons-secondary-text-hover", "buttons-secondary-bg-hover", 4.5, "secondary button (hover)"),
    ("buttons-tertiary-text", "general-bg", 4.5, "tertiary button on page"),
]

NAMED = {"white": (255, 255, 255), "black": (0, 0, 0)}


def parse_color(value):
    """Return (r, g, b, a) floats in 0-255 / 0-1, or None if not a color."""
    v = value.strip().lower()
    if v in NAMED:
        r, g, b = NAMED[v]
        return (r, g, b, 1.0)
    m = re.match(r"#([0-9a-f]{3,8})$", v)
    if m:
        h = m.group(1)
        if len(h) == 3:
            r, g, b = (int(c * 2, 16) for c in h)
            return (r, g, b, 1.0)
        if len(h) == 4:
            r, g, b, a = (int(c * 2, 16) for c in h)
            return (r, g, b, a / 255)
        if len(h) == 6:
            r, g, b = (int(h[i:i + 2], 16) for i in (0, 2, 4))
            return (r, g, b, 1.0)
        if len(h) == 8:
            r, g, b, a = (int(h[i:i + 2], 16) for i in (0, 2, 4, 6))
            return (r, g, b, a / 255)
    m = re.match(r"rgba?\(([^)]+)\)$", v)
    if m:
        parts = [p.strip() for p in m.group(1).replace("/", ",").split(",") if p.strip()]
        if len(parts) >= 3:
            r, g, b = (float(p) for p in parts[:3])
            a = float(parts[3]) if len(parts) >= 4 else 1.0
            return (r, g, b, a)
    return None


def parse_paints(path):
    """{role: {theme: (r,g,b,a)}} for every color-valued paint var."""
    paints = {}
    pat = re.compile(
        r"\$(?P<role>[a-z0-9-]+)-(?P<theme>white|light|dark)\s*:\s*(?P<val>[^;]+);"
    )
    with open(path) as f:
        for line in f:
            m = pat.search(line)
            if not m:
                continue
            color = parse_color(m.group("val"))
            if color is None:
                continue  # numeric tokens like *-visibility
            paints.setdefault(m.group("role"), {})[m.group("theme")] = color
    return paints


def composite(fg, bg):
    """Alpha-composite fg over an opaque bg; returns opaque (r,g,b)."""
    fr, fg_, fb, fa = fg
    br, bg_, bb = bg[:3]
    return (
        fr * fa + br * (1 - fa),
        fg_ * fa + bg_ * (1 - fa),
        fb * fa + bb * (1 - fa),
    )


def luminance(rgb):
    def chan(c):
        c = c / 255
        return c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = (chan(x) for x in rgb[:3])
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


def contrast(fg_rgb, bg_rgb):
    l1, l2 = luminance(fg_rgb), luminance(bg_rgb)
    hi, lo = max(l1, l2), min(l1, l2)
    return (hi + 0.05) / (lo + 0.05)


def resolve_bg(paints, role, theme):
    """Resolve a background role to an opaque color, compositing over the
    theme's general-bg if the role itself is translucent."""
    surface = paints.get("general-bg", {}).get(theme, (255, 255, 255, 1.0))
    surface_opaque = surface[:3]
    color = paints.get(role, {}).get(theme)
    if color is None:
        return None
    if color[3] >= 1.0:
        return color[:3]
    return composite(color, surface_opaque)


def resolve_fg(paints, role, theme, bg_opaque):
    color = paints.get(role, {}).get(theme)
    if color is None:
        return None
    if color[3] >= 1.0:
        return color[:3]
    return composite(color, bg_opaque)


def audit(paints):
    results = []
    for theme in THEMES:
        for fg_role, bg_role, min_ratio, label in PAIRS:
            bg = resolve_bg(paints, bg_role, theme)
            if bg is None:
                continue
            fg = resolve_fg(paints, fg_role, theme, bg)
            if fg is None:
                continue
            ratio = contrast(fg, bg)
            results.append({
                "theme": theme,
                "label": label,
                "fg_role": fg_role,
                "bg_role": bg_role,
                "ratio": round(ratio, 2),
                "min": min_ratio,
                "passed": ratio >= min_ratio,
            })
    return results


def main():
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("variables_scss")
    ap.add_argument("--json", action="store_true", help="emit JSON instead of a table")
    args = ap.parse_args()

    paints = parse_paints(args.variables_scss)
    if not paints:
        print(f"No paint variables found in {args.variables_scss}", file=sys.stderr)
        return 2

    results = audit(paints)
    failures = [r for r in results if not r["passed"]]

    if args.json:
        print(json.dumps({"results": results, "failures": len(failures)}, indent=2))
        return 1 if failures else 0

    for theme in THEMES:
        rows = [r for r in results if r["theme"] == theme]
        if not rows:
            continue
        print(f"\n=== {theme.upper()} theme ===")
        for r in rows:
            status = "PASS" if r["passed"] else "FAIL"
            print(
                f"  [{status}] {r['ratio']:>5}:1  (min {r['min']}:1)  "
                f"{r['label']}  —  {r['fg_role']} on {r['bg_role']}"
            )

    print(f"\n{len(results) - len(failures)}/{len(results)} pairs pass WCAG AA.")
    if failures:
        print(f"{len(failures)} FAILING pair(s) — adjust to an adjacent accessible shade.")
        return 1
    print("All audited pairs pass.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
