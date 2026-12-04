import { Search } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { TODOS } from './hooks'

export function Pesquisa({ valor, aoMudar, placeholder, rotulo }: { valor: string; aoMudar: (v: string) => void; placeholder: string; rotulo: string }) {
  return (
    <div className="relative min-w-56 flex-1">
      <Search className="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
      <Input className="pl-8" placeholder={placeholder} aria-label={rotulo} value={valor} onChange={(e) => aoMudar(e.target.value)} />
    </div>
  )
}

export function FiltroEstado({ valor, aoMudar }: { valor: string; aoMudar: (v: string) => void }) {
  return (
    <Select value={valor} onValueChange={aoMudar}>
      <SelectTrigger className="w-40" aria-label="Estado">
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        <SelectItem value={TODOS}>Activas e inactivas</SelectItem>
        <SelectItem value="activos">Só activas</SelectItem>
        <SelectItem value="inactivos">Só inactivas</SelectItem>
      </SelectContent>
    </Select>
  )
}

export function BadgeAtivo({ ativo }: { ativo: boolean }) {
  return ativo ? <Badge variant="secondary">Activa</Badge> : <Badge variant="destructive">Inactiva</Badge>
}
