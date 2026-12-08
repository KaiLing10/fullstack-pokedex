import type { Metadata } from "next";
import { Nunito_Sans } from "next/font/google";

import { Providers } from "./providers";

import "./globals.css";

const nunitoSans = Nunito_Sans({
  variable: "--font-nunito-sans",
  subsets: ["latin"],
});

export const metadata: Metadata = {
  title: "Pokedex",
  description: "Browse and search every Pokémon.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="en" className={nunitoSans.variable}>
      <body>
        <Providers>{children}</Providers>
      </body>
    </html>
  );
}
