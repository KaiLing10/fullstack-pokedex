export function capitalise(word: string): string {
  return word.charAt(0).toUpperCase() + word.slice(1);
}

/** API names are lowercase and hyphenated: "mr-mime" is shown as "Mr Mime". */
export function displayName(name: string): string {
  return name.split("-").map(capitalise).join(" ");
}
