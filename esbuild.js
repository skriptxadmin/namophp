/**
 * Automatic JS + SCSS build system
 */

const path = require("path");
const fs = require("fs");
const esbuild = require("esbuild");
const chokidar = require("chokidar");
const sass = require("sass");

// --------------------------------------------------
// Paths
// --------------------------------------------------

const root = __dirname;

const scriptsRoot = path.join(root, "src/Scripts");
const stylesRoot = path.join(root, "src/Styles");

const publicScriptsRoot = path.join(root, "public/scripts");
const publicStylesRoot = path.join(root, "public/styles");

// --------------------------------------------------
// Build options
// --------------------------------------------------

const args = process.argv.slice(2);

const isWatch = args.includes("--watch");
const onlyCss = args.includes("--css") && !args.includes("--js");
const onlyJs = args.includes("--js") && !args.includes("--css");

const buildJsEnabled = !onlyCss;
const buildCssEnabled = !onlyJs;

// --------------------------------------------------
// Helpers
// --------------------------------------------------

function getRelativePath(file, base) {
  return path.relative(base, file).replace(/\\/g, "/");
}

function ensureDirectory(dir) {
  fs.mkdirSync(dir, { recursive: true });
}

function debounce(fn, delay = 200) {
  let timer = null;

  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), delay);
  };
}

function logError(type, error) {
  console.error(`❌ ${type} build failed:`, error.message);
}

// --------------------------------------------------
// JavaScript discovery
// --------------------------------------------------

function isJavaScriptFile(file) {
  const name = path.basename(file);

  if (!name.endsWith(".js")) {
    return false;
  }

  return !(
    name.endsWith(".min.js") ||
    name.endsWith(".backup.js") ||
    name.endsWith(".bak.js") ||
    name.endsWith(".old.js") ||
    name.endsWith(".orig.js") ||
    name.startsWith("~")
  );
}

function findDirectories(dir) {
  if (!fs.existsSync(dir)) {
    return [];
  }

  const result = [];

  for (const item of fs.readdirSync(dir, {
    withFileTypes: true,
  })) {
    if (!item.isDirectory()) {
      continue;
    }

    const fullPath = path.join(dir, item.name);

    result.push(fullPath);
    result.push(...findDirectories(fullPath));
  }

  return result;
}

function discoverJsEntries() {
  if (!fs.existsSync(scriptsRoot)) {
    return [];
  }

  const directories = [scriptsRoot, ...findDirectories(scriptsRoot)];

  const entries = [];

  for (const directory of directories) {
    const files = fs.readdirSync(directory).filter(isJavaScriptFile).sort();

    if (!files.length) {
      continue;
    }

    // index.js controls the folder bundle.
    if (files.includes("index.js")) {
      const relativeDirectory = getRelativePath(directory, scriptsRoot);

      const outfile =
        directory === scriptsRoot
          ? path.join(publicScriptsRoot, "index.js")
          : path.join(publicScriptsRoot, `${relativeDirectory}.js`);

      entries.push({
        type: "bundle",
        source: path.join(directory, "index.js"),
        outfile,
      });
    } else {
      // Build individual JS files.
      for (const file of files) {
        const source = path.join(directory, file);
        const relative = getRelativePath(source, scriptsRoot);

        entries.push({
          type: "file",
          source,
          outfile: path.join(publicScriptsRoot, relative),
        });
      }
    }
  }

  return entries;
}

// --------------------------------------------------
// JavaScript build
// --------------------------------------------------

async function buildJs(entry) {
  ensureDirectory(path.dirname(entry.outfile));

  await esbuild.build({
    entryPoints: [entry.source],
    bundle: true,
    outfile: entry.outfile,
    format: "iife",
    sourcemap: isWatch,
    minify: !isWatch,
    target: ["es2018"],
    logLevel: "silent",
    alias: {
      "@": path.resolve(__dirname, "src/Scripts"),
    },
  });

  console.log(`✓ JS ${getRelativePath(entry.outfile, root)}`);
}

async function buildAllJs() {
  const entries = discoverJsEntries();

  console.log(`📦 Found ${entries.length} JS build(s)`);

  for (const entry of entries) {
    await buildJs(entry);
  }
}

// --------------------------------------------------
// SCSS discovery and build
// --------------------------------------------------

const cssEntries = ["core.scss", "app.scss"];

function buildCss() {
  for (const file of cssEntries) {
    const entry = path.join(stylesRoot, file);

    if (!fs.existsSync(entry)) {
      console.log(`⚠ SCSS entry not found: ${file}`);
      continue;
    }

    const outfile = path.join(publicStylesRoot, file.replace(".scss", ".css"));

    ensureDirectory(path.dirname(outfile));

    const result = sass.compile(entry, {
      style: isWatch ? "expanded" : "compressed",
      sourceMap: isWatch,
      loadPaths: [path.join(root, "node_modules")],
    });

    fs.writeFileSync(outfile, result.css);

    if (isWatch && result.sourceMap) {
      fs.writeFileSync(`${outfile}.map`, JSON.stringify(result.sourceMap));
    }

    console.log(`✓ CSS ${getRelativePath(outfile, root)}`);
  }
}

// --------------------------------------------------
// Watch JavaScript
// --------------------------------------------------

function watchJs() {
  let buildQueue = Promise.resolve();

  const rebuild = debounce((event, file) => {
    if (!isJavaScriptFile(file)) {
      return;
    }

    console.log(`\n↻ JS ${event}: ${getRelativePath(file, root)}`);

    buildQueue = buildQueue
      .then(() => buildAllJs())
      .catch((error) => logError("JS", error));
  });

  const watcher = chokidar.watch(scriptsRoot, {
    persistent: true,
    ignoreInitial: true,

    ignored: (file) => {
      const name = path.basename(file);

      return (
        name.endsWith(".min.js") ||
        name.endsWith(".backup.js") ||
        name.endsWith(".bak.js") ||
        name.endsWith(".old.js") ||
        name.endsWith(".orig.js") ||
        name.startsWith("~")
      );
    },

    awaitWriteFinish: {
      stabilityThreshold: 150,
      pollInterval: 50,
    },
  });

  watcher.on("change", (file) => rebuild("changed", file));
  watcher.on("add", (file) => rebuild("added", file));
  watcher.on("unlink", (file) => rebuild("removed", file));

  return watcher;
}

// --------------------------------------------------
// Watch SCSS
// --------------------------------------------------

function watchCss() {
  const rebuild = debounce((file) => {
    console.log(`\n↻ SCSS changed: ${getRelativePath(file, root)}`);

    try {
      buildCss();
    } catch (error) {
      logError("SCSS", error);
    }
  });

  const watcher = chokidar.watch(stylesRoot, {
    persistent: true,
    ignoreInitial: true,

    awaitWriteFinish: {
      stabilityThreshold: 150,
      pollInterval: 50,
    },
  });

  watcher.on("change", (file) => rebuild(file));
  watcher.on("add", (file) => rebuild(file));
  watcher.on("unlink", (file) => rebuild(file));

  return watcher;
}

// --------------------------------------------------
// Development
// --------------------------------------------------

async function dev() {
  console.log("\n🔨 Initial development build...\n");

  if (buildJsEnabled) {
    await buildAllJs();
  }

  if (buildCssEnabled) {
    buildCss();
  }

  if (buildJsEnabled) {
    watchJs();
  }

  if (buildCssEnabled) {
    watchCss();
  }

  console.log("\n👀 Watching for changes...\n");
}

// --------------------------------------------------
// Production
// --------------------------------------------------

async function productionBuild() {
  console.log("\n🔨 Building EZPZE...\n");

  if (buildJsEnabled) {
    await buildAllJs();
  }

  if (buildCssEnabled) {
    buildCss();
  }

  console.log("\n✓ Build completed successfully.\n");
}

// --------------------------------------------------
// Run
// --------------------------------------------------

async function build() {
  if (isWatch) {
    await dev();
  } else {
    await productionBuild();
  }
}

build().catch((error) => {
  console.error(error);
  process.exit(1);
});
