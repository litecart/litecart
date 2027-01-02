import gulp from 'gulp';
import cleancss from '@sequencemedia/gulp-clean-css';
import concat from 'gulp-concat';
import path from 'node:path';
import download from 'gulp-fetch';
import header from 'gulp-header';
import rename from 'gulp-rename';
import replace from 'gulp-replace';
import * as dartSass from 'sass';
import gulpSass from 'gulp-sass';
import sourcemaps from '@sequencemedia/gulp-sourcemaps';
import uglify from 'gulp-uglify';
import { Transform } from 'stream';

import packageData from './package.json' with { type: 'json' };

const sass = gulpSass(dartSass);
const sassOptions = { charset: false };

const banner = [
	'/*!',
	'	<%= pkg.title %> v<%= pkg.version %> - <%= pkg.description %>',
	'	Link: <%= pkg.homepage %>',
	'	License: <%= pkg.license %>',
	'	Author: <%= pkg.author.name %>',
	'*/',
	'',
	'',
].join('\n');

const tabify = function() {
	const indentSize = 2;
	return new Transform({
		objectMode: true,
		transform(file, _, cb) {
			if (file.isBuffer()) {
				let contents = file.contents.toString();
				const newline = contents.indexOf('\r\n') !== -1 ? '\r\n' : '\n';
				const lines = contents.split(/\r\n|\n/);
				for (let i = 0; i < lines.length; i++) {
					const line = lines[i];
					const m = line.match(/^([ \t]*)/);
					if (!m) continue;
					const ws = m[1];
					if (!ws) continue;
					let spaceCount = 0;
					for (const ch of ws) {
						if (ch === '\t') spaceCount += indentSize;
						else spaceCount += 1;
					}
					const tabs = Math.floor(spaceCount / indentSize);
					let leftover = spaceCount % indentSize;
					const rest = line.slice(ws.length);
					// For comment lines that start with '*', ensure there is at least one space
					// after the tabs so the asterisk remains separated ("\t * ...").
					if (rest.startsWith('*') && leftover === 0) leftover = 1;
					lines[i] = '\t'.repeat(tabs) + (leftover ? ' '.repeat(leftover) : '') + rest;
				}
				contents = lines.join(newline);
				file.contents = Buffer.from(contents);
			}
			cb(null, file);
		}
	});
}

// Map Sass sources relative to the CSS directory
const fixSassSources = function(cssDir) {
	return sourcemaps.mapSources((source, file) => /\.scss$/i.test(source)
		? path.relative(cssDir, path.resolve(file.base, decodeURIComponent(source))).replace(/\\/g, '/')
		: source);
};

gulp.task('scss-framework', function() {
	const regular = gulp.src('src/assets/litecore/scss/*.scss')
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(tabify()) // Use tab indentation
		.pipe(gulp.dest('src/assets/litecore/css/', { overwrite: true }));

	const minified = gulp.src('src/assets/litecore/scss/*.scss')
		.pipe(sourcemaps.init())
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(cleancss())
		.pipe(fixSassSources('src/assets/litecore/css'))
		.pipe(rename({ extname: '.min.css' }))
		.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/assets/litecore/css/', { overwrite: true }));

	return Promise.all([regular, minified]);
});

// Build and uglify JS files
gulp.task('js-framework', function() {
	return gulp
		.src('src/assets/litecore/js/framework/*.js')
		.pipe(concat('framework.js', {'newLine': '\r\n\r\n'}))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(gulp.dest('src/assets/litecore/js/', { overwrite: true }))
		.pipe(sourcemaps.init())
		.pipe(uglify())
		.pipe(rename({ extname: '.min.js' }))
		.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/assets/litecore/js/', { overwrite: true }));
});

gulp.task('scss-backend', function() {
	const variables = gulp.src('src/backend/template/scss/[v]ariables.scss') // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(tabify())
		.pipe(gulp.dest('src/backend/template/css/', { overwrite: true }));

	// Unminified app.css (no sourcemap)
	const regular = gulp.src(['src/backend/template/scss/app/[m]ain.scss']) // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(tabify())
		.pipe(rename({ basename: 'app', extname: '.css' }))
		.pipe(gulp.dest('src/backend/template/css/', { overwrite: true }));

	// Minified app.min.css with sourcemap referencing the SCSS sources
	const minified = gulp.src(['src/backend/template/scss/app/[m]ain.scss']) // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sourcemaps.init())
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(rename({ basename: 'app' }))
		.pipe(cleancss())
		.pipe(fixSassSources('src/backend/template/css'))
		.pipe(rename({ extname: '.min.css' }))
		.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/backend/template/css/', { overwrite: true }));

	return Promise.all([variables, regular, minified])
});

