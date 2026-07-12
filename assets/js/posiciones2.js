/**
 * LIVOSUR — Tablas de Ronda Regular (posiciones-2.html).
 * Divisionales que aún no tienen rondas de Ascenso/Descenso: se muestra
 * la tabla oficial completa (2 pts por victoria + 1 por derrota).
 * Mismo flujo que posiciones.js: seed datos/datos.js → actualización en
 * background (php/actualizador.php) → walkovers.
 */
;(() => {
  'use strict'

  const selector = document.getElementById('divisional-regular')
  const botonTabla = document.getElementById('btn-tabla-oficial')
  const linksOficiales = {
  "APERTURA 2026 — MASCULINO D": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=232",
  "APERTURA 2026 — MASCULINO E": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=233",
  "APERTURA 2026 — MASCULINO F": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=234",
  "APERTURA 2026 — MASCULINO G": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=235",
  "APERTURA 2026 — MASCULINO H": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=236",
  "APERTURA 2026 — MASCULINO I": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=237",
  "APERTURA 2026 — MASCULINO J": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=238",
  "APERTURA 2026 — MASCULINO K": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=253",

  "APERTURA 2026 — FEMENINO D": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=243",
  "APERTURA 2026 — FEMENINO F": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=245",
  "APERTURA 2026 — FEMENINO G": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=246",
  "APERTURA 2026 — FEMENINO H": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=247",
  "APERTURA 2026 — FEMENINO I": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=248",
  "APERTURA 2026 — FEMENINO J": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=249",
  "APERTURA 2026 — FEMENINO K": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=250"
}

function actualizarLinkTabla(nombreDivisional) {
  if (!botonTabla) return

  const link = linksOficiales[nombreDivisional]

  if (link) {
    botonTabla.href = link
    botonTabla.classList.remove('opacity-50', 'pointer-events-none')
  } else {
    botonTabla.href = '#'
    botonTabla.classList.add('opacity-50', 'pointer-events-none')
  }
}
  if (!selector) return // solo corre en posiciones-2.html

  let datosCurrent = null
  let walkoverMap = {}
  const claveWO = (divisional, equipo) => `${divisional}||${equipo}`

  const CELDA = 'px-4 py-3 text-center text-on-surface-variant'

  function renderFilas(equipos, divisional) {
    const conTotal = equipos.map((e) => {
      const wo = walkoverMap[claveWO(divisional, e.equipo)]
      const tieneWO = Number.isInteger(wo)
      return { ...e, wo, tieneWO, totalShown: tieneWO ? e.total + wo : e.total }
    })
    const ordenados = [...conTotal].sort(
      (a, b) => (b.totalShown - a.totalShown) || ((b.difSet ?? 0) - (a.difSet ?? 0))
    )
    return ordenados
      .map((e, i) => {
        const pos = i + 1
        const dif = e.difSet ?? 0
        const difClass = dif > 0 ? 'text-primary font-bold' : dif < 0 ? 'text-error' : 'text-on-surface-variant'
        const difText = dif > 0 ? `+${dif}` : `${dif}`
        const destacada = i === 0 ? 'border-l-4 border-accent-yellow ' : ''
        const woTag = e.tieneWO
          ? ' <span class="ml-1 bg-error text-on-error text-xs font-label-bold px-1.5 py-0.5 rounded align-middle" title="Walkover ' + e.wo + ' aplicado (total original ' + e.total + ')">WO</span>'
          : ''
        return `
        <tr class="${destacada}hover:bg-surface-container-low transition-colors">
          <td class="px-4 py-3 font-stats-number text-stats-number text-primary">${pos}</td>
          <td class="px-4 py-3 font-bold text-on-surface">${e.equipo}</td>
          <td class="${CELDA}">${e.pj}</td>
          <td class="${CELDA}">${e.pg}</td>
          <td class="${CELDA}">${e.pp}</td>
          <td class="px-4 py-3 text-center ${difClass}">${difText}</td>
          <td class="px-4 py-3 text-center font-stats-number text-stats-number text-primary">${e.totalShown}${woTag}</td>
        </tr>`
      })
      .join('')
  }

  function poblarSelector(datos) {
    const prev = selector.value
    selector.innerHTML = ''
    // Solo divisionales en Ronda Regular; las que ya tienen Ascenso/Descenso
    // viven en posiciones.html.
    Object.keys(datos)
      .filter((nombre) => datos[nombre]?.regular)
      .forEach((nombre) => {
        const opt = document.createElement('option')
        opt.value = nombre
        opt.textContent = nombre
        selector.appendChild(opt)
      })
    if (prev && datos[prev]?.regular) selector.value = prev
  }

function renderDivisional(nombre) {
  const data = datosCurrent[nombre]
  if (!data?.regular) return

  document.getElementById('tbody-regular').innerHTML = renderFilas(data.regular, nombre)

  actualizarLinkTabla(nombre)
}

  function cargarDatos(datos) {
    datosCurrent = datos
    poblarSelector(datos)
    if (selector.value) renderDivisional(selector.value)
  }

  function aplicarWalkovers(rows) {
    walkoverMap = {}
    ;(rows || []).forEach((r) => {
      const v = parseInt(r.valor, 10)
      if (Number.isInteger(v)) walkoverMap[claveWO(r.divisional, r.equipo)] = v
    })
    if (datosCurrent && selector.value) renderDivisional(selector.value)
  }

  const ERROR_HTML = (msg) =>
    `<tr><td colspan="7" class="px-4 py-6 text-center text-error">${msg}</td></tr>`

  selector.addEventListener('change', (e) => {
    if (datosCurrent) renderDivisional(e.target.value)
  })

  // Render inmediato desde datos/datos.js (cargado antes en la página).
  if (typeof DIVISIONALES !== 'undefined') {
    cargarDatos(DIVISIONALES)
  }

  // Actualización en background: no bloquea la visualización
  const indicador = document.getElementById('indicador-update')
  indicador.textContent = '⟳ actualizando…'

  const ctrl = new AbortController()
  setTimeout(() => ctrl.abort(), 25000)

  fetch('php/actualizador.php', { signal: ctrl.signal })
    .then((r) => { if (!r.ok) throw new Error(`HTTP ${r.status}`); return r.json() })
    .then((datos) => {
      if (datos && !datos.error && Object.keys(datos).length > 0) {
        cargarDatos(datos)
        indicador.textContent = '✓ actualizado'
        setTimeout(() => { indicador.textContent = '' }, 3000)
      } else {
        throw new Error(datos && datos.error ? datos.error : 'Respuesta vacía')
      }
    })
    .catch((err) => {
      indicador.textContent = ''
      if (!datosCurrent) {
        document.getElementById('tbody-regular').innerHTML = ERROR_HTML('No se pudieron cargar los datos: ' + err.message)
      }
    })

  fetch('php/walkover.php?action=list')
    .then((r) => (r.ok ? r.json() : null))
    .then((d) => { if (d && d.ok) aplicarWalkovers(d.rows || []) })
    .catch(() => {})
})()
