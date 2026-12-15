import gulp from 'gulp';
const { src, dest, lastRun, watch, series, parallel } = gulp;

import autoprefixer from 'gulp-autoprefixer';
import babel from 'gulp-babel';
import browserSyncConnector from 'browser-sync';
const browserSync = browserSyncConnector.create();
import cleanCSS from 'gulp-clean-css';
import concat from 'gulp-concat';
import { deleteAsync } from 'del';
import dependents from 'gulp-dependents';
import filter from 'gulp-filter';
import sharpOptimizeImages from 'gulp-sharp-optimize-images';
import newer from 'gulp-newer';
import pug from 'gulp-pug';
import rename from 'gulp-rename';
import * as dartSass from 'sass';
import gulpSass from 'gulp-sass';
const sass = gulpSass( dartSass );
import terser from 'gulp-terser';
import through2 from 'through2';
import fs from 'fs';
import path from 'path';

// Map lưu trữ thông tin gom file của từng trang: pageName -> { cssHrefs, jsSrcs }
const pageSectionsMap = new Map();
// Map lưu danh sách section được dùng trong từng file Pug: pageName -> [{ name, css, js }]
const pageSectionNames = new Map();

const SRC = 'src/';
const DEST = 'dist/';

/**
 * Đọc cờ cấu hình (css/js) trong file Pug chính của Section (vd: `- css = false`).
 * Mặc định cả CSS và JS đều là `true` (sẽ nạp nếu file tồn tại trong thư mục section).
 */
function readSectionFlags( sectionMainPug ) {
    const flags = { css: true, js: true };

    if ( !fs.existsSync( sectionMainPug ) ) return flags;

    const re = /^\s*(?:-\s*)?(?:(?:var|let|const)\s+)?(css|js)\s*=\s*(true|false)\s*$/gim;

    for ( const [ , key, value ] of fs.readFileSync( sectionMainPug, 'utf8' ).matchAll( re ) ) {
        flags[ key.toLowerCase() ] = value.toLowerCase() === 'true';
    }

    return flags;
}

/**
 * Đệ quy quét qua cây Pug (extends/include) để phát hiện tất cả các Section được dùng trong 1 trang.
 */
