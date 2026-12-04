import { Construction } from 'lucide-react'
import { Link } from 'react-router'
import { Cabecalho } from '@/components/Cabecalho'
import { Card } from '@/components/ui/card'

/** Página ainda por construir (sub-fases 8.2–8.6). */
export function EmBreve({ titulo, subfase }: { titulo: string; subfase: string }) {
  return (
    <div className="grid gap-6">
      <Cabecalho titulo={titulo} />
      <Card className="items-center gap-2 py-12 text-center text-muted-foreground">
        <Construction className="size-8" />
        <p>Esta página chega na sub-fase {subfase}.</p>
      </Card>
    </div>
  )
}

export function NaoEncontrada() {
  return (
    <div className="grid min-h-[50svh] place-items-center text-center">
      <div className="grid gap-2">
        <p className="text-4xl font-semibold">404</p>
        <p className="text-muted-foreground">Esta página não existe.</p>
        <Link to="/" className="text-primary hover:underline">
          Voltar ao início
        </Link>
      </div>
    </div>
  )
}
