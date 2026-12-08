export type ApiErrorKind =
  | "network"
  | "timeout"
  | "server"
  | "validation"
  | "unexpected";

export class ApiError extends Error {
  readonly kind: ApiErrorKind;

  constructor(kind: ApiErrorKind, message: string, options?: ErrorOptions) {
    super(message, options);
    this.name = "ApiError";
    this.kind = kind;
  }
}
