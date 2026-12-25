import gulp from 'gulp';
const { src, dest, lastRun, watch, series, parallel } = gulp;

import autoprefixer from 'gulp-autoprefixer';
import babel from 'gulp-babel';
import browserSyncConnector from 'browser-sync';
const browserSync = browserSyncConnector.create();
import cleanCSS from 'gulp-clean-css';
import concat from 'gulp-concat';
import { deleteAsync } from 'del'; // Chú ý: del bản mới dùng deleteAsync
import dependents from 'gulp-dependents';
import filter from 'gulp-filter';
import sharpOptimizeImages from 'gulp-sharp-optimize-images';
import newer from 'gulp-newer';
import pug from 'gulp-pug';
import rename from 'gulp-rename';
import * as dartSass from 'sass';
import gulpSass from 'gulp-sass';
const sass = gulpSass(dartSass);
import terser from 'gulp-terser';

/**
 * Define dependents
 */
const dependentsPugConfig = {
    '.pug': {
        parserSteps: [
            /^\s*(?:extends|include)\s+(.+?)\s*$/gm,
            function (str) {
                const absolute = str.match(/^[\\/]+(.+)/);
                if (absolute) {
                    str = resolve(absolute[1]);
                }
                return [str];
            },
        ],
        prefixes: ['_'],
        postfixes: ['.pug'],
    }
};

// Chấp nhận file nếu đường dẫn chứa 'pages' HOẶC 'maintenance'
const filterAllPages = () => filter((file) => file.path.includes('pages') || file.path.includes('maintenance'));
// Lọc bỏ file nếu: Tên file bắt đầu bằng _ HOẶC đường dẫn có chứa thư mục bắt đầu bằng _ (như _core, _layouts)
const filterPages = () => filter((file) => {
    const isPartial = file.relative.split('/').some(part => part.startsWith('_'));
    return !isPartial && file.path.endsWith('.pug');
});

/**
 * Define paths
 */

const SRC = 'src/';
const DEST = 'dist/';

/**
 * Tasks
 */

// Sửa lại task clean vì del@8 là async
export function clean() {
    return deleteAsync([DEST]);
}

export function images() {
    return src([SRC + 'assets/images/**/*'], { since: lastRun(images) })
        .pipe(newer(DEST + 'images'))
        .pipe(sharpOptimizeImages({
            // Nén JPEG
            jpg_to_jpg: {
                quality: 80,
            },
            // Nén PNG
            png_to_png: {
                quality: 80,
                compressionLevel: 9,
            },
            // Nén WebP
            webp_to_webp: {
                quality: 80,
            },
            gif_to_gif: {},
        }))
        .pipe(dest(DEST + 'images'));
}

export function fonts() {
    return src(SRC + 'assets/fonts/**/*', { encoding: false }) // Ép Gulp không đọc nội dung file
        .pipe(dest(DEST + 'fonts/'));
}

export function editors() {
    return src([SRC + '/assets/editors/**/**/*' , '!' + SRC + '/assets/tinymce/custom.scss'], { encoding: false })
        .pipe(dest(DEST + 'editors'))
}

export function fontawesome() {
    return src([SRC + 'assets/font-awesome/**/*'], { encoding: false })
        .pipe(dest(DEST + 'font-awesome'))
}

export function html() {
    return src(SRC + '**/*.pug', { since: lastRun(html) })
        .pipe(dependents(dependentsPugConfig))
        .pipe(filterAllPages())
        .pipe(filterPages())
        .pipe(pug({ pretty: '    ' }))
        .pipe(rename({ dirname: '' }))
        .pipe(dest(DEST))
        .pipe(browserSync.stream({once: true}));
}

export function css() {
    return src([SRC + 'admin.scss', SRC + 'admin-bar.scss', SRC + 'editor-content.scss'], { sourcemaps: true })
        .pipe(sass({ outputStyle: 'expanded' }).on('error', sass.logError))
        .pipe(autoprefixer({ cascade: false }))
        .pipe(dest(DEST + 'css', { sourcemaps: true }))
        .pipe(browserSync.stream())
        .pipe(cleanCSS({ debug: true }, (details) => {
            console.log(`${details.name}: ${details.stats.originalSize} -> ${details.stats.minifiedSize}`);
        }))
        .pipe(rename({ suffix: '.min' }))
        .pipe(dest(DEST + 'css'));
}

export function js() {
    return src(
        [
            SRC + 'admin.js',
            SRC + 'core.js',
            SRC + 'components/**/*.js', 
            SRC + 'pages/**/*.js'
        ],
        { sourcemaps: false }
    )
        .pipe(concat('scripts.js'))
        .pipe(babel({ presets: [['@babel/preset-env', { targets: 'defaults' }]] }))
        .pipe(dest(DEST + 'js'))
        .pipe(terser())
        .pipe(concat('admin.min.js'))
        // .pipe(sourcemaps.write('.'))
        .pipe(dest(DEST + 'js'))
        .pipe(browserSync.stream());
}

function maintenanceCss() {
    return src(SRC + 'maintenance/maintenance.scss', { sourcemaps: true })
        .pipe(sass({ outputStyle: 'expanded' }).on('error', sass.logError))
        .pipe(autoprefixer({ cascade: false }))
        .pipe(concat('maintenance.min.css'))
        .pipe(dest(DEST + 'css'))
        .pipe(browserSync.stream());
}

function maintenanceJs() {
    return src(SRC + 'maintenance/maintenance.js')
        .pipe(babel({
            presets: ['@babel/preset-env'],
        }))
        .pipe(terser())
        .pipe(concat('maintenance.min.js'))
        .pipe(dest(DEST + 'js'))
        .pipe(browserSync.stream());
}

export function pluginsCss() {
    return src([SRC + 'assets/plugins/*.css', '!' + SRC + 'assets/plugins/_*.css'])
        .pipe(dest(DEST + 'css'));    
}

export function pluginsJs() {
    return src([SRC + 'assets/plugins/*.js', '!' + SRC + 'assets/plugins/_*.js'])
        .pipe(dest(DEST + 'js'));
}

function watcher() {
    browserSync.init({
        server: DEST,
        port: 8191,
        injectChanges: false,
        notify: false,
    });
    watch(SRC + '**/*.pug', html);
    watch([SRC + '**/*.scss', '!' + SRC + 'assets/**/*.scss'], css);
    watch([SRC + 'admin.js', SRC + 'core.js', SRC + 'components/**/*.js', SRC + 'pages/**/*.js'], js);
    watch(SRC + 'maintenance/*.scss', maintenanceCss);
    watch(SRC + 'maintenance/*.js', maintenanceJs);
}

/**
 * Export tasks
 */
export const build = series(clean, images, fonts, html, css, js, pluginsCss, pluginsJs, editors, fontawesome, maintenanceCss, maintenanceJs);
export const plugins = parallel(pluginsCss, pluginsJs, editors, fontawesome);
export const start = series(html, css, js, watcher);

export default build;