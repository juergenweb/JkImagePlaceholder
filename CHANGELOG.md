# Change Log
All notable changes to this project will be documented in this file.

## [1.5.0] - 2023-03-15

### Saving all previously set values in module config
If you have changed some of the configuration settings inside the module configuration and you have pressed the button
to scan for new files afterwards, all previously set changes were lost.
In this version, this behavior was eliminated. So if you press the button to update your font files, all previously
done changes inside your module configuration were saved before, so they will not get lost anymore.
Some minor code optimizations were done too to optimize the performance.

## [1.5.2] - 2023-06-09

### New place to store your custom fonts

During this update a new folder will be created outside the module directory. You will find this new folder under this path:
site/assets/files/JkImagePlaceholder/

This step was necessary, because the custom uploaded font files, which have bee stored inside the font folder of this
modules until now, will be deleted during an update.
To prevent the deletion, the custom font will be stored inside this new location now.

IMPORTANT:
If you have uploaded custom fonts during this module before, you have to upload them once more after this update, because they
will be deleted. This is only the case by updating from an older version to this new version. All other upcoming updates
will not be affected.
If you run into troubles, it is recommended to make a complete fresh install of this module.

## 2024-10-27

- **Support for RockLanguage added**

If you have installed the [RockLanguage](https://processwire.com/modules/rock-language/) module by Bernhard Baumrock, this module now supports the sync of the language files. This means that you do not have to take care about new translations after you have downloaded a new version of JKImagePlaceholder. All new translations (at the moment only German translations) will be synced with your your ProcessWire language files. 

Please note: The sync will only take place if you are logged in as Superuser and $config->debug is set to true (take a look at the [docs](https://www.baumrock.com/en/processwire/modules/rocklanguage/docs/)).

The (old) CSV files usage is still supported.

## [1.5.3] - 2026-09-25

### Bug fixes
- `setBackgroundColor()` and `setShadowColor()` without a value (transparent background / no shadow) caused a TypeError.
- Hexadecimal shorthand colors entered in the module configuration were converted wrongly (fe #f00 became #f00f00 instead of #ff0000).
- Rendering an image with a text shadow caused a TypeError after the "Update font files" button was used.
- The shadow color did not get a leading # (fe with FieldtypeColorPicker), which caused a TypeError.
- Values set via the setter methods are now only valid for the next image. After `render()` all values will be reset to the global configuration values (the module is singular, so values were taken over by all following placeholder images before).
- Fonts could not be found if ProcessWire is installed inside a subdirectory.
- `setText()` was ignored for non-default languages. If no translation exists for the global placeholder text, the text of the default language will be used now.
- Alt text and CSS class of the image tag are now entity encoded; width and height attributes are written without "px".
- The upgrade method created the custom font folder with a wrong name (JKImagePlaceholder instead of JkImagePlaceholder).
- The check for the GD library during the installation never worked; the FreeType support needed for TrueTypeFonts is checked now too.
- The module configuration could not be opened anymore if the selected color inputfield module was uninstalled.
- The "Update font files" button stored all raw POST values (including the CSRF token) in the module configuration. Only known and sanitized values will be saved now and the CSRF token will be validated. Unknown values stored by older versions are removed during the upgrade.
- Changing the default font and deleting the old default font within the same save is possible now, and the new default font cannot be deleted in the same request.
- The CSS file for the font preview is only loaded in the backend, uses the correct module URL and is cached until it changes. Font names with spaces or special characters create valid CSS now.

## [1.6.0] - 2026-09-25

### Icons inside the placeholder image
- New global icon settings inside the module configuration: icon, size, color, position (above, below, left or right of the text) and space between icon and text.
- New methods: `setIcon()`, `setIconSize()`, `setIconColor()`, `setIconPosition()`, `setIconSpacing()`, `setIconFont()` and `getIconNames()`.
- By default the FontAwesome 4.7 icon font shipped with ProcessWire is used, so icons can be selected by their name (fe "user" or "camera"). Custom icon fonts can be used with `setIconFont()` and the unicode of the icon.
- Placeholder images without an icon look exactly the same as before.

## [1.6.1] - 2026-09-25

- FontAwesome (and Entypo) icon fonts are no longer listed as text fonts inside the module configuration and cannot be set with `setFontFamily()`. They are detected by the file name and by the font family name stored inside the TTF file, so renamed files are detected too.
- Icon fonts can still be used with `setIconFont()` (fe FontAwesome 6 `fa-solid-900.ttf`). If the font is not found, a new project scan will be started before an error is thrown.
- No preview CSS is created for icon fonts anymore.

## [1.7.0] - 2026-09-25

### Support for other icon fonts
- Icon fonts are detected automatically now: besides FontAwesome and Entypo, all fonts whose characters are mostly stored inside the Unicode Private Use Area (fe Bootstrap Icons, Material Icons, Remix Icon, Tabler Icons) are recognized as icon fonts. They are no longer listed as text fonts.
- New select field "Icon font" inside the module configuration to set the default icon font, including a preview of the selected icon.
- Icon names can be used for all icon fonts: the names are read from the CSS file of the icon font (fe `.bi-camera::before { content: "\f220"; }` or `.fa-camera { --fa: "\f030"; }`) or from a .codepoints file (Material Icons). The upload field accepts .css and .codepoints files now.
- Uploaded CSS and .codepoints files can be deleted inside the module configuration. The selected icon font cannot be deleted.
- New methods: `getIconFont()`, `getIconFontFiles()`, `getTextFontFiles()`; `getIconNames()` accepts an icon font as parameter.
- The preview CSS contains the icon fonts again (needed for the icon preview inside the module configuration).

## [1.8.0] - 2026-09-25

### Icon picker
- New icon picker inside the module configuration: all icons of the selected icon font are shown in a grid with a search field. An icon can be selected by click, the preview is updated immediately.
- Changing the icon font updates the grid and the preview without saving.
- Only icons that really exist inside the font file are shown (fe the CSS file of FontAwesome 6 contains brand icons, which are not part of fa-solid-900.ttf). Icon fonts without a CSS file show all their icons with the unicode as name.
- The icon font select is placed before the icon field now.
- CSS files inside the font folder, which neither have the same name as the font nor reference the font file, are no longer used for icon names (they may belong to another icon font).
- New methods: `getIconList()`
- New file: JkImagePlaceholderIconPicker.js (moved to assets/jkimageplaceholder-iconpicker.js in 1.8.2)

## [1.8.1] - 2026-09-25

- The search field of the icon picker has a button (x) to clear the search. The search can also be cleared with the Escape key.

## [1.8.2] - 2026-09-25

- The JavaScript file of the icon picker was moved to the assets folder and renamed to lowercase: assets/jkimageplaceholder-iconpicker.js (JkImagePlaceholderIconPicker.js in the module root is no longer used and can be deleted).
- Uninstalling the module deletes only the generated CSS file inside the assets folder, not the whole folder.

## [1.9.0] - 2026-09-25

### Images as icons
- New icon type "Image": an image (fe your logo) can be used instead of an icon of an icon font. Supported formats are PNG, WebP and GIF (JPG was removed in 1.9.1).
- New select "Icon type" inside the module configuration (No icon / Icon of an icon font / Image). Only the settings for the selected type are shown.
- Images can be uploaded, selected by click on their thumbnails and deleted inside the module configuration (stored in site/assets/files/JkImagePlaceholder/images/).
- The icon size is used for the longer side of the image, the aspect ratio is kept.
- Optional: colorize single-colored images with the icon color.
- The text shadow is used for images too (created from the shape of the image).
- New methods: `setIconImage()` (path, url or Pageimage), `setIconImageTint()`, `setIconType()`, `getIconType()`, `getIconImagePath()`, `getIconImages()`.
- `setIcon()` switches to the icon type "font", `setIcon()` without a value switches to "none".
- Existing configurations are converted during the upgrade: an entered icon means the icon type "font", otherwise "none". Placeholder images with font icons look exactly the same as before.

## [1.9.1] - 2026-09-25

- Images for the image icon must be in a format that supports transparency: PNG, WebP or GIF. JPG images can no longer be uploaded or used with `setIconImage()`.

## [1.9.2] - 2026-09-25

- Note below the image upload field: the uploaded image can be selected after saving the module configuration.

## [1.10.0] - 2026-09-25

- New input type for color fields: the color picker of the browser (HTML5 color input). No additional module is needed.
  Optional colors (background, text shadow, icon color) have a checkbox "No color", because a color picker always contains a color.
- The select for the color input type is always shown now (before only if FieldtypeColor or FieldtypeColorPicker was installed).

## [1.10.1] - 2026-09-25

- Color picker of the browser: the hexadecimal code next to the color picker is editable now. Valid values (fe #f80, FF8800) are taken over immediately and normalized when leaving the field, invalid values are marked.
  An empty value sets "No color" for optional colors; for the required text color the last valid value is restored.

## [1.11.0] - 2026-09-25

- The select "Select the inputfield for colors" was removed. The color fields use the color picker of the browser with an editable hexadecimal code automatically.
  If FieldtypeColorPicker or FieldtypeColor is installed, its input field is used instead (FieldtypeColorPicker, if both are installed).
- The plain text field for colors is no longer available. The stored setting is removed during the upgrade.

## [1.11.1] - 2026-09-25

- The font scan ignores the development folders of the module (tests/ with the test fonts of the unit tests and vendor/), so the test fonts are not listed inside the module configuration.

## [1.11.2] - 2026-09-25

- Deleting fonts inside the module configuration: only files inside the folder for uploaded fonts (site/assets/files/JkImagePlaceholder/) can be deleted (additional protection - the checkboxes are validated by ProcessWire too).

## [1.11.3] - 2026-09-25

- The data of the icon picker (AJAX request) is created by a separate method (getIconPickerData()), so it can be tested. Only fonts of the font list can be read - for all other values FontAwesome 4.7 is used.
- Upload of fonts: a missing font list does not cause an error anymore.

## Unit tests - 2026-09-25

- Unit tests with PHPUnit (197 tests) for colors, configuration, rendering, icon fonts, image icons, color fields, multi-language, saving and validating the module configuration, deleting files, the font preview CSS, the configuration form, the icon picker, install, uninstall, upgrade, the hooks and the robustness against broken files and unusual values - including regression tests for the bugs fixed in 1.5.3 to 1.8.0.
- GitHub Actions workflow runs the tests for PHP 8.1 to 8.4.
- Development files are excluded from the downloaded module via .gitattributes.
