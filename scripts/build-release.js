#!/usr/bin/env node

/**
 * Build Release Script
 * 
 * Creates a clean WordPress theme package with only necessary files.
 * Compiles all assets and creates a distribution ZIP archive.
 * 
 * Usage: npm run release
 */

const fs = require('fs');
const path = require('path');
const postcss = require('postcss');

// Theme information
const THEME_NAME = 'aranda-de-duero';
const THEME_VERSION = '2.0.0';
const DIST_DIR = path.join(__dirname, '..', 'dist');
const RELEASE_DIR = path.join(DIST_DIR, THEME_NAME);
const OUTPUT_ZIP = path.join(DIST_DIR, `${THEME_NAME}-${THEME_VERSION}.zip`);

const ROOT = path.join(__dirname, '..');

// Files in the theme root that WordPress reads. Every *.php there is part of the theme (templates, functions.php,
// taxonomies...), so the list is read from disk: a new template can't be left out of the package by forgetting it here.
const FILES_TO_INCLUDE = [
    ...fs.readdirSync(ROOT).filter((file) => file.endsWith('.php')),
    'style.css',
    'theme.json',
    'readme.txt',
    'screenshot.png',
];

const DIRECTORIES_TO_INCLUDE = [
    'css',
    'data',
    'inc',
    'images',
    'js',
    'languages',
    'template-parts',
];

const FILES_METADATA = [
    'LICENSE',
    'README.md',
];

// Our own stylesheets, readable in the repository and minified in the package.
const CSS_TO_MINIFY = ['style.css', 'css/aranda-de-duero.css'];

// Remove comments and spaces only: no rule is merged or reordered. The /*! */ header of style.css stays, WordPress reads it.
function minifyCss(file) {
    const css = postcss.parse(fs.readFileSync(path.join(ROOT, file), 'utf8'));
    css.walkComments((comment) => {
        if (!(comment.raws.left === '' && comment.text.startsWith('!'))) comment.remove();
    });
    css.walk((node) => {
        node.raws.before = '';
        if (node.type === 'decl') {
            node.raws.between = ':';
            // A comment inside a value or a custom property keeps its original text.
            if (!node.prop.startsWith('--')) delete node.raws.value;
        }
        if (node.type === 'rule' || node.type === 'atrule') {
            node.raws.between = '';
            node.raws.after = '';
            node.raws.semicolon = false;
        }
        if (node.type === 'rule') node.selector = node.selector.replace(/\s*\n\s*/g, ' ');
    });
    css.raws.after = '';
    return css.toString();
}

// Clean and create dist directory
function ensureDistDirectory() {
    if (fs.existsSync(DIST_DIR)) {
        fs.rmSync(DIST_DIR, { recursive: true, force: true });
    }
    fs.mkdirSync(DIST_DIR, { recursive: true });
}

// Copy file
function copyFile(src, dest) {
    const srcPath = path.join(__dirname, '..', src);
    const destPath = path.join(RELEASE_DIR, dest || src);

    // Ensure destination directory exists
    const destDir = path.dirname(destPath);
    if (!fs.existsSync(destDir)) {
        fs.mkdirSync(destDir, { recursive: true });
    }

    if (fs.existsSync(srcPath)) {
        fs.copyFileSync(srcPath, destPath);
        return true;
    }
    return false;
}

// Recursively copy directory, excluding specific files/patterns
function copyDir(src, dest, excludePatterns = []) {
    const srcPath = path.join(__dirname, '..', src);
    const destPath = path.join(RELEASE_DIR, dest || src);

    if (!fs.existsSync(srcPath)) {
        return;
    }

    fs.mkdirSync(destPath, { recursive: true });

    const entries = fs.readdirSync(srcPath);

    entries.forEach((entry) => {
        const srcEntry = path.join(srcPath, entry);
        const destEntry = path.join(destPath, entry);
        const stat = fs.statSync(srcEntry);

        // Check if should exclude
        const shouldExclude = excludePatterns.some((pattern) => {
            if (typeof pattern === 'string') {
                return entry === pattern;
            }
            return pattern.test(entry);
        });

        if (shouldExclude) {
            return;
        }

        if (stat.isDirectory()) {
            copyDir(path.join(src, entry), path.join(dest || src, entry), excludePatterns);
        } else {
            fs.copyFileSync(srcEntry, destEntry);
        }
    });
}

// Create archive
async function createArchive() {
    // archiver 8 is ESM-only; a dynamic import() works from this CommonJS script.
    const { ZipArchive } = await import('archiver');

    return new Promise((resolve, reject) => {
        const output = fs.createWriteStream(OUTPUT_ZIP);
        const archive = new ZipArchive({
            zlib: { level: 9 }, // Maximum compression
        });

        output.on('close', () => {
            const stats = fs.statSync(OUTPUT_ZIP);
            const sizeKb = (stats.size / 1024).toFixed(2);

            console.log(`\n✅ Release package created successfully!`);
            console.log(`📦 File: ${OUTPUT_ZIP}`);
            console.log(`📊 Size: ${sizeKb} KB\n`);

            resolve();
        });

        output.on('error', (err) => {
            reject(err);
        });

        archive.on('error', (err) => {
            reject(err);
        });

        archive.pipe(output);

        // Add files
        console.log('📝 Adding files to archive...');

        FILES_TO_INCLUDE.forEach((file) => {
            const srcPath = path.join(__dirname, '..', file);
            if (fs.existsSync(srcPath) && !CSS_TO_MINIFY.includes(file)) {
                archive.file(srcPath, { name: path.join(THEME_NAME, file) });
            }
        });

        CSS_TO_MINIFY.forEach((file) => {
            archive.append(minifyCss(file), { name: path.join(THEME_NAME, file) });
        });

        // Add directories
        DIRECTORIES_TO_INCLUDE.forEach((dir) => {
            const srcPath = path.join(__dirname, '..', dir);
            if (fs.existsSync(srcPath)) {
                archive.directory(srcPath, path.join(THEME_NAME, dir), (entry) =>
                    CSS_TO_MINIFY.includes(`${dir}/${entry.name}`) ? false : entry
                );
            }
        });

        // Add metadata
        FILES_METADATA.forEach((file) => {
            const srcPath = path.join(__dirname, '..', file);
            if (fs.existsSync(srcPath)) {
                archive.file(srcPath, { name: path.join(THEME_NAME, file) });
            }
        });

        archive.finalize();
    });
}

// Main execution
async function build() {
    console.log(`\n🚀 Building Release Package`);
    console.log(`📦 Theme: ${THEME_NAME} v${THEME_VERSION}\n`);

    try {
        console.log('🗂️  Preparing dist directory...');
        ensureDistDirectory();

        console.log('📋 Creating archive...');
        await createArchive();

        console.log(`✨ Ready to upload to your WordPress server!\n`);
    } catch (error) {
        console.error('❌ Build failed:', error);
        process.exit(1);
    }
}

build();