// Build and uglify JS files
gulp.task('js-backend', function() {
	return gulp
		.src('src/backend/template/js/app/*.js')
		.pipe(concat('app.js', {'newLine': '\r\n\r\n'}))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(tabify()) // Use tab indentation
		.pipe(gulp.dest('src/backend/template/js/', { overwrite: true }))
		.pipe(sourcemaps.init())
		.pipe(uglify())
		.pipe(rename({ extname: '.min.js' }))
		//.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/backend/template/js/', { overwrite: true }));
});

// Build and uglify JS files
gulp.task('js-trumbowyg', function() {
	return gulp
		.src('src/assets/trumbowyg/trumb*wyg.js')
		.pipe(sourcemaps.init())
		.pipe(uglify())
		.pipe(rename({ extname: '.min.js' }))
		//.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/assets/trumbowyg/', { overwrite: true }));
});

gulp.task('scss-frontend', function() {
	const variables = gulp.src('src/frontend/templates/default/scss/[v]ari*bles.scss') // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(tabify()) // Use tab indentation
		.pipe(cleancss())
		.pipe(gulp.dest('src/frontend/templates/default/css/', { overwrite: true }));

	// Store-front application styles: scss/app/main.scss → css/app.css
	const appRegular = gulp.src(['src/frontend/templates/default/scss/app/[m]ain.scss']) // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(tabify()) // Use tab indentation
		.pipe(rename({ basename: 'app', extname: '.css' }))
		.pipe(gulp.dest('src/frontend/templates/default/css/', { overwrite: true }));

	const appMinified = gulp.src(['src/frontend/templates/default/scss/app/[m]ain.scss']) // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sourcemaps.init())
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(cleancss())
		.pipe(fixSassSources('src/frontend/templates/default/css'))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(rename({ basename: 'app', extname: '.min.css' }))
		.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/frontend/templates/default/css/', { overwrite: true }));

	// Critical styles: scss/critical.scss → css/critical.min.css (inlined in the document head)
	const critical = gulp.src(['src/frontend/templates/default/scss/[c]ritical.scss']) // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sourcemaps.init())
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(cleancss())
		.pipe(fixSassSources('src/frontend/templates/default/css'))
		.pipe(rename({ basename: 'critical', extname: '.min.css' }))
		.pipe(gulp.dest('src/frontend/templates/default/css/', { overwrite: true }));

	// Page styles: scss/catalog.scss, scss/checkout.scss
	const pagesSource = ['src/frontend/templates/default/scss/*.scss', '!src/frontend/templates/default/scss/variables*.scss', '!src/frontend/templates/default/scss/[c]ritical.scss'];

	const pagesRegular = gulp.src(pagesSource)
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(tabify()) // Use tab indentation
		.pipe(gulp.dest('src/frontend/templates/default/css/', { overwrite: true }));

	const pagesMinified = gulp.src(pagesSource)
		.pipe(sourcemaps.init())
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(cleancss())
		.pipe(fixSassSources('src/frontend/templates/default/css'))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(rename({ extname: '.min.css' }))
		.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/frontend/templates/default/css/', { overwrite: true }));

	return Promise.all([variables, appRegular, appMinified, critical, pagesRegular, pagesMinified]);
});

// Installer styles: scss/install.scss → css/install.css
gulp.task('scss-install', function() {
	return gulp.src('src/install/template/scss/[i]nstall.scss') // Glob dynamics to prevent error "File not found with singular glob"
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(tabify())
		.pipe(gulp.dest('src/install/template/css/', { overwrite: true }));
});

gulp.task('js-frontend', function() {
	return gulp.src('src/frontend/templates/default/js/app/*.js')
		.pipe(concat('app.js', {'newLine': '\r\n\r\n'}))
		.pipe(header(banner, { pkg: packageData }))
		.pipe(gulp.dest('src/frontend/templates/default/js/', { overwrite: true }))
		//.pipe(sourcemaps.init())
		.pipe(uglify())
		.pipe(rename({ extname: '.min.js' }))
		//.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(gulp.dest('src/frontend/templates/default/js/', { overwrite: true }));
});

