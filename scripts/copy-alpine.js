const fs = require('fs');
const path = require('path');

const source = path.join(__dirname, '..', 'node_modules', 'alpinejs', 'dist', 'cdn.min.js');
const targetDir = path.join(__dirname, '..', 'assets', 'js', 'vendor');
const target = path.join(targetDir, 'alpine.min.js');

if (!fs.existsSync(source)) {
	console.error('Run npm install first.');
	process.exit(1);
}

fs.mkdirSync(targetDir, { recursive: true });
fs.copyFileSync(source, target);
console.log('Alpine.js copied to assets/js/vendor/alpine.min.js');
