import { defineConfig } from "vitest/config";

export default defineConfig({
  // Resolves the "@/" imports from tsconfig.json, so the alias lives in one place.
  resolve: { tsconfigPaths: true },
});
