"use client";

import Image from "next/image";
import {
  useEffect,
  useState,
  type FocusEvent,
  type KeyboardEvent,
  type PointerEvent,
} from "react";

import { nextSlide } from "@/lib/carousel";

const SLIDE_DURATION_MS = 5000;

export type Slide = { src: string; alt: string };

/**
 * Fills its positioned parent. Rotates every 5 s and wraps; pauses while a mouse is over it or while
 * keyboard focus is inside. There is deliberately no pause button.
 */
export function Carousel({ slides, sizes }: { slides: Slide[]; sizes: string }) {
  const [activeIndex, setActiveIndex] = useState(0);
  const [isMouseOver, setIsMouseOver] = useState(false);
  const [hasKeyboardFocusInside, setHasKeyboardFocusInside] = useState(false);
  const isPaused = isMouseOver || hasKeyboardFocusInside;

  // One timeout per shown slide, so a dot click restarts the full 5 s and StrictMode's second
  // effect run cannot double the speed.
  useEffect(() => {
    if (isPaused) {
      return;
    }

    const timeout = setTimeout(() => {
      setActiveIndex((index) => nextSlide(index, slides.length));
    }, SLIDE_DURATION_MS);

    return () => clearTimeout(timeout);
  }, [activeIndex, isPaused, slides.length]);

  function handlePointerEnter(event: PointerEvent<HTMLElement>) {
    // Touch and pen cannot hover, so a tap must not pause the carousel; only a resting mouse does.
    if (event.pointerType === "mouse") {
      setIsMouseOver(true);
    }
  }

  function updateKeyboardFocus(event: FocusEvent<HTMLElement> | KeyboardEvent<HTMLElement>) {
    // A clicked dot keeps focus after the mouse leaves; only focus that shows the ring pauses. A key
    // pressed later shows the ring on that same dot without a new focus event, hence also on key up.
    setHasKeyboardFocusInside(
      event.target instanceof Element && event.target.matches(":focus-visible"),
    );
  }

  function handleBlur(event: FocusEvent<HTMLElement>) {
    // Moving between dots blurs one and focuses the next; only leaving the carousel resumes it.
    if (!event.currentTarget.contains(event.relatedTarget)) {
      setHasKeyboardFocusInside(false);
    }
  }

  return (
    <section
      aria-roledescription="carousel"
      aria-label="Featured"
      className="absolute inset-0"
      onPointerEnter={handlePointerEnter}
      onPointerLeave={() => setIsMouseOver(false)}
      onFocus={updateKeyboardFocus}
      onKeyUp={updateKeyboardFocus}
      onBlur={handleBlur}
    >
      {/* Announce slide changes only when the user caused them, not on every automatic turn. */}
      <div aria-live={isPaused ? "polite" : "off"}>
        {slides.map((slide, index) => {
          const isActive = index === activeIndex;

          return (
            <div
              key={slide.src}
              role="group"
              aria-roledescription="slide"
              aria-label={`${index + 1} of ${slides.length}`}
              inert={!isActive}
              className={`absolute inset-0 motion-safe:transition-opacity motion-safe:duration-700 ${
                isActive ? "opacity-100" : "opacity-0"
              }`}
            >
              <Image
                src={slide.src}
                alt={slide.alt}
                fill
                sizes={sizes}
                loading={index === 0 ? "eager" : "lazy"}
                fetchPriority={index === 0 ? "high" : undefined}
                className="object-cover"
              />
            </div>
          );
        })}
      </div>

      {/* The white backing keeps the dots readable on any part of any slide. */}
      <div className="absolute bottom-2 left-1/2 flex -translate-x-1/2 gap-1 rounded-full bg-white/85 px-2">
        {slides.map((slide, index) => {
          const isActive = index === activeIndex;

          return (
            <button
              key={slide.src}
              type="button"
              aria-label={`Show slide ${index + 1}`}
              aria-current={isActive ? "true" : undefined}
              onClick={() => setActiveIndex(index)}
              className="flex h-6 min-w-6 items-center justify-center px-1"
            >
              <span
                className={`block h-2 rounded-full ${isActive ? "w-6 bg-accent" : "w-2 bg-control"}`}
              />
            </button>
          );
        })}
      </div>
    </section>
  );
}
