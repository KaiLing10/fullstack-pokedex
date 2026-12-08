import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Without it, `npm run dev` blocks /_next/hmr for a page opened at 127.0.0.1 and the page never
  // hydrates (seen 2026-12-08). Production is not affected.
  allowedDevOrigins: ["127.0.0.1"],
  images: {
    // Must match the allow-list in lib/api/parse.ts: any other remote URL makes next/image throw in
    // development, and the image optimiser refuses it with a 400 in production.
    remotePatterns: [
      {
        protocol: "https",
        hostname: "raw.githubusercontent.com",
        port: "",
        pathname: "/PokeAPI/sprites/**",
        search: "",
      },
    ],
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
