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

const filterAllPages = () => filter((file) => file.path.includes('pages'));
const filterPages = () => filter(['**/*.pug', '!**/_*.pug']);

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

export function sounds() {
    return src(SRC + 'assets/sounds/sys.json', { encoding: false })
        .pipe(dest(DEST + 'sys/'));
}

export function html() {
    // Thêm { encoding: 'utf8' } vào src để ép Gulp đọc đúng định dạng tiếng Việt
    return src(SRC + '**/*.pug', { since: lastRun(html), encoding: 'utf8' }) 
        .pipe(dependents(dependentsPugConfig))
        .pipe(filterAllPages())
        .pipe(filterPages())
        .pipe(pug({ pretty: '    ' }))
        .pipe(rename({ dirname: '' }))
        .pipe(dest(DEST))
        .pipe(browserSync.stream({once: true}));
}

// Build CSS dùng chung (main.scss)
export function commonCSS() {
    return src(SRC + 'main.scss', { sourcemaps: true })
        .pipe(sass({ outputStyle: 'expanded' }).on('error', sass.logError))
        .pipe(autoprefixer({ cascade: false }))
        .pipe(dest(DEST + 'css', { sourcemaps: true }))
        .pipe(cleanCSS())
        .pipe(rename({ suffix: '.min' }))
        .pipe(dest(DEST + 'css'))
        .pipe(browserSync.stream());
}

// Build CSS riêng cho từng page (giữ nguyên cấu trúc file)
export function pageCSS() {
    return src(SRC + 'pages/**/*.scss')
        .pipe(sass({ outputStyle: 'expanded' }).on('error', sass.logError))
        .pipe(autoprefixer({ cascade: false }))
        .pipe(cleanCSS())
        .pipe(rename(path => {
            path.dirname = ""; // Đưa hết ra ngoài folder css/pages/
            path.basename = path.basename.toLowerCase() + '.min';
        }))
        .pipe(dest(DEST + 'css/pages'))
        .pipe(browserSync.stream());
}

// Build JS dùng chung (main + shared components)
export function commonJS() {
    return src([SRC + 'main.js', SRC + 'components/_base/**/*.js'])
        .pipe(concat('main.js'))
        .pipe(babel({ presets: ['@babel/preset-env'] }))
        .pipe(dest(DEST + 'js'))
        .pipe(terser())
        .pipe(rename({ suffix: '.min' }))
        .pipe(dest(DEST + 'js'));
}

// Build JS riêng cho từng page
export function pageJS() {
    return src(SRC + 'pages/**/*.js')
        .pipe(babel({ presets: ['@babel/preset-env'] }))
        .pipe(terser())
        .pipe(rename(path => {
            path.dirname = ""; 
            path.basename = path.basename.toLowerCase() + '.min';
        }))
        .pipe(dest(DEST + 'js/pages'));
}

export function sectionJS() {
    return src(SRC + 'components/_common/**/*.js')
        .pipe(babel({ presets: ['@babel/preset-env'] }))
        .pipe(terser())
        .pipe(rename(path => {
            path.dirname = ""; 
            path.basename = path.basename.toLowerCase() + '.min';
        }))
        .pipe(dest(DEST + 'js/common'));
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

    // 1. Watch Pug: Theo dõi toàn bộ file .pug trong src
    watch(SRC + '**/*.pug', html);
    
    // 2. Watch CSS: 
    // Theo dõi TẤT CẢ file .scss trong src (bao gồm _core, objects, components, pages)
    // Khi bất kỳ file nào đổi, chúng ta chạy cả commonCSS và pageCSS để đảm bảo tính kế thừa
    watch([SRC + '**/*.scss', '!' + SRC + 'assets/**/*.scss'], series(commonCSS, pageCSS));

    // 3. Watch JS
    watch([SRC + 'main.js', SRC + 'components/_base/**/*.js'], commonJS);
    watch([SRC + 'main.js', SRC + 'components/_common/**/*.js'], sectionJS);
    watch(SRC + 'pages/**/*.js', pageJS);

    // 4. Watch Assets (Optional nhưng nên có)
    // watch(SRC + 'assets/images/**/*', images);
}

/**
 * Export tasks
 */
// Gom nhóm lại cho gọn
const css = parallel(commonCSS, pageCSS);
const js = parallel(commonJS, sectionJS, pageJS);

export const build = series(clean, images, fonts, sounds, html, css, js, pluginsCss, pluginsJs);
export const plugins = parallel(pluginsCss, pluginsJs);
export const start = series(html, css, js, watcher);

export default build;