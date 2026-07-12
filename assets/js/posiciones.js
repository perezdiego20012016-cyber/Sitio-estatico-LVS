/**
 * LIVOSUR — Tablas de posiciones (Ascenso/Descenso por divisional).
 * Lógica portada de Tablas_Livosur/posiciones.html; solo cambian las
 * clases CSS (Tailwind del sitio). Flujo: seed datos/datos.js →
 * actualización en background (php/actualizador.php) → walkovers.
 */
; (() => {
  'use strict'

  const selector = document.getElementById('divisional')
  const botonTabla = document.getElementById('btn-tabla-oficial')

  const linksOficiales = {
    "APERTURA 2026 — MASCULINO PRIMERA": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=228",
    "APERTURA 2026 — FEMENINO PRIMERA": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=239",
    "APERTURA 2026 — MASCULINO A": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=229",
    "APERTURA 2026 — FEMENINO A": "	https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=240",
    "APERTURA 2026 — MASCULINO B": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=230",
    "APERTURA 2026 — FEMENINO B": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=241",
    "APERTURA 2026 — MASCULINO C": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=231",
    "APERTURA 2026 — FEMENINO C": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=242",
    "APERTURA 2026 — FEMENINO E": "https://livosur-web.dataproject.com/CompetitionHome.aspx?ID=244",

    // ...seguís con todas las divisionales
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
  if (!selector) return // solo corre en posiciones.html

  // datosCurrent guarda los datos activos; se actualiza en background
  let datosCurrent = null
  // walkoverMap: penalizaciones por equipo. Clave "divisional||equipo" -> valor (entero negativo)
  let walkoverMap = {}
  const claveWO = (divisional, equipo) => `${divisional}||${equipo}`

  const CELDA = 'px-4 py-3 text-center text-on-surface-variant'

  function renderFilas(equipos, zona, divisional) {
    // Posición base de la zona: ascenso arranca en 1, descenso en 6.
    const baseStart = equipos.reduce((min, e) => Math.min(min, e.pos), Infinity)
    // Walkover: si existe penalización para (divisional, equipo), se suma el
    // valor (negativo) al total, reduciendo los puntos.
    const conTotal = equipos.map((e) => {
      const wo = walkoverMap[claveWO(divisional, e.equipo)]
      const tieneWO = Number.isInteger(wo)
      return { ...e, wo, tieneWO, totalShown: tieneWO ? e.total + wo : e.total }
    })
    // Reordenar por el puntaje YA ajustado (desc), desempatando por difSet.
    const ordenados = [...conTotal].sort(
      (a, b) => (b.totalShown - a.totalShown) || ((b.difSet ?? 0) - (a.difSet ?? 0))
    )
    return ordenados
      .map((e, i) => {
        const pos = baseStart + i
        const dif = e.difSet ?? 0
        const difClass = dif > 0 ? 'text-primary font-bold' : dif < 0 ? 'text-error' : 'text-on-surface-variant'
        const difText = dif > 0 ? `+${dif}` : `${dif}`
        const destacada = zona === 'ascenso' && i === 0 ? 'border-l-4 border-accent-yellow ' : ''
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
          <td class="${CELDA} hidden md:table-cell">${e.ptsRegular}</td>
          <td class="${CELDA} hidden md:table-cell">${e.ptsRonda}</td>
          <td class="px-4 py-3 text-center font-stats-number text-stats-number text-primary">${e.totalShown}${woTag}</td>
        </tr>`
      })
      .join('')
  }

  function poblarSelector(datos) {
    const prev = selector.value
    selector.innerHTML = ''
    // Solo divisionales con rondas Ascenso/Descenso; las de Ronda Regular
    // se muestran en posiciones-2.html.
    Object.keys(datos)
      .filter((nombre) => datos[nombre]?.ascenso)
      .forEach((nombre) => {
        const opt = document.createElement('option')
        opt.value = nombre
        opt.textContent = nombre
        selector.appendChild(opt)
      })
    if (prev && datos[prev]?.ascenso) selector.value = prev
  }

  function renderDivisional(nombre) {
    const data = datosCurrent[nombre]
    if (!data) return
    document.getElementById('tbody-ascenso').innerHTML = renderFilas(data.ascenso, 'ascenso', nombre)
    document.getElementById('tbody-descenso').innerHTML = renderFilas(data.descenso, 'descenso', nombre)
    const last = data.descenso[data.descenso.length - 1]
    if (last) {
      document.getElementById('badge-descenso').textContent = `Puestos 6–${last.pos}`
    }
    actualizarLinkTabla(nombre)
  }

  function cargarDatos(datos) {
    datosCurrent = datos
    poblarSelector(datos)
    if (selector.value) renderDivisional(selector.value)
  }

  // Penalizaciones de walkover: re-renderizan la divisional activa al llegar
  function aplicarWalkovers(rows) {
    walkoverMap = {}
      ; (rows || []).forEach((r) => {
        const v = parseInt(r.valor, 10)
        if (Number.isInteger(v)) walkoverMap[claveWO(r.divisional, r.equipo)] = v
      })
    if (datosCurrent && selector.value) renderDivisional(selector.value)
  }

  const ERROR_HTML = (msg) =>
    `<tr><td colspan="9" class="px-4 py-6 text-center text-error">${msg}</td></tr>`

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
        document.getElementById('tbody-ascenso').innerHTML = ERROR_HTML('No se pudieron cargar los datos: ' + err.message)
        document.getElementById('tbody-descenso').innerHTML = ERROR_HTML('&nbsp;')
      }
    })

  fetch('php/walkover.php?action=list')
    .then((r) => (r.ok ? r.json() : null))
    .then((d) => { if (d && d.ok) aplicarWalkovers(d.rows || []) })
    .catch(() => { })
})()
