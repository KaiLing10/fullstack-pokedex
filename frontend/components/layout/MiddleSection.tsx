import Image from "next/image";

import { PokemonBrowser } from "@/components/pokemon/PokemonBrowser";

/**
 * The page itself scrolls; the side images stick to the top while the list in the middle grows.
 * self-start matters: a stretched grid item is as tall as the list and has no room to stick.
 */
export function MiddleSection() {
  return (
    <div className="mt-6 grid gap-4 lg:grid-cols-12">
      <SideImage
        src="/images/side-left.jpg"
        sizes="(min-width: 1280px) 189px, 16vw"
        className="lg:col-span-2"
      />

      <section aria-label="Pokémon" className="lg:col-span-7">
        <PokemonBrowser />
      </section>

      <SideImage
        src="/images/side-right.jpg"
        sizes="(min-width: 1280px) 292px, 25vw"
        className="lg:col-span-3"
      />
    </div>
  );
}

function SideImage({
  src,
  sizes,
  className,
}: {
  src: string;
  sizes: string;
  className: string;
}) {
  return (
    <div className={`sticky top-4 hidden self-start lg:block ${className}`}>
      {/* next/image "fill" expects a relative, absolute or fixed parent and warns about a sticky one. */}
      <div className="relative h-90 overflow-hidden rounded bg-panel">
        <Image src={src} alt="" fill sizes={sizes} className="object-cover" />
      </div>
    </div>
  );
}
