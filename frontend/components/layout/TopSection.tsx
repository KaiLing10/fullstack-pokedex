import Image from "next/image";

const BANNERS = ["/images/banner-1.jpg", "/images/banner-2.jpg"];

export function TopSection() {
  return (
    <div className="grid gap-4 pt-4 lg:grid-cols-12">
      <div className="relative aspect-2/1 overflow-hidden rounded bg-banner md:aspect-3/1 lg:col-span-9 lg:aspect-24/7">
        <Image
          src="/images/carousel-1.jpg"
          alt="A winged creature on a rock, watching the sun rise over a sea of clouds"
          fill
          sizes="(min-width: 1280px) 908px, (min-width: 1024px) 75vw, 100vw"
          loading="eager"
          fetchPriority="high"
          className="object-cover"
        />
      </div>

      <div className="grid grid-cols-2 gap-4 lg:col-span-3 lg:grid-cols-1 lg:grid-rows-2">
        {BANNERS.map((src) => (
          <div
            key={src}
            className="relative aspect-2/1 overflow-hidden rounded bg-banner lg:aspect-auto"
          >
            <Image
              src={src}
              alt=""
              fill
              sizes="(min-width: 1280px) 292px, (min-width: 1024px) 25vw, 50vw"
              className="object-cover"
            />
          </div>
        ))}
      </div>
    </div>
  );
}
