## Application-Specific JavaScript

Application-specific JavaScript files are managed separately from shared frontend libraries.

The build system uses `src/Scripts/` as its source directory and automatically discovers JavaScript files.

### Folder Structure

```text
src/
└── Scripts/
    ├── index.js
    ├── dashboard/
    │   └── index.js
    ├── users/
    │   └── index.js
    └── dashboard/
        └── admin/
            └── index.js
```

### Entry Point Convention

Each folder can contain an `index.js` file that acts as its entry point.

The build system uses esbuild to bundle the entry point and its explicit imports into a single output file.

| Source | Output |
|---|---|
| `Scripts/index.js` | `public/scripts/index.js` |
| `Scripts/dashboard/index.js` | `public/scripts/dashboard.js` |
| `Scripts/dashboard/admin/index.js` | `public/scripts/dashboard/admin.js` |
| `Scripts/users/index.js` | `public/scripts/users.js` |

Only explicitly imported files are included in an entry-point bundle.

If a folder does not contain `index.js`, its JavaScript files are built individually, preserving their relative directory structure.

### Example

`src/Scripts/dashboard/index.js`:

```javascript
import './charts.js';
import './widgets.js';

console.log('Dashboard initialized');
```

Both imported files are bundled into:

```text
public/scripts/dashboard.js
```

### Including Scripts in Smarty

Include the generated bundle corresponding to the current page:

```smarty
{js file="scripts/dashboard.js"}
```

For nested pages:

```smarty
{js file="scripts/dashboard/admin.js"}
```

### Build Commands

Production build:

```bash
node run build
```

Development watch mode:

```bash
npm run dev --watch
```

Watch mode automatically rebuilds JavaScript bundles when source files are added, changed or removed. It also watches SCSS files.

### Build Features

- Automatic entry-point discovery
- Folder-based JavaScript bundling
- Explicit import handling
- Minification in production
- Source maps in watch mode
- Automatic directory creation
- SCSS compilation
- File watching and automatic rebuilding