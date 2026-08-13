# Logo Assets

Place your logo files in this folder. The system will automatically detect and use them.

## Supported formats:
- PNG (recommended for logos with transparency)
- SVG (best for scalability)
- JPG/JPEG (for photographic logos)

## File naming conventions:
The system will look for these filenames in order of priority:

### Primary logo files:
- `logo.svg` (highest priority - scalable vector)
- `logo.png` (high priority - with transparency)
- `logo.jpg` / `logo.jpeg` (standard format)

### Alternative naming:
- `mi-casa-logo.svg` / `mi-casa-logo.png`
- `micasa-logo.svg` / `micasa-logo.png`
- `brand-logo.svg` / `brand-logo.png`
- `company-logo.svg` / `company-logo.png`

### Size variations (optional):
- `logo-small.png` (for mobile/compact views)
- `logo-large.png` (for desktop/header)
- `logo-white.png` (for dark backgrounds)
- `logo-dark.png` (for light backgrounds)

## Recommended specifications:

### For PNG files:
- **Width**: 200-400px (will be scaled automatically)
- **Height**: 60-120px 
- **Background**: Transparent
- **DPI**: 72-150 DPI

### For SVG files:
- **Viewbox**: Set appropriate viewBox for scaling
- **Colors**: Use your brand colors
- **Text**: Convert text to paths for compatibility

## Usage:
The logo will automatically appear in:
- Website header/navigation area
- Responsive sizing for mobile devices
- Fallback to text-based logo if no image found

## Example file structure:
```
assets/logo/
├── logo.svg          (primary logo)
├── logo.png          (fallback)
├── logo-white.png    (for dark backgrounds)
└── favicon.ico       (browser icon - optional)
```
## Favicon

The tab icon is the same mark as the site header — a capital M in Cormorant
Garamond Bold on the brand-green rounded square. PNG and ICO only: an SVG
favicon is rendered without webfonts and would fall back to Georgia, whose M is
heavier and slab-serifed, so it would not match the navbar.

Regenerate (needs ImageMagick and the Cormorant Garamond variable TTF from
https://github.com/google/fonts/tree/main/ofl/cormorantgaramond):

```sh
F=/path/to/CormorantGaramond[wght].ttf

# 512px master. The variable font's default instance is Light, so the glyph is
# thickened with a matching stroke to reach the 700 weight the navbar uses.
magick -size 512x512 xc:none -fill '#0B8266' -draw "roundrectangle 0,0,511,511,142,142" \
  \( -size 512x512 xc:none -font "$F" -pointsize 400 -fill '#F4F1E8' \
     -stroke '#F4F1E8' -strokewidth 8 -gravity center -annotate +0+14 'M' \) \
  -composite master.png

# Tabs: keep the transparent rounded corners.
for s in 16 32 48; do magick master.png -resize ${s}x${s} r$s.png; done
magick r48.png r32.png r16.png ../../favicon.ico
cp r32.png favicon-32.png; cp r16.png favicon-16.png

# iOS/Android mask the icon themselves, so flatten onto the green — transparent
# corners come back black on iOS or get double-rounded.
magick master.png -background '#0B8266' -flatten -resize 180x180 ../../apple-touch-icon.png
magick master.png -background '#0B8266' -flatten -resize 192x192 icon-192.png
magick master.png -background '#0B8266' -flatten -resize 512x512 icon-512.png
```
