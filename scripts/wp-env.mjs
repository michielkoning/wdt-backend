import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { cpSync, existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { homedir } from 'node:os';
import { join, resolve } from 'node:path';

// The helper may be launched from another WDT worktree that predates this tooling.
const tools = resolve(import.meta.dirname, '..');
const root = process.cwd();
const id = createHash('sha256').update(root).digest('hex').slice(0, 16);
const state = join(homedir(), '.wp-env', 'wdt-' + id);
const config = join(state, '.wp-env.json');
const plugin = 'advanced-custom-fields-pro';
const cli = join(tools, 'node_modules/.bin/wp-env');
const composeEnv = join(state, 'ports.env');

// Never inherit an unrelated Compose project, wp-env cache or port override.
const environment = Object.fromEntries(Object.entries(process.env)
	.filter(([key]) => !/^(COMPOSE_|WP_ENV_)/.test(key)));
environment.COMPOSE_ENV_FILES = composeEnv;

function env(...args) {
	execFileSync(cli, args, { cwd: state, env: environment, stdio: 'inherit' });
}

function siteUrl() {
	const { port } = JSON.parse(readFileSync(config));
	return 'http://localhost:' + port;
}

async function start() {
	if (existsSync(config)) throw new Error('Already provisioned. Run npm run env:clean before restarting.');
	if (!existsSync(join(root, 'inc/content/show.php'))) throw new Error('Run from the WDT theme root.');
	const common = execFileSync('git', ['rev-parse', '--path-format=absolute', '--git-common-dir'], { cwd: root, encoding: 'utf8' }).trim();
	const source = process.env.WDT_ACF_PRO_PATH || resolve(common, '../../../plugins', plugin);
	if (!existsSync(join(source, 'acf.php'))) {
		throw new Error('Set WDT_ACF_PRO_PATH to the ACF PRO plugin directory.');
	}

	const settings = JSON.parse(readFileSync(join(tools, '.wp-env.json')));
	settings.mappings['wp-content/themes/wdt'] = root;
	settings.mappings['wp-content/wdt-tests'] = import.meta.dirname;
	settings.plugins = ['./' + plugin];
	// Let the OS choose a free HTTP port. Docker allocates the database port.
	const server = createServer();
	await new Promise((ok, fail) => server.once('error', fail).listen(0, '127.0.0.1', ok));
	settings.port = server.address().port;
	server.close();

	mkdirSync(join(homedir(), '.wp-env'), { recursive: true });
	mkdirSync(state, { mode: 0o700 });
	try {
		cpSync(source, join(state, plugin), { recursive: true });
		writeFileSync(composeEnv, 'WP_ENV_PORT=127.0.0.1:' + settings.port + '\nWP_ENV_MYSQL_PORT=127.0.0.1:\n');
		writeFileSync(config, JSON.stringify(settings));
		env('start');
		env('run', 'cli', 'wp', 'theme', 'activate', 'wdt');
		console.log('WDT ready at ' + siteUrl());
	} catch (error) {
		clean();
		throw error;
	}
}

async function test() {
	env('run', 'cli', 'wp', 'eval-file', 'wp-content/wdt-tests/wp-env-smoke.php');
	for (const route of ['shows', 'directors', 'authors']) {
		const url = siteUrl() + '/wp-json/wp/v2/' + route + '?acf_format=standard';
		const response = await fetch(url, { redirect: 'error', signal: AbortSignal.timeout(15000) });
		if (!response.ok || !Array.isArray(await response.json())) {
			throw new Error('Expected a REST collection at ' + url + ' (HTTP ' + response.status + ')');
		}
		console.log('PASS ' + url);
	}
}

function clean() {
	if (existsSync(config)) env('cleanup', '--force');
	rmSync(state, { recursive: true, force: true });
}

switch (process.argv[2]) {
	case 'start': await start(); break;
	case 'test': await test(); break;
	case 'clean': clean(); break;
	case 'wp': env('run', 'cli', 'wp', ...process.argv.slice(3)); break;
	case 'check':
		await start();
		try {
			await test();
		} finally {
			clean();
		}
		break;
	default: throw new Error('Expected start, test, clean, wp or check.');
}
