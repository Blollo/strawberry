import { readFileSync } from 'node:fs';
import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig, loadEnv } from 'vite-plus';
import vue from '@vitejs/plugin-vue';

const root = dirname(fileURLToPath(import.meta.url));

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, root, '');

  return {
    plugins: [
      vue(),
      {
        name: 'chat-guide',
        apply: 'build',
        generateBundle() {
          const source = readFileSync(new URL('./config/chat-guide.md', import.meta.url), 'utf8');
          if (!source.trim()) throw new Error('Empty chat guide');
          this.emitFile({ type: 'asset', fileName: 'config/chat-guide.md', source });
        },
      },
    ],
    build: {
      outDir: mode === 'development' ? 'dist/development/public' : 'dist/production/public',
      sourcemap: mode === 'development',
    },
    server: {
      host: '127.0.0.1',
      port: Number(env.DEV_PORT || 5173),
      strictPort: true,
      // PHP executes through the API proxy; never serve PHP source or secrets.
      fs: { deny: ['.env', '.env.*', '*.{crt,pem}', '**/.git/**', '**/config/**', '**/*.php'] },
      proxy: {
        '/api': env.DEV_API_TARGET || 'http://127.0.0.1:8080',
        '/uploads': env.DEV_API_TARGET || 'http://127.0.0.1:8080',
      },
    },
    fmt: {
      singleQuote: true,
      printWidth: 120,
      ignorePatterns: ['.agents/**', '.claude/**', 'package-lock.json'],
    },
    lint: {
      plugins: ['eslint', 'typescript', 'unicorn', 'oxc', 'vue'],
      options: { denyWarnings: true },
      ignorePatterns: ['.agents/**', '.claude/**'],
    },
    staged: {
      '*': 'vp check --fix',
      '*.php': ['mago fmt', 'mago lint --fix'],
    },
  };
});
