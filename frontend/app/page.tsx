import { MiddleSection } from "@/components/layout/MiddleSection";
import { TopSection } from "@/components/layout/TopSection";

export default function Home() {
  return (
    <main className="mx-auto w-full max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
      <h1 className="sr-only">Pokedex</h1>
      <TopSection />
      <MiddleSection />
    </main>
  );
}
