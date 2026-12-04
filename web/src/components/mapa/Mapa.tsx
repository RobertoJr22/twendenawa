import 'leaflet/dist/leaflet.css'
import L, { type LatLngExpression } from 'leaflet'
import { useEffect, type ReactNode } from 'react'
import { MapContainer, TileLayer, useMap, useMapEvents } from 'react-leaflet'
import { cn } from '@/lib/utils'

/** Centro de Luanda, quando ainda não há pontos para mostrar. */
export const LUANDA: [number, number] = [-8.8383, 13.2344]

/** Mapa OpenStreetMap (sem chave de API). */
export function Mapa({ className, centro = LUANDA, zoom = 13, children }: { className?: string; centro?: LatLngExpression; zoom?: number; children?: ReactNode }) {
  return (
    <MapContainer center={centro} zoom={zoom} className={cn('z-0 h-96 w-full rounded-xl border', className)} scrollWheelZoom>
      <TileLayer
        attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
      />
      {children}
    </MapContainer>
  )
}

/** Ajusta o mapa para mostrar todos os pontos (só quando a lista de pontos muda de tamanho). */
export function Enquadrar({ pontos }: { pontos: [number, number][] }) {
  const map = useMap()
  const chave = pontos.length
  useEffect(() => {
    if (pontos.length === 1) map.setView(pontos[0], 15)
    else if (pontos.length > 1) map.fitBounds(L.latLngBounds(pontos), { padding: [40, 40] })
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [chave, map])
  return null
}

export function AoClicar({ aoClicar }: { aoClicar: (lat: number, lng: number) => void }) {
  useMapEvents({ click: (e) => aoClicar(e.latlng.lat, e.latlng.lng) })
  return null
}

/** Marcador redondo com número (paragens), sem depender das imagens do Leaflet. */
export function iconeNumerado(numero: number | string, destaque = false): L.DivIcon {
  return L.divIcon({
    className: '',
    html: `<span style="display:grid;place-items:center;width:28px;height:28px;border-radius:9999px;border:2px solid white;box-shadow:0 1px 4px rgb(0 0 0/.4);font:600 12px system-ui;background:${destaque ? '#e5e90d' : '#0b3d1a'};color:${destaque ? '#0b3d1a' : 'white'}">${numero}</span>`,
    iconSize: [28, 28],
    iconAnchor: [14, 14],
  })
}

/** Autocarro (posição do veículo). */
export function iconeVeiculo(): L.DivIcon {
  return L.divIcon({
    className: '',
    html: `<span style="display:grid;place-items:center;width:34px;height:34px;border-radius:10px;border:2px solid white;box-shadow:0 1px 6px rgb(0 0 0/.5);background:#0b3d1a"><img src="/logo.png" style="width:24px;height:24px" alt=""/></span>`,
    iconSize: [34, 34],
    iconAnchor: [17, 17],
  })
}
