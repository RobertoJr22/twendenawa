import '@testing-library/jest-dom/vitest'

// O jsdom não tem ResizeObserver (usado pelos componentes Radix, ex.: Switch).
globalThis.ResizeObserver ??= class {
  observe() {}
  unobserve() {}
  disconnect() {}
}
