/**
 * LIVOSUR - Sanciones.
 * Renderiza la leyenda y la lista de personas desde archivos en datos/.
 */
;(() => {
  'use strict'

  const leyenda = document.getElementById('sanciones-leyenda')
  const lista = document.getElementById('sanciones-lista')
  if (!leyenda || !lista) return

  const REFERENCIAS_URL = 'datos/referencias-sanciones.json'
  const SANCIONES_URL = 'datos/sanciones-ap-2026.csv'
  const ITEMS_POR_PAGINA = 12

  let paginaActual = 1
  let personas = []
  let referenciasCurrent = {}

  const paginado = document.createElement('div')
  paginado.id = 'sanciones-paginado'
  paginado.className = 'mt-12 flex flex-wrap items-center justify-center gap-2'
  lista.insertAdjacentElement('afterend', paginado)

  const estilos = document.createElement('style')
  estilos.textContent = `
    .sanciones-card { min-width: 0; }

    .sanciones-card-header {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: .5rem;
      margin-bottom: 1rem;
    }

    .sanciones-chip-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: .5rem;
    }

    .sanciones-chip {
      width: 100%;
      min-width: 0;
      line-height: 1.25;
    }

    .sanciones-chip-text {
      min-width: 0;
      overflow-wrap: anywhere;
    }

    .sanciones-page-btn[disabled] {
      cursor: default;
      opacity: .45;
    }

    .sanciones-page-btn.is-icon {
      width: 2.5rem;
      height: 2.5rem;
      padding: 0;
    }

    .sanciones-page-btn .material-symbols-outlined {
      font-size: 1.25rem;
      line-height: 1;
    }

    .sanciones-page-btn.is-active {
      border-color: #001e40;
    }

    @media (min-width: 640px) {
      .sanciones-card-header {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
      }
    }

    @media (max-width: 520px) {
      .sanciones-chip-grid { grid-template-columns: 1fr; }
    }
  `
  document.head.appendChild(estilos)

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;')
  }

  function parseCsv(text) {
    const lines = text
      .trim()
      .split(/\r?\n/)
      .filter(Boolean)
    const headers = (lines.shift() || '')
      .replace(/^\uFEFF/, '')
      .split(',')
      .map((header) => header.trim())

    return lines.map((line) => {
      const values = line.split(',')
      return headers.reduce((acc, header, index) => {
        acc[header] = (values[index] || '').trim()
        return acc
      }, {})
    })
  }

  function fechaNumero(fecha) {
    const match = String(fecha || '').match(/\d+/)
    return match ? parseInt(match[0], 10) : 0
  }

  function renderLeyenda(referencias) {
    leyenda.innerHTML = referencias
      .map(
        (ref) => `
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant shadow-sm p-4 flex flex-col items-center text-center gap-2">
          <svg style="width:56px;height:56px" aria-hidden="true">
            <use href="${escapeHtml(ref.icono)}"></use>
          </svg>
          <span class="font-headline font-bold text-primary uppercase text-sm">${escapeHtml(ref.nombre)}</span>
          <span class="text-xs text-on-surface-variant">${escapeHtml(ref.detalle)}</span>
        </div>`
      )
      .join('')
  }

  function renderSancion(sancion, ref) {
    const partes = [ref.nombre, sancion.fecha, sancion.divisional, sancion.rol].filter(Boolean)
    return `
      <li class="sanciones-chip inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm font-bold"
        style="background:${escapeHtml(ref.fondo)};border-color:${escapeHtml(ref.borde)};color:${escapeHtml(ref.texto)}">
        <svg class="shrink-0" style="width:28px;height:28px" aria-hidden="true">
          <use href="${escapeHtml(ref.icono)}"></use>
        </svg>
        <span class="sanciones-chip-text">${partes.map(escapeHtml).join(' &middot; ')}</span>
      </li>`
  }

  function prepararPersonas(sanciones, referenciasPorCodigo) {
    const porJugador = sanciones.reduce((acc, sancion) => {
      if (!sancion.jugador || !referenciasPorCodigo[sancion.codigo]) return acc
      if (!acc[sancion.jugador]) acc[sancion.jugador] = []
      acc[sancion.jugador].push(sancion)
      return acc
    }, {})

    return Object.keys(porJugador)
      .sort((a, b) => a.localeCompare(b, 'es'))
      .map((jugador) => ({
        jugador,
        sanciones: porJugador[jugador].sort((a, b) => fechaNumero(a.fecha) - fechaNumero(b.fecha)),
      }))
  }

  function renderPersona(persona) {
    const cantidad = persona.sanciones.length
    const etiqueta = cantidad === 1 ? '1 sanción' : `${cantidad} sanciones`
    return `
      <div class="sanciones-card bg-surface-container-lowest rounded-xl border border-outline-variant shadow-sm hover:shadow-lg transition-shadow p-4 md:p-6">
        <div class="sanciones-card-header">
          <h3 class="font-headline font-bold text-primary uppercase">${escapeHtml(persona.jugador)}</h3>
          <span class="bg-surface-container px-2 py-0.5 rounded text-xs font-label-bold uppercase text-on-surface-variant shrink-0">${escapeHtml(etiqueta)}</span>
        </div>
        <ul class="sanciones-chip-grid">
          ${persona.sanciones.map((sancion) => renderSancion(sancion, referenciasCurrent[sancion.codigo])).join('')}
        </ul>
      </div>`
  }

  function botonPagina(label, pagina, opciones = {}) {
    const activo = opciones.activo
      ? 'is-active bg-primary text-on-primary'
      : 'bg-surface-container-lowest text-primary border-outline-variant hover:bg-surface-container'
    const disabled = opciones.disabled ? 'disabled' : ''
    let icono = opciones.icono
    if (!icono) {
      if (label === 'Primera') icono = 'first_page'
      else if (label === 'Anterior') icono = 'chevron_left'
      else if (label === 'Siguiente') icono = 'chevron_right'
      else if (!/^\d+$/.test(label)) icono = 'last_page'
    }
    const claseIcono = icono ? 'is-icon' : ''
    const contenido = icono
      ? `<span class="material-symbols-outlined" aria-hidden="true">${escapeHtml(icono)}</span>`
      : escapeHtml(label)
    const aria = opciones.aria || `Ir a página ${label}`

    return `
      <button type="button" class="sanciones-page-btn ${claseIcono} inline-flex items-center justify-center rounded border px-3 py-2 text-sm font-bold transition-colors ${activo}"
        data-pagina="${escapeHtml(pagina)}" ${disabled} aria-label="${escapeHtml(aria)}" title="${escapeHtml(aria)}">
        ${contenido}
      </button>`
  }

  function paginasVisibles(totalPaginas) {
    const inicio = Math.max(1, paginaActual - 2)
    const fin = Math.min(totalPaginas, inicio + 4)
    const desde = Math.max(1, fin - 4)
    const paginas = []

    for (let pagina = desde; pagina <= fin; pagina++) paginas.push(pagina)
    return paginas
  }

  function renderPaginado(totalPaginas) {
    if (totalPaginas <= 1) {
      paginado.innerHTML = ''
      return
    }

    paginado.innerHTML = [
      botonPagina('Primera', 1, {
        disabled: paginaActual === 1,
        aria: 'Ir a la primera página',
      }),
      botonPagina('Anterior', Math.max(1, paginaActual - 1), {
        disabled: paginaActual === 1,
        aria: 'Ir a la página anterior',
      }),
      ...paginasVisibles(totalPaginas).map((pagina) =>
        botonPagina(String(pagina), pagina, {
          activo: pagina === paginaActual,
          aria: `Ir a la página ${pagina}`,
        })
      ),
      botonPagina('Siguiente', Math.min(totalPaginas, paginaActual + 1), {
        disabled: paginaActual === totalPaginas,
        aria: 'Ir a la página siguiente',
      }),
      botonPagina('Última', totalPaginas, {
        disabled: paginaActual === totalPaginas,
        aria: 'Ir a la última página',
      }),
    ].join('')
  }

  function renderPagina() {
    const totalPaginas = Math.max(1, Math.ceil(personas.length / ITEMS_POR_PAGINA))
    paginaActual = Math.min(Math.max(1, paginaActual), totalPaginas)

    if (!personas.length) {
      lista.innerHTML = '<p class="text-on-surface-variant">No hay sanciones cargadas.</p>'
      paginado.innerHTML = ''
      return
    }

    const inicio = (paginaActual - 1) * ITEMS_POR_PAGINA
    lista.innerHTML = personas
      .slice(inicio, inicio + ITEMS_POR_PAGINA)
      .map(renderPersona)
      .join('')
    renderPaginado(totalPaginas)
  }

  function mostrarError() {
    leyenda.innerHTML = ''
    paginado.innerHTML = ''
    lista.innerHTML = `
      <div class="md:col-span-2 rounded-xl border border-error bg-error-container p-4 text-on-error-container font-bold">
        No se pudieron cargar las sanciones.
      </div>`
  }

  paginado.addEventListener('click', (event) => {
    const button = event.target.closest('[data-pagina]')
    if (!button || button.disabled) return

    paginaActual = parseInt(button.dataset.pagina, 10)
    renderPagina()
    lista.scrollIntoView({ behavior: 'smooth', block: 'start' })
  })

  Promise.all([
    fetch(REFERENCIAS_URL).then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`)
      return response.json()
    }),
    fetch(SANCIONES_URL).then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`)
      return response.text()
    }),
  ])
    .then(([referencias, csv]) => {
      referenciasCurrent = referencias.reduce((acc, ref) => {
        acc[ref.codigo] = ref
        return acc
      }, {})
      personas = prepararPersonas(parseCsv(csv), referenciasCurrent)

      renderLeyenda(referencias)
      renderPagina()
    })
    .catch(mostrarError)
})()