// Task to compile and minify Trumbowyg SCSS
gulp.task('scss-trumbowyg', function() {
	return gulp
		.src('src/assets/trumbowyg/ui/*.scss')
		.pipe(sass(sassOptions).on('error', sass.logError))
		.pipe(tabify()) // Use tab indentation
		//.pipe(gulp.dest('src/assets/trumbowyg/ui/'))
		//.pipe(sourcemaps.write('.', { includeContent: false }))
		.pipe(cleancss())
		.pipe(rename({ extname: '.min.css' }))
		.pipe(gulp.dest('src/assets/trumbowyg/ui/'))
		.pipe(sourcemaps.write('.', { includeContent: false }));
});

// Lint PHP files
gulp.task('phplint', function() {
	return gulp
		.src('src/**/*.php')
		.pipe(phplint())
		.pipe(phplint.reporter('fail'));
});

gulp.task('iconly', function() {
	download({ url: 'https://dev.iconly.io/public/OoTc8FJRmnEY/iconly.woff2', filename: 'fonticons.woff2' })
		.pipe(gulp.dest('src/assets/litecore/fonts/'));

	return download({ url: 'https://dev.iconly.io/public/OoTc8FJRmnEY/iconly.css', filename: '_fonticons.scss' })
		.pipe(replace(/^\/\*\!.*?(?=\n.icon-)/gs, [
			'',
			'@font-face {',
			'	font-display: swap;',
			'	font-family: "LiteCore";',
			'	font-style: normal;',
			'	font-weight: 400;',
			`	src: url("../fonts/fonticons.woff2?${Math.floor(Date.now() / 1000)}") format("woff2");`,
			'}',
			'',
			'[class^="icon-"], [class*=" icon-"] {',
			'	display: inline-block;',
			'	font-family: "LiteCore" !important;',
			'	font-weight: 400;',
			'	font-style: normal;',
			'	font-variant: normal;',
			'	text-rendering: auto;',
			'	text-align: center;',
			'	-moz-osx-font-smoothing: grayscale;',
			'	-webkit-font-smoothing: antialiased;',
			'}',
			'',
			'.icon-lg {',
			'	font-size: 1.25rem;',
			'}',
		].join('\n')))
		.pipe(replace(/(\.icon-[^:]+:before)\s*\{\s*([^}]+?)\s*\}\s*/g, '$1 { $2 }\n'))
		.pipe(tabify()) // Use tab indentation
		.pipe(gulp.dest('src/assets/litecore/scss/framework/'));
});

// Watch files for changes
gulp.task('watch', function() {
	gulp.watch('src/assets/litecore/scss/**/*.scss', gulp.series('scss-framework'))
	gulp.watch('src/assets/litecore/ts/framework/*.ts', gulp.series('js-framework'))
	gulp.watch('src/assets/trumbowyg/trumbowyg.js', gulp.series('js-trumbowyg'))
	gulp.watch('src/assets/trumbowyg/**/*.scss', gulp.series('scss-trumbowyg'))
	gulp.watch('src/backend/template/scss/**/*.scss', gulp.series('scss-backend'))
	gulp.watch('src/backend/template/js/app/*.js', gulp.series('js-backend'))
	gulp.watch('src/frontend/templates/default/scss/**/*.scss', gulp.series('scss-frontend'))
	gulp.watch('src/frontend/templates/default/js/app/*.js', gulp.series('js-frontend'))
	gulp.watch('src/install/template/scss/**/*.scss', gulp.series('scss-install'))
});

// Task aliases
const buildTasks = [
	'js-framework',
	'js-backend',
	'js-frontend',
	'js-trumbowyg',
	'scss-framework',
	'scss-backend',
	'scss-frontend',
	'scss-trumbowyg',
	'scss-install',
];

gulp.task('build', gulp.series(...buildTasks));
gulp.task('build:watch', gulp.series(...buildTasks, 'watch'));
gulp.task('update:icons', gulp.series('iconly', 'scss-framework'));

gulp.task('default', gulp.series('build:watch'));
