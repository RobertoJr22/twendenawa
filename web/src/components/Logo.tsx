import { cn } from '@/lib/utils'

/** Autocarro amarelo (Tlogo3 da v1) sobre fundo verde-escuro, para se ver em fundos claros. */
export function Logo({ className, alt = '' }: { className?: string; alt?: string }) {
  return (
    <span className={cn('inline-grid size-8 shrink-0 place-items-center rounded-lg bg-primary', className)}>
      <img src="/logo.png" alt={alt} className="size-[70%]" />
    </span>
  )
}
