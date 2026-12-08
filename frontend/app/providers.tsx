"use client";

import { QueryCache, QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { useState, type ReactNode } from "react";

export function Providers({ children }: { children: ReactNode }) {
  // One client per mount; a module-level client would be shared between server requests.
  const [queryClient] = useState(
    () =>
      new QueryClient({
        // TanStack Query does not log failed queries, and the screen only says that loading failed;
        // a missing NEXT_PUBLIC_API_BASE_URL would otherwise leave no trace at all. A cancelled
        // query never reaches onError.
        queryCache: new QueryCache({ onError: (error) => console.error(error) }),
      }),
  );

  return <QueryClientProvider client={queryClient}>{children}</QueryClientProvider>;
}
