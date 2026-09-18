import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tailwindcss from "@tailwindcss/vite";
import tsConfigPaths from "vite-tsconfig-paths";
import { gzipSync } from "node:zlib";
import { readdir, readFile, writeFile } from "node:fs/promises";
import { resolve } from "node:path";

function precompressAssets() {
  return {
    name: "precompress-assets",
    apply: "build" as const,
    async writeBundle(outputOptions: { dir?: string }) {
      const outputDirectory = outputOptions.dir ?? resolve(process.cwd(), "dist");
      const assetsDirectory = resolve(outputDirectory, "assets");
      const files = await readdir(assetsDirectory);
      await Promise.all(
        files
          .filter((file) => file.endsWith(".js") || file.endsWith(".css"))
          .map(async (file) => {
            const contents = await readFile(resolve(assetsDirectory, file));
            await writeFile(
              resolve(assetsDirectory, `${file}.gz`),
              gzipSync(contents, { level: 9 }),
            );
          }),
      );
    },
  };
}

export default defineConfig({
  base: "/wp-content/themes/zellij-luxury-tiles-main/dist/",
  plugins: [tailwindcss(), react(), tsConfigPaths(), precompressAssets()],
  publicDir: "public",
  build: {
    outDir: "dist",
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: "src/wordpress-entry.tsx",
    },
  },
});
