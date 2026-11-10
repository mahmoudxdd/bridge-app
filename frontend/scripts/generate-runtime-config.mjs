import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const frontendDirectory = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const envFile = resolve(frontendDirectory, '.env');
const outputFile = resolve(frontendDirectory, 'src/assets/runtime-config.json');
const proxyFile = resolve(frontendDirectory, 'proxy.conf.json');

function parseEnvFile(contents) {
  const variables = {};

  for (const line of contents.split(/\r?\n/)) {
    const match = line.match(/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/);
    if (!match) {
      continue;
    }

    let value = match[2];
    if (
      (value.startsWith('"') && value.endsWith('"'))
      || (value.startsWith("'") && value.endsWith("'"))
    ) {
      value = value.slice(1, -1);
    }

    variables[match[1]] = value;
  }

  return variables;
}

let fileVariables = {};
try {
  fileVariables = parseEnvFile(await readFile(envFile, 'utf8'));
} catch (error) {
  if (error.code !== 'ENOENT') {
    throw error;
  }
}

const apiUrl = (process.env.API_URL ?? fileVariables.API_URL)?.trim();
if (!apiUrl) {
  throw new Error(`API_URL is not set. Add it to ${envFile} or the process environment.`);
}

if (apiUrl.startsWith('/')) {
  if (apiUrl.startsWith('//')) {
    throw new Error('API_URL must be an absolute HTTP(S) URL or a same-origin path.');
  }
} else {
  let parsedUrl;
  try {
    parsedUrl = new URL(apiUrl);
  } catch {
    throw new Error('API_URL must be an absolute HTTP(S) URL or a same-origin path.');
  }

  if (!['http:', 'https:'].includes(parsedUrl.protocol) || parsedUrl.username || parsedUrl.password) {
    throw new Error('API_URL must use HTTP or HTTPS and must not contain credentials.');
  }
}

const normalizedApiUrl = apiUrl.replace(/\/+$/, '');
const proxyTarget = (process.env.API_PROXY_TARGET ?? fileVariables.API_PROXY_TARGET)?.trim();

let proxyConfiguration = {};
if (proxyTarget) {
  let parsedProxyTarget;
  try {
    parsedProxyTarget = new URL(proxyTarget);
  } catch {
    throw new Error('API_PROXY_TARGET must be an absolute HTTP(S) URL.');
  }

  if (
    !['http:', 'https:'].includes(parsedProxyTarget.protocol)
    || parsedProxyTarget.username
    || parsedProxyTarget.password
  ) {
    throw new Error('API_PROXY_TARGET must use HTTP or HTTPS and must not contain credentials.');
  }

  proxyConfiguration = {
    '/api': {
      target: proxyTarget.replace(/\/+$/, ''),
      changeOrigin: true,
    },
  };
}

await mkdir(dirname(outputFile), { recursive: true });
await writeFile(outputFile, `${JSON.stringify({ apiUrl: normalizedApiUrl }, null, 2)}\n`);
await writeFile(proxyFile, `${JSON.stringify(proxyConfiguration, null, 2)}\n`);
console.log(`Generated runtime API configuration: ${normalizedApiUrl}`);
