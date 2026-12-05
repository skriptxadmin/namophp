# Frontend Libraries Builder

A simple Node.js utility to combine frontend libraries installed through npm into individual CSS and JavaScript bundles.

Instead of loading multiple files from `node_modules` in the browser, this utility concatenates the configured files and copies the required fonts into the public directory.

## Project Structure

```text
project/
├── esbuild-libs-conf.js
├── esbuild-libs.js
├── package.json
├── node_modules/
└── public/
    └── libs/
        ├── core.css
        ├── core.js
        ├── validation.js
        ├── datatables.css
        ├── datatables.js
        ├── datepicker.css
        ├── datepicker.js
        ├── lightbox.css
        ├── lightbox.js
        ├── placeholder.css
        ├── select2.css
        ├── select2.js
        ├── easyqrcode.js
        └── fonts/
            ├── bootstrap-icons.woff
            └── bootstrap-icons.woff2
```

## Configuration

The `esbuild-libs-conf.js` file defines which libraries should be included in each bundle.

Each configuration entry supports:

| Property | Description |
|---|---|
| `name` | Bundle name |
| `css` | CSS files to concatenate |
| `js` | JavaScript files to concatenate |

Example:

```javascript
{
    name: 'core',
    css: [
        'node_modules/bootstrap/dist/css/bootstrap.css',
        'node_modules/bootstrap-icons/font/bootstrap-icons.css'
    ],
    js: [
        'node_modules/jquery/dist/jquery.js',
        'node_modules/bootstrap/dist/js/bootstrap.bundle.js',
        'node_modules/moment/min/moment.min.js',
        'node_modules/lodash/lodash.js'
    ]
}
```

### Available Bundles

| Bundle | Libraries |
|---|---|
| `core` | Bootstrap, Bootstrap Icons, jQuery, Moment.js, Lodash |
| `validation` | jQuery Validation, Additional Methods |
| `datatables` | DataTables, Bootstrap 5 integration |
| `datepicker` | Vanilla JS Datepicker |
| `lightbox` | SimpleLightbox |
| `placeholder` | Placeholder Loading |
| `select2` | Select2, Bootstrap 5 Theme |
| `easyqrcode` | EasyQRCodeJS |

You can add, remove or rearrange libraries by editing the configuration file.

## Installation

Install the required npm packages:

```bash
npm install bootstrap bootstrap-icons jquery moment lodash \
jquery-validation datatables.net datatables.net-bs5 \
vanillajs-datepicker simplelightbox placeholder-loading \
select2 select2-bootstrap-5-theme easyqrcodejs
```

## Building Libraries

Run the builder from the project root:

```bash
npm run esbuild-libs.js
```

The script:

1. Creates `public/libs/` if it doesn't exist.
2. Reads the configured CSS and JavaScript files.
3. Checks whether each source file exists.
4. Concatenates CSS and JavaScript into individual bundles.
5. Copies Bootstrap Icons font files into `public/libs/fonts/`.
6. Displays the generated bundle names.

If a configured source file is missing, the build stops with an error.

### Generated Files

Each configuration entry generates:

- `{name}.css` when CSS files are configured.
- `{name}.js` when JavaScript files are configured.

For example, the `core` configuration generates:

```text
public/libs/core.css
public/libs/core.js
```

Empty CSS or JavaScript arrays are skipped.

## Using the Bundles

Include the generated files in your HTML or Smarty templates.

### CSS

```html
{css file="libs/core.css"}
{css file="libs/datatables.css"}
{css file="libs/datepicker.css"}
{css file="libs/lightbox.css"}
{css file="libs/placeholder.css"}
{css file="libs/select2.css"}
```

### JavaScript

Load scripts in dependency order:

```html
{js file="libs/core.js"}
{js file="libs/validation.js"}
{js file="libs/datatables.js"}
{js file="libs/datepicker.js"}
{js file="libs/lightbox.js"}
{js file="libs/select2.js"}
{js file="libs/easyqrcode.js"}

```

The `core.js` bundle contains jQuery and Bootstrap before the other libraries, so load it first.

## Adding a New Library

1. Install the npm package.
2. Add its CSS and/or JavaScript file paths to `esbuild-libs-conf.js`.
3. Run the build command again.

Example:

```javascript
{
    name: 'sweetalert',
    css: [
        'node_modules/sweetalert2/dist/sweetalert2.css'
    ],
    js: [
        'node_modules/sweetalert2/dist/sweetalert2.all.js'
    ]
}
```

This generates:

```text
public/libs/sweetalert.css
public/libs/sweetalert.js
```

## Important Notes

- Run the build command from the project root.
- Do not edit generated bundle files directly. Changes will be overwritten during the next build.
- Keep `node_modules` out of the public directory.
- Rebuild the bundles whenever dependencies or library configurations change.
- The builder concatenates files; it does not perform minification, tree-shaking or dependency resolution.
- Preserve the correct dependency order in the configuration.
- CSS files containing relative asset URLs must continue to resolve correctly from the generated bundle location.

## Build Command

```bash
npm run esbuild-libs.js
```

**Purpose:** Keep frontend dependencies organized into a small number of reusable CSS and JavaScript bundles without exposing the `node_modules` directory to the browser.