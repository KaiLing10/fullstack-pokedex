export function nextSlide(index: number, count: number): number {
  return (index + 1) % count;
}
