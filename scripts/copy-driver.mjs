import { copyFileSync, mkdirSync } from 'node:fs'

const target = 'resources/driver'
mkdirSync(target, { recursive: true })
for (const [source, name] of [
    ['dist/driver.js.mjs', 'driver.js'],
    ['dist/driver.css', 'driver.css'],
    ['license', 'LICENSE'],
]) {
    copyFileSync('node_modules/driver.js/' + source, target + '/' + name)
}
