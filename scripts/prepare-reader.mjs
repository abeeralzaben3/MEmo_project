import { mkdirSync, copyFileSync } from 'node:fs';
const dir = 'public/score-reader/';
mkdirSync(dir, { recursive: true });
for (const file of [
    'tesseract.js/dist/worker.min.js',
    'tesseract.js-core/tesseract-core-lstm.wasm.js',
    'tesseract.js-core/tesseract-core-simd-lstm.wasm.js',
    '@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz',
    '@tesseract.js-data/ara/4.0.0_best_int/ara.traineddata.gz',
]) {
    copyFileSync('node_modules/' + file, dir + file.split('/').at(-1));
}
for (const pkg of ['tesseract.js', 'tesseract.js-core']) {
    copyFileSync('node_modules/' + pkg + (pkg === 'tesseract.js' ? '/LICENSE.md' : '/LICENSE'), dir + pkg + '-LICENSE.txt');
}
