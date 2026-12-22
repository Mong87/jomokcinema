import { defineConfig } from 'vite';
import path from 'node:path';

export default defineConfig({
  root: path.resolve('web'),
  envDir: path.resolve('.'),
  publicDir: false,
  build: {
    outDir: path.resolve('dist'),
    emptyOutDir: true,
    target: 'esnext',
  },
  server: {
    proxy: {
      '/api': 'http://localhost:8080',
      '/assets': 'http://localhost:8080',
    },
  },
});
