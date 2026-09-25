"""
Generates the fixture files for the unit tests of JkImagePlaceholder.

The icon fonts are tiny synthetic TrueType fonts (every glyph is a filled square),
so the tests do not depend on third-party fonts and their licenses.

Requirements: Python 3 with fontTools and Pillow (pip install fonttools pillow)
Usage: python3 tests/Fixtures/generate-fixtures.py
"""
import os

from fontTools.fontBuilder import FontBuilder
from fontTools.pens.ttGlyphPen import TTGlyphPen
from PIL import Image, ImageDraw

HERE = os.path.dirname(os.path.abspath(__file__))


def square_glyph():
    pen = TTGlyphPen(None)
    pen.moveTo((100, 0))
    pen.lineTo((100, 800))
    pen.lineTo((900, 800))
    pen.lineTo((900, 0))
    pen.closePath()
    return pen.glyph()


def empty_glyph():
    return TTGlyphPen(None).glyph()


def build_font(path, family, codepoints):
    """Build a TrueType font with a square glyph for each code point."""
    names = ['.notdef'] + ['g%04x' % cp for cp in codepoints]
    fb = FontBuilder(1000, isTTF=True)
    fb.setupGlyphOrder(names)
    fb.setupCharacterMap({cp: 'g%04x' % cp for cp in codepoints})
    glyphs = {'.notdef': empty_glyph()}
    for cp in codepoints:
        glyphs['g%04x' % cp] = square_glyph()
    fb.setupGlyf(glyphs)
    fb.setupHorizontalMetrics({n: (1000, 100) for n in names})
    fb.setupHorizontalHeader(ascent=800, descent=-200)
    fb.setupNameTable({'familyName': family, 'styleName': 'Regular'})
    fb.setupOS2(sTypoAscender=800, sTypoDescender=-200, usWinAscent=800, usWinDescent=200)
    fb.setupPost()
    os.makedirs(os.path.dirname(path), exist_ok=True)
    fb.save(path)


# 1) replacement for FontAwesome 4.7 of ProcessWire (wire/templates-admin/styles/font-awesome/...)
fa_dir = os.path.join(HERE, 'wire', 'templates-admin', 'styles', 'font-awesome')
build_font(os.path.join(fa_dir, 'fonts', 'fontawesome-webfont.ttf'), 'FontAwesome', list(range(0xF000, 0xF0A0)))
os.makedirs(os.path.join(fa_dir, 'css'), exist_ok=True)
with open(os.path.join(fa_dir, 'css', 'font-awesome.css'), 'w') as f:
    f.write("""/* reduced test version of font-awesome.css (FontAwesome 4.7 syntax) */
@font-face { font-family: 'FontAwesome'; src: url('../fonts/fontawesome-webfont.ttf'); }
.fa-user:before { content: "\\f007"; }
.fa-camera:before { content: "\\f030"; }
.fa-image:before,
.fa-photo:before,
.fa-picture-o:before { content: "\\f03e"; }
.fa-feed:before,
.fa-rss:before { content: "\\f09e"; }
""")

# 2) custom icon font with a CSS file of the same name ("content" syntax, like Remix Icon or Bootstrap Icons)
icons_dir = os.path.join(HERE, 'site', 'assets', 'files', 'JkImagePlaceholder')
build_font(os.path.join(icons_dir, 'testicons.ttf'), 'Test Icons', list(range(0xE000, 0xE050)))
with open(os.path.join(icons_dir, 'testicons.css'), 'w') as f:
    f.write("""@font-face { font-family: 'testicons'; src: url('testicons.ttf'); }
.ti-camera::before { content: "\\e001"; }
.ti-user::before { content: "\\e002"; }
.ti-home::before { content: "\\e003"; }
/* this icon is not part of the font file and must not be shown in the icon picker */
.ti-missing::before { content: "\\e0ff"; }
""")

# 3) icon font in a package structure (webfonts/ + css/), CSS with the "--fa" syntax of FontAwesome 6
pkg_dir = os.path.join(HERE, 'site', 'templates', 'iconpackage')
build_font(os.path.join(pkg_dir, 'webfonts', 'pkg-solid-900.ttf'), 'Package Icons', list(range(0xE100, 0xE140)))
os.makedirs(os.path.join(pkg_dir, 'css'), exist_ok=True)
with open(os.path.join(pkg_dir, 'css', 'all.css'), 'w') as f:
    f.write("""@font-face { font-family: 'Package'; src: url('../webfonts/pkg-solid-900.ttf'); }
.pkg-camera {
  --fa: "\\e101"; }
.pkg-house {
  --fa: "\\e102"; }
""")

# 4) icon font with a .codepoints file (like Google Material Icons)
build_font(os.path.join(icons_dir, 'materialtest.ttf'), 'Material Test', list(range(0xE200, 0xE240)))
with open(os.path.join(icons_dir, 'materialtest.codepoints'), 'w') as f:
    f.write("photo_camera e201\nperson e202\n")

# 5) text font with some characters inside the Private Use Area (like DejaVu Sans) - must be detected as text font
build_font(os.path.join(HERE, 'site', 'templates', 'fonts', 'textwithpua.ttf'), 'Text With PUA',
           list(range(0x0020, 0x0820)) + list(range(0xE000, 0xE064)))

# 6) images for the image icon
img_dir = os.path.join(icons_dir, 'images')
os.makedirs(img_dir, exist_ok=True)
logo = Image.new('RGBA', (200, 100), (0, 0, 0, 0))
draw = ImageDraw.Draw(logo)
draw.rectangle((10, 10, 90, 90), fill=(0, 0, 0, 255))
draw.ellipse((110, 10, 190, 90), fill=(0, 0, 0, 255))
logo.save(os.path.join(img_dir, 'logo-black.png'))
logo.save(os.path.join(img_dir, 'logo-black.webp'), 'WEBP', lossless=True)
colored = Image.new('RGBA', (100, 100), (0, 0, 0, 0))
ImageDraw.Draw(colored).ellipse((0, 0, 99, 99), fill=(230, 60, 60, 255))
colored.save(os.path.join(img_dir, 'logo-red.png'))
Image.new('RGB', (50, 50), (40, 120, 80)).save(os.path.join(img_dir, 'photo.jpg'))

print('Fixtures generated in', HERE)
