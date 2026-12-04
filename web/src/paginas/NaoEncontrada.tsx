import { Link } from 'react-router'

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
