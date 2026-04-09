import gulp from 'gulp';
import glob from 'glob';
import rename from 'gulp-rename';
import { reload } from './browsersync.js';
import eventStream from 'event-stream';

const blockJsonTasks = {};

// Loop through the block json files to make separate tasks/watches to optimize speed.
const blockSCSSFiles = glob.sync('./acf-blocks/**/src/block.json');
if (blockSCSSFiles) {
	blockSCSSFiles.forEach((file) => {
		const matches = file.match(/acf-blocks\/([a-zA-Z0-9\-]+)\//i);
		if (null !== matches) {
			const taskName = `block-json:${matches[1]}`;

			const fileDir = file.substring(0, file.lastIndexOf('/'));

			blockJsonTasks[taskName] = {
				src: fileDir + '/block.json',
				watch: [fileDir + '/block.json'],
			};
		}
	}, {});
}

function tsToJS(wpDefinedAsset) {
	if (wpDefinedAsset instanceof Array) {
		return wpDefinedAsset.map((asset) => asset.replace('.tsx', '.js').replace('.ts', '.js'));
	}

	return wpDefinedAsset.replace('.tsx', '.js').replace('.ts', '.js');
}

function editJSONFiles() {
	return eventStream.map((file, cb) => {
		const fileContent = file.contents.toString();
		const blockJson = JSON.parse(fileContent);

		if ('undefined' !== typeof blockJson.script) {
			blockJson.script = tsToJS(blockJson.script);
		}

		// Add providesContext to pass data to child blocks
		if ('undefined' === typeof blockJson.providesContext) {
			blockJson.providesContext = {};
		}
		if ('undefined' === typeof blockJson.providesContext.acf_data) {
			blockJson.providesContext.acf_data = 'data';
		}

		// Add usesContext to receive data from parent blocks
		if ('undefined' === typeof blockJson.usesContext) {
			blockJson.usesContext = [];
		}
		if (!blockJson.usesContext.includes('acf_data')) {
			blockJson.usesContext.push('acf_data');
		}

		// Add example with is_preview if it doesn't exist
		if ('undefined' === typeof blockJson.example) {
			blockJson.example = {};
		}
		if ('undefined' === typeof blockJson.example.attributes) {
			blockJson.example.attributes = {};
		}
		if ('undefined' === typeof blockJson.example.attributes.mode) {
			blockJson.example.attributes.mode = 'preview';
		}
		if ('undefined' === typeof blockJson.example.attributes.data) {
			blockJson.example.attributes.data = {};
		}
		if ('undefined' === typeof blockJson.example.attributes.data._is_preview) {
			blockJson.example.attributes.data._is_preview = 'true';
		}

		// Add "module" to postTypes under acf (only if postTypes already exists and has values)
		if ('undefined' !== typeof blockJson.acf && 'undefined' !== typeof blockJson.acf.postTypes) {
			if (Array.isArray(blockJson.acf.postTypes)) {
				if (blockJson.acf.postTypes.length > 0 && !blockJson.acf.postTypes.includes('module')) {
					blockJson.acf.postTypes.push('module');
				}
			} else if (blockJson.acf.postTypes) {
				blockJson.acf.postTypes = [blockJson.acf.postTypes, 'module'];
			}
		}

		// update the vinyl file
		file.contents = new Buffer.from(JSON.stringify(blockJson));

		// send the updated file down the pipe
		cb(null, file);

		return file;
	});
}

// Create tasks
Object.entries(blockJsonTasks).forEach(([index, item]) => {
	gulp.task(index, () => {
		return gulp
			.src(item.src, { base: 'src/' })
			.pipe(editJSONFiles())
			.pipe(
				rename(function (file) {
					file.dirname = file.dirname.replace('/src', '/dist');
				})
			)
			.pipe(gulp.dest('dist/'))
			.pipe(reload({ stream: true }));
	});
});

// Create grouped tasks.
gulp.task('block-json', gulp.parallel(...Object.keys(blockJsonTasks)));

gulp.task('block-json:watch', (done) => {
	Object.entries(blockJsonTasks).forEach(([index, item]) => {
		gulp.watch(item.watch, gulp.series(index));
	});

	done();
});
