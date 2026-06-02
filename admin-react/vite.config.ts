import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  base: '/qr-redirect/admin/assets/react-admin/',
  build: {
    outDir: '../admin/assets/react-admin',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: 'src/main.tsx'
    }
  }
});
