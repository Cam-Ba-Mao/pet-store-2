import gulp from 'gulp';
const { src, dest, lastRun, watch, series, parallel } = gulp;

import autoprefixer from 'gulp-autoprefixer';
import babel from 'gulp-babel';
import browserSyncConnector from 'browser-sync';
const browserSync = browserSyncConnector.create();
import cleanCSS from 'gulp-clean-css';
import { deleteAsync } from 'del';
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
import concat from 'gulp-concat';
import { buildSync } from 'esbuild';

/**
 * Define paths
 */
const SRC = 'src/';
const DEST = '../assets/';

/**
 * Tasks
 */

export function clean() {
    return deleteAsync([DEST], { force: true });
}

// 1. Task optimize các định dạng ảnh thông thường
export function optimizeImages() {
    return src([SRC + 'images/**/*.{jpg,jpeg,png,webp,gif,svg}'], { since: lastRun(optimizeImages), encoding: false })
        .pipe(newer(DEST + 'images'))
        .pipe(sharpOptimizeImages({
            jpg_to_jpg: { quality: 80 },
            png_to_png: { quality: 80, compressionLevel: 9 },
            webp_to_webp: { quality: 80 },
            gif_to_gif: {},
        }))
        .pipe(dest(DEST + 'images'));
}

// 2. Task copy file .ico
export function copyIco() {
    return src([SRC + 'images/**/*.ico'], { since: lastRun(copyIco), encoding: false })
        .pipe(newer(DEST + 'images'))
        .pipe(dest(DEST + 'images'));
}

// 3. Gộp lại thành task images chính
export const images = parallel(optimizeImages, copyIco);

// Copy Font-Awesome
export function fontawesome() {
    return src([SRC + 'font-awesome/**/*'], { encoding: false })
        .pipe(dest(DEST + 'font-awesome'));
}

// Biên dịch SCSS ở src/css/style.scss -> assets/css/
export function css() {
    return src(SRC + 'css/style.scss', { sourcemaps: true })
        .pipe(sass({ outputStyle: 'expanded' }).on('error', sass.logError))
        .pipe(autoprefixer({ cascade: false }))
        .pipe(dest(DEST + 'css', { sourcemaps: true }))
        .pipe(cleanCSS({ debug: true }))
        .pipe(rename({ suffix: '.min' }))
        .pipe(dest(DEST + 'css'))
        .pipe(browserSync.stream());
}

// 1. Gộp tất cả các file trong src/js/module/*.js thành 1 file assets/js/script.js
// export function jsModules() {
//     return src([SRC + 'js/module/*.js'])
//         .pipe(concat('script.js'))
//         .pipe(babel({ presets: ['@babel/preset-env'] }))
//         .pipe(terser())
//         .pipe(dest(DEST + 'js'))
//         .pipe(browserSync.stream());
// }

export function jsModules(cb) {
    buildSync({
        entryPoints: [SRC + 'js/module/09-app.js'], // Chỉ cần chỉ định file đầu vào chính
        bundle: true,
        minify: true,
        sourcemap: true,
        target: ['es2015'],
        outfile: DEST + 'js/script.js',
    });
    browserSync.reload();
    cb();
}

// 2. Xử lý các file JS nằm ngoài module (src/js/*.js) -> giữ nguyên tên và copy sang assets/js/
export function jsRoot() {
    return src([SRC + 'js/*.js'])
        .pipe(babel({ presets: ['@babel/preset-env'] }))
        .pipe(terser())
        .pipe(dest(DEST + 'js'))
        .pipe(browserSync.stream());
}

// Gộp các sub-task JS thành 1 task chính
export const js = parallel(jsModules, jsRoot);

// Copy plugin CSS (không minify) -> assets/css/
export function pluginsCss() {
    return src([SRC + 'plugins/**/*.css'], { encoding: false })
        .pipe(dest(DEST + 'css'))
        .pipe(browserSync.stream());
}

// Copy plugin JS (không minify) -> assets/js/
export function pluginsJs() {
    return src([SRC + 'plugins/**/*.js'], { encoding: false })
        .pipe(dest(DEST + 'js'))
        .pipe(browserSync.stream());
}

function watcher() {
    browserSync.init({
        server: './',
        port: 8191,
        injectChanges: false,
        notify: false,
    });
    watch(SRC + 'css/**/*.scss', css);
    watch(SRC + 'js/**/*.js', js);
    watch(SRC + 'plugins/**/*.css', pluginsCss);
    watch(SRC + 'plugins/**/*.js', pluginsJs);
    watch(SRC + 'images/**/*', images);
}

/**
 * Export tasks
 */
export const plugins = parallel(pluginsCss, pluginsJs);
export const build = series(clean, parallel(images, fontawesome, css, js, pluginsCss, pluginsJs));
export const start = series(build, watcher);

export default build;