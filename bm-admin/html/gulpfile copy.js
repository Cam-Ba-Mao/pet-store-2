const { src, dest, lastRun, watch, series, parallel } = require('gulp');
const autoprefixer = require('gulp-autoprefixer');
const babel = require('gulp-babel');
const browserSync = require('browser-sync').create();
const cleanCSS = require('gulp-clean-css');
const concat = require('gulp-concat');
const del = require('del');
const debug = require('gulp-debug');
const dependents = require('gulp-dependents');
const filter = require('gulp-filter');
const imagemin = require('gulp-imagemin');
const newer = require('gulp-newer');
const pug = require('gulp-pug');
const rename = require('gulp-rename');
// const sass = require('gulp-sass')(require('sass'));
const sass = require('sass');  // Đảm bảo dùng sass từ package 'sass'
const gulpSass = require('gulp-sass')(sass);
const sassGlob = require('gulp-sass-glob');
const uglify = require('gulp-uglify');
const paths = {
    editors: {
        src: ['src/assets/editors/**/**/*' , '!src/assets/tinymce/custom.scss'],
        dest: 'dist/editors',
        // css: 'src/assets/tinymce/custom.scss'
    }
};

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
 * Define tasks using plain functions
 */

function clean() {
    return del([DEST]);
}

function images() {
    return src([SRC + 'assets/images/**/*'], { since: lastRun(images) })
        .pipe(newer(DEST + 'images'))
        .pipe(imagemin({
            verbose: true,
        }))
        .pipe(dest(DEST + 'images'));
}

function fonts() {
    return src(SRC + 'assets/fonts/*.*')
        .pipe(dest(DEST + 'fonts/'));
}

function editors() {
    return src(paths.editors.src)
        .pipe(dest(paths.editors.dest))
}

function fontawesome() {
    return src([SRC + 'assets/font-awesome/**/*'])
        .pipe(dest(DEST + 'font-awesome'))
}

function pluginsJs() {
    return src([SRC + 'assets/plugins/*.js', '!' + SRC + 'assets/plugins/_*.js'])
        .pipe(dest(DEST + 'js'));
}

function pluginsCss() {
    return src([SRC + 'assets/plugins/*.css', '!' + SRC + 'assets/plugins/_*.css'])
        .pipe(dest(DEST + 'css'));
}

/*
 * Settings admin template
 */
function adminHtml() {
    return src(SRC + '**/*.pug', { since: lastRun(adminHtml) })
        .pipe(dependents(dependentsPugConfig))
        .pipe(filterAllPages())
        .pipe(filterPages())
        .pipe(pug({ pretty: '    ' }))
        .pipe(rename({ dirname: '' })) // Để output ra đúng nơi
        .pipe(dest(DEST))
        .pipe(browserSync.stream({once: true}));
}

function adminCss() {
    return src([
        SRC + 'admin.scss'
    ], { sourcemaps: true })
        .pipe(sassGlob())
        .pipe(gulpSass({
            outputStyle: 'expanded'
        }).on('error', gulpSass.logError))
        .pipe(autoprefixer({
            cascade: false
        }))
        .pipe(dest(DEST + 'css', { sourcemaps: true }))
        .pipe(browserSync.stream())
        .pipe(cleanCSS({ debug: true }, (details) => {
            console.log(`${details.name}: ${details.stats.originalSize}`);
            console.log(`${details.name}: ${details.stats.minifiedSize}`);
        }))
        .pipe(rename({
            suffix: '.min'
        }))
        .pipe(dest(DEST + 'css'));
}

function adminJs() {
    return src(
        [
            SRC + 'admin.js',
            SRC + 'core.js',
            SRC + 'components/**/*.js',
            SRC + 'pages/**/*.js',
        ],
        { sourcemaps: false } // 👈 object để ở tham số thứ 2
    ) // Sử dụng pattern rộng hơn để bao gồm tất cả thư mục con
        .pipe(babel({
            presets: ['@babel/preset-env'],
            compact: true, // Tối ưu hóa cho file lớn
            ignore: [/\/node_modules\//] // Bỏ qua các thư viện nếu cần thiết
        }))
        .pipe(uglify()) // Minify sau khi kết hợp
        .pipe(concat('admin.min.js'))
        .pipe(dest(DEST + 'js'))
        .pipe(browserSync.stream());
}

function maintenanceCss() {
    return src(SRC + 'maintenance/maintenance.scss', { sourcemaps: true })
        .pipe(sassGlob())
        .pipe(gulpSass({ outputStyle: 'expanded' }).on('error', gulpSass.logError))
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
        .pipe(uglify())
        .pipe(concat('maintenance.min.js'))
        .pipe(dest(DEST + 'js'))
        .pipe(browserSync.stream());
}

function bundleAdminCss() {
    return src([SRC + 'assets/bundle/**/*.css', '!' + SRC + 'assets/bundle/**/_*.css', '!' + SRC + 'assets/bundle/_*/**'])
        .pipe(concat('bundle.min.css'))
        .pipe(cleanCSS())
        .pipe(dest(DEST + 'css'));
}

function bundleAdminJs() {
    return src([SRC + 'assets/bundle/**/*.js', '!' + SRC + 'assets/bundle/**/_*.js', '!' + SRC + 'assets/bundle/_*/**'])
        .pipe(concat('bundle.min.js'))
        .pipe(uglify())
        .pipe(dest(DEST + 'js'));
}

function adminWatcher() {
    browserSync.init({
        server: {
            baseDir: DEST,  
            index: "index.html" 
        },
        port: 8193
    });

    watch(SRC + '**/*.pug', adminHtml);
    watch([SRC + '**/*.scss', '!' + SRC + 'assets/**/*.scss'], adminCss);
    watch([SRC + 'admin.js', SRC + 'core.js', SRC + 'components/**/*.js', SRC + 'pages/**/*.js'], adminJs);
    watch(SRC + 'maintenance/*.scss', maintenanceCss);
    watch(SRC + 'maintenance/*.js', maintenanceJs);

    // watch(SRC + 'assets/tinymce/*.scss', tinymceStyles);
}

/*
 * Specify if tasks run in series or parallel using `series` and `parallel`
 */
const build = series(
    clean,
    images,
    fonts,
    pluginsJs,
    pluginsCss,
    editors,
    fontawesome,
    bundleAdminCss,
    bundleAdminJs,
    adminHtml,
    adminCss,
    adminJs,
    maintenanceCss,
    maintenanceJs
);

const plugins = parallel(pluginsJs, pluginsCss, editors, fontawesome, bundleAdminCss, bundleAdminJs);
const admin = series(adminHtml, adminCss, adminJs, adminWatcher);

/*
 * You can use CommonJS `exports` module notation to declare tasks
 */

exports.clean = clean;
exports.fonts = fonts;
exports.adminHtml = adminHtml;
exports.adminCss = adminCss;
exports.adminJs = adminJs;
exports.bundleAdminCss = bundleAdminCss;
exports.bundleAdminJs = bundleAdminJs;
exports.images = images;
exports.start = admin;
exports.build = build;
exports.plugins = plugins;
exports.admin = admin;

/*
 * Define default task that can be called by just running `gulp` from cli
 */

exports.default = build;