function findPageSections( pugFile, seen = new Set() ) {
    const abs = path.resolve( pugFile );
    if ( seen.has( abs ) || !fs.existsSync( abs ) ) return new Map();
    seen.add( abs );

    const found = new Map();
    const source = fs.readFileSync( abs, 'utf8' );
    const re = /^\s*(?:extends|include)\s+(.+?)\s*$/gm;
    let match;

    while ( ( match = re.exec( source ) ) ) {
        const target = match[ 1 ];
        const absolute = target.match( /^[\\/]+(.+)/ );
        let resolved = absolute
            ? path.resolve( absolute[ 1 ] )
            : path.resolve( path.dirname( abs ), target );

        if ( !path.extname( resolved ) ) resolved += '.pug';

        const sectionMatch = resolved.replace( /\\/g, '/' ).match( /^(.*\/sections\/([^/]+))\//i );

        if ( sectionMatch ) {
            const name = sectionMatch[ 2 ].toLowerCase();
            const mainPug = `${sectionMatch[ 1 ]}/${name}.pug`;

            if ( !found.has( name ) ) found.set( name, readSectionFlags( mainPug ) );
        }

        for ( const [ name, flags ] of findPageSections( resolved, seen ) ) {
            if ( !found.has( name ) ) found.set( name, flags );
        }
    }

    return found;
}

/**
 * Gulp Plugin: Quét và lưu danh sách các Section mà từng trang HTML/Pug đang sử dụng.
 */
function detectSectionNames() {
    return through2.obj( function ( file, enc, cb ) {
        if ( file.isBuffer() ) {
            const pageName = path.basename( file.path, '.pug' ).toLowerCase();
            const sections = findPageSections( file.path );

            pageSectionNames.set( pageName, [ ...sections ].map( ( [ name, flags ] ) => ( { name, ...flags } ) ) );
        }
        cb( null, file );
    } );
}

/**
 * Gulp Plugin CHỦ CHỐT: Gom toàn bộ CSS & JS của các Section thuộc từng trang lại thành 1 file duy nhất.
 */
function injectSectionAssets() {
    return through2.obj( async function ( file, enc, cb ) {
        if ( !file.isBuffer() ) {
            return cb( null, file );
        }

        try {
            let html = file.contents.toString();
            const pageName = path.basename( file.path, '.html' ).toLowerCase();
            const normalizePath = ( p ) => path.join( DEST, p.replace( './', '' ) ).replace( /\\/g, '/' );

            // 1. Tìm các CSS của Section
            const sectionCssRegex = /<link[^>]*rel=["']section-css["'][^>]*href=["']([^"']+)["'][^>]*>/gi;
            const cssMatches = Array.from( html.matchAll( sectionCssRegex ) );
            const sections = pageSectionNames.get( pageName ) || [];
            const cssHrefs = [ ...new Set( [
                ...cssMatches.map( m => m[ 1 ] ),
                ...sections.filter( s => s.css ).map( s => `./sections/${s.name}/css/${s.name}.min.css` ),
            ].filter( Boolean ) ) ].filter( href => fs.existsSync( normalizePath( href ) ) );

            // 2. Tìm các JS của Section
            const sectionJsRegex = /<script[^>]*src=["']([^"']*sections\/[^"']+)["'][^>]*>\s*<\/script>/gi;
            const jsMatches = Array.from( html.matchAll( sectionJsRegex ) );
            const jsSrcs = [ ...new Set( [
                ...jsMatches.map( m => m[ 1 ] ),
                ...sections.filter( s => s.js ).map( s => `./sections/${s.name}/js/${s.name}.min.js` ),
            ].filter( Boolean ) ) ].filter( src => fs.existsSync( normalizePath( src ) ) );

            pageSectionsMap.set( pageName, { cssHrefs, jsSrcs } );

            html = html.replace( sectionCssRegex, '' );
            html = html.replace( sectionJsRegex, '' );

            // 3. Gom CSS section
            if ( cssHrefs.length > 0 ) {
                const cssContents = await Promise.all(
                    cssHrefs.map( async ( href ) => {
                        try {
                            const content = await fs.promises.readFile( normalizePath( href ), 'utf8' );
                            return `\n/* --- Section CSS: ${href} --- */\n` + content;
                        } catch {
                            return '';
                        }
                    } )
                );

                const sectionsCssFilename = `${pageName}-sections.min.css`;
                const sectionsCssPath = normalizePath( `css/pages/${sectionsCssFilename}` );

                await fs.promises.mkdir( path.dirname( sectionsCssPath ), { recursive: true } );
                await fs.promises.writeFile( sectionsCssPath, cssContents.join( '' ).trim() );

                const sectionCssLink = `<link rel="stylesheet" href="./css/pages/${sectionsCssFilename}">\n`;
                const pageCssRegex = /(<link[^>]*href=["'][^"']*css\/pages\/[^"']+["'][^>]*>)/i;

                html = pageCssRegex.test( html )
                    ? html.replace( pageCssRegex, `${sectionCssLink}$1` )
                    : html.replace( '</head>', `${sectionCssLink}</head>` );
            }

            // 4. Gom JS section
            if ( jsSrcs.length > 0 ) {
                const jsContents = await Promise.all(
                    jsSrcs.map( async ( src ) => {
                        try {
                            const content = await fs.promises.readFile( normalizePath( src ), 'utf8' );
                            return `\n/* --- Section JS: ${src} --- */\n` + content;
                        } catch {
                            return '';
                        }
                    } )
                );

                const sectionsJsFilename = `${pageName}-sections.min.js`;
                const sectionsJsPath = normalizePath( `js/pages/${sectionsJsFilename}` );

                await fs.promises.mkdir( path.dirname( sectionsJsPath ), { recursive: true } );
                await fs.promises.writeFile( sectionsJsPath, jsContents.join( '' ).trim() );

                const sectionJsScript = `<script src="./js/pages/${sectionsJsFilename}"></script>\n`;
                const pageJsRegex = /(<script[^>]*src=["'][^"']*js\/pages\/[^"']+["'][^>]*>\s*<\/script>)/i;

                html = pageJsRegex.test( html )
                    ? html.replace( pageJsRegex, `${sectionJsScript}$1` )
                    : html.replace( '</body>', `${sectionJsScript}</body>` );
            }

            file.contents = Buffer.from( html );
            cb( null, file );
        } catch ( err ) {
            cb( err );
        }
    } );
}

/**
 * Re-build nhanh các file bundle của section
 */
async function rebuildBundleAssets( done ) {
    const normalizePath = ( p ) => path.join( DEST, p.replace( './', '' ) ).replace( /\\/g, '/' );

    for ( const [ pageName, { cssHrefs, jsSrcs } ] of pageSectionsMap.entries() ) {
        if ( cssHrefs && cssHrefs.length > 0 ) {
            const cssContents = await Promise.all(
                cssHrefs.map( async ( href ) => {
                    try {
                        const content = await fs.promises.readFile( normalizePath( href ), 'utf8' );
                        return `\n/* --- Section CSS: ${href} --- */\n` + content;
                    } catch {
                        return '';
                    }
                } )
            );
            const sectionsCssFilename = `${pageName}-sections.min.css`;
            const sectionsCssPath = normalizePath( `css/pages/${sectionsCssFilename}` );
            await fs.promises.mkdir( path.dirname( sectionsCssPath ), { recursive: true } );
            await fs.promises.writeFile( sectionsCssPath, cssContents.join( '' ).trim() );
        }

        if ( jsSrcs && jsSrcs.length > 0 ) {
            const jsContents = await Promise.all(
                jsSrcs.map( async ( src ) => {
                    try {
                        const content = await fs.promises.readFile( normalizePath( src ), 'utf8' );
                        return `\n/* --- Section JS: ${src} --- */\n` + content;
                    } catch {
                        return '';
                    }
                } )
            );
            const sectionsJsFilename = `${pageName}-sections.min.js`;
            const sectionsJsPath = normalizePath( `js/pages/${sectionsJsFilename}` );
            await fs.promises.mkdir( path.dirname( sectionsJsPath ), { recursive: true } );
            await fs.promises.writeFile( sectionsJsPath, jsContents.join( '' ).trim() );
        }
    }
    done();
}

/**
 * Dependents Pug Config
 */
const dependentsPugConfig = {
    '.pug': {
        parserSteps: [
            /^\s*(?:extends|include)\s+(.+?)\s*$/gm,
            function ( str ) {
                const absolute = str.match( /^[\\/]+(.+)/ );
                if ( absolute ) {
                    str = path.resolve( absolute[ 1 ] );
                }
                return [ str ];
            },
        ],
        prefixes: [ '_' ],
        postfixes: [ '.pug' ],
    }
};

const filterAllPages = () => filter( [ '**/pages/**/*.pug' ] );
const filterPages = () => filter( [ '**/*.pug', '!**/_*.pug' ] );

/**
 * Tasks
 */
export function clean() {
    return deleteAsync( [ DEST ] );
}

export function optimizeImages() {
    return src( [ SRC + 'assets/images/**/*', '!' + SRC + 'assets/images/**/*.ico', '!' + SRC + 'assets/images/**/*.svg' ], { since: lastRun( optimizeImages ) } )
        .pipe( newer( DEST + 'images' ) )
        .pipe( sharpOptimizeImages( {
            jpg_to_jpg: { quality: 90 },
            png_to_png: { quality: 90, compressionLevel: 4 },
            webp_to_webp: { quality: 90 },
            gif_to_gif: {},
        } ) )
        .pipe( dest( DEST + 'images' ) );
}

export function icons() {
    return src( SRC + '**/*.ico', { encoding: false } )
        .pipe( rename( { dirname: '' } ) )
        .pipe( dest( DEST + 'images' ) );
}

export function svg() {
    return src( SRC + 'assets/images/**/*.svg', { encoding: false, since: lastRun( svg ) } )
        .pipe( dest( DEST + 'images' ) );
}

export function fonts() {
    return src( SRC + 'assets/fonts/**/*', { encoding: false } )
        .pipe( dest( DEST + 'fonts/' ) );
}

export function fontawesome() {
    return src( [ SRC + 'assets/font-awesome/**/*' ], { encoding: false } )
        .pipe( dest( DEST + 'font-awesome' ) );
}

export function html() {
    return src( SRC + '**/*.pug', { encoding: 'utf8', since: lastRun( html ) } )
        .pipe( dependents( dependentsPugConfig ) )
        .pipe( filterAllPages() )
        .pipe( filterPages() )
        .pipe( detectSectionNames() )
        .pipe( pug( { pretty: '    ' } ) )
        .pipe( rename( { dirname: '' } ) )
        .pipe( injectSectionAssets() )
        .pipe( dest( DEST ) );
}

export function htmlAll() {
    return src( SRC + '**/*.pug', { encoding: 'utf8' } )
        .pipe( filterAllPages() )
        .pipe( filterPages() )
        .pipe( detectSectionNames() )
        .pipe( pug( { pretty: '    ' } ) )
        .pipe( rename( { dirname: '' } ) )
        .pipe( injectSectionAssets() )
        .pipe( dest( DEST ) );
}

export function commonCSS() {
    return src( SRC + 'main.scss', { sourcemaps: true } )
        .pipe( sass( { outputStyle: 'expanded' } ).on( 'error', sass.logError ) )
        .pipe( autoprefixer( { cascade: false } ) )
        .pipe( dest( DEST + 'css', { sourcemaps: true } ) )
        .pipe( cleanCSS() )
        .pipe( rename( { suffix: '.min' } ) )
        .pipe( dest( DEST + 'css' ) );
}

export function pageCSS() {
    return buildPageCSS( { since: lastRun( pageCSS ) } );
}

function buildPageCSS( srcOptions ) {
    return src( SRC + 'pages/**/*.scss', srcOptions )
        .pipe( sass( { outputStyle: 'expanded' } ).on( 'error', sass.logError ) )
        .pipe( autoprefixer( { cascade: false } ) )
        .pipe( cleanCSS() )
        .pipe( rename( path => {
            path.dirname = "";
            path.basename = path.basename.toLowerCase() + '.min';
        } ) )
        .pipe( dest( DEST + 'css/pages' ) );
}

export function commonJS() {
    return src( [ SRC + 'main.js', SRC + 'components/**/*.js' ] )
        .pipe( concat( 'main.js' ) )
        .pipe( babel( { presets: [ '@babel/preset-env' ] } ) )
        .pipe( dest( DEST + 'js' ) )
        .pipe( terser() )
        .pipe( rename( { suffix: '.min' } ) )
        .pipe( dest( DEST + 'js' ) );
}

export function pageJS() {
    return src( SRC + 'pages/**/*.js', { since: lastRun( pageJS ) } )
        .pipe( babel( { presets: [ '@babel/preset-env' ] } ) )
        .pipe( terser() )
        .pipe( rename( path => {
            path.dirname = "";
            path.basename = path.basename.toLowerCase() + '.min';
        } ) )
        .pipe( dest( DEST + 'js/pages' ) );
}

export function pluginsCss() {
    return src( [ SRC + 'assets/plugins/*.css', '!' + SRC + 'assets/plugins/_*.css' ] )
        .pipe( dest( DEST + 'css' ) );
}

export function pluginsJs() {
    return src( [ SRC + 'assets/plugins/*.js', '!' + SRC + 'assets/plugins/_*.js' ] )
        .pipe( dest( DEST + 'js' ) );
}

export function adminCSS() {
    return buildAdminCSS( { since: lastRun( adminCSS ) } );
}

function buildAdminCSS( srcOptions ) {
    return src( SRC + 'admin/*.scss', srcOptions )
        .pipe( sass( { outputStyle: 'expanded' } ).on( 'error', sass.logError ) )
        .pipe( autoprefixer( { cascade: false } ) )
        .pipe( cleanCSS() )
        .pipe( rename( path => {
            path.dirname = path.dirname.toLowerCase() + '/css';
            path.basename = path.basename.toLowerCase() + '.min';
        } ) )
        .pipe( dest( DEST + 'admin' ) );
}

export function sectionCSS() {
    return buildSectionCSS( { since: lastRun( sectionCSS ) } );
}

function buildSectionCSS( srcOptions ) {
    return src( SRC + 'sections/**/*.scss', srcOptions )
        .pipe( sass( { outputStyle: 'expanded' } ).on( 'error', sass.logError ) )
        .pipe( autoprefixer( { cascade: false } ) )
        .pipe( cleanCSS() )
        .pipe( rename( path => {
            path.dirname = path.dirname.toLowerCase() + '/css';
            path.basename = path.basename.toLowerCase() + '.min';
        } ) )
        .pipe( dest( DEST + 'sections' ) );
}

export function sectionJS() {
    return src( SRC + 'sections/**/*.js', { since: lastRun( sectionJS ) } )
        .pipe( babel( { presets: [ '@babel/preset-env' ] } ) )
        .pipe( terser() )
        .pipe( rename( path => {
            path.dirname = path.dirname.toLowerCase() + '/js';
            path.basename = path.basename.toLowerCase() + '.min';
        } ) )
        .pipe( dest( DEST + 'sections' ) );
}

function sectionImages() {
    return src( SRC + 'sections/**/images/**/*', { since: lastRun( sectionImages ) } )
        .pipe( newer( DEST + 'sections' ) )
        .pipe( sharpOptimizeImages( {
            jpg_to_jpg: { quality: 90 },
            png_to_png: { quality: 90, compressionLevel: 4 },
            webp_to_webp: { quality: 90 },
            gif_to_gif: {},
        } ) )
        .pipe( dest( DEST + 'sections' ) );
}

function reload( done ) {
    browserSync.reload();
    done();
}

function watcher() {
    browserSync.init( {
        server: DEST,
        port: 8191,
        injectChanges: false,
        notify: false,
    } );

    watch( [ SRC + '**/*.pug', '!' + SRC + '**/_*.pug' ], series( html, reload ) );
    watch( [ SRC + '**/_*.pug' ], series( htmlAll, reload ) );

    watch( [ SRC + '*.scss', SRC + 'components/**/*.scss', SRC + 'objects/**/*.scss' ], series( commonCSS, reload ) );
    
    // Khi sửa SCSS trong _core, rebuild toàn bộ CSS thủ công
    watch( SRC + '_core/**/*.scss', series( commonCSS, fullPageCSS, fullSectionCSS, fullAdminCSS, rebuildBundleAssets, reload ) );
    
    watch( SRC + 'pages/**/*.scss', series( pageCSS, reload ) );
    watch( SRC + 'sections/**/*.scss', series( sectionCSS, rebuildBundleAssets, reload ) );
    watch( SRC + 'assets/images/**/*.svg', series( svg, reload ) );

    watch( [ SRC + 'main.js', SRC + 'components/**/*.js' ], series( commonJS, reload ) );
    watch( SRC + 'pages/**/*.js', series( pageJS, reload ) );
    watch( SRC + 'sections/**/*.js', series( sectionJS, rebuildBundleAssets, reload ) );
}

function fullPageCSS() { return buildPageCSS( {} ); }
function fullSectionCSS() { return buildSectionCSS( {} ); }
function fullAdminCSS() { return buildAdminCSS( {} ); }

const css = parallel( commonCSS, pageCSS, sectionCSS, adminCSS );
const js = parallel( commonJS, pageJS, sectionJS );

export const plugins = parallel( pluginsCss, pluginsJs, fontawesome );
export const images = parallel( optimizeImages, sectionImages, icons, svg );
export const build = series( clean, images, fonts, css, js, html, pluginsCss, pluginsJs, fontawesome );
export const start = series( svg, css, js, html, watcher );
export const font = parallel( fonts );
export default build;