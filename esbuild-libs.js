const fs = require("fs");
const path = require("path");
const libs = require("./esbuild-libs-conf");

const publicDir = path.resolve("public");
const libsDir = `${publicDir}/libs`;
const fontsDir = `${publicDir}/fonts`;

fs.mkdirSync(libsDir, { recursive: true });

function concat(files, output) {
  if (!files || files.length === 0) {
    return;
  }

  const contents = files.map((file) => {
    const fullPath = path.resolve(file);

    if (!fs.existsSync(fullPath)) {
      throw new Error(`File not found: ${file}`);
    }

    return fs.readFileSync(fullPath, "utf8");
  });

  fs.writeFileSync(path.join(libsDir, output), contents.join("\n;\n"));

  console.log(`✓ ${output}`);
}

for (const lib of libs) {
  concat(lib.css, `${lib.name}.css`);

  concat(lib.js, `${lib.name}.js`);
}

const fontSource = path.resolve("node_modules/bootstrap-icons/font/fonts");

const fontDestination = `${path.join(libsDir)}/fonts`;

fs.mkdirSync(fontDestination, { recursive: true });

fs.copyFileSync(
    path.join(fontSource, 'bootstrap-icons.woff'),
    path.join(fontDestination, 'bootstrap-icons.woff')
);

fs.copyFileSync(
    path.join(fontSource, 'bootstrap-icons.woff2'),
    path.join(fontDestination, 'bootstrap-icons.woff2')
);

console.log("\nLibraries built successfully.");
