import { useCallback, useState } from "react";

/**
 * Whether the element is within rootMargin of the viewport. A callback ref, because the element is
 * rendered only some of the time.
 */
export function useInView(rootMargin: string) {
  const [isInView, setIsInView] = useState(false);

  const ref = useCallback(
    (element: Element | null) => {
      // React 19 calls the returned cleanup instead of passing null; the type still allows null.
      if (element === null) {
        return;
      }

      const observer = new IntersectionObserver(
        (entries) => {
          for (const entry of entries) {
            setIsInView(entry.isIntersecting);
          }
        },
        { rootMargin },
      );
      observer.observe(element);

      return () => {
        observer.disconnect();
        // Remounted after a page has loaded, the element may now be far below the viewport; a
        // leftover "true" would load another page before the new observer reports.
        setIsInView(false);
      };
    },
    [rootMargin],
  );

  return [ref, isInView] as const;
}
