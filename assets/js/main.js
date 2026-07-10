/**
 * LIVOSUR — interacción mínima en vanilla JS.
 * 1. Menú móvil (hamburguesa)
 * 2. Tabs de clasificación (Masculino/Femenino)
 * 3. Filtros del calendario (jornada + equipo)
 */
;(() => {
  'use strict'

  /* 1. Menú móvil ------------------------------------------------------- */
  const menuToggle = document.querySelector('[data-menu-toggle]')
  const mobileMenu = document.getElementById('mobile-menu')

  const closeMenu = () => {
    if (!mobileMenu || !menuToggle) return
    mobileMenu.classList.add('hidden')
    menuToggle.setAttribute('aria-expanded', 'false')
  }

  if (menuToggle && mobileMenu) {
    menuToggle.addEventListener('click', (event) => {
      event.stopPropagation()
      const abierto = !mobileMenu.classList.toggle('hidden')
      menuToggle.setAttribute('aria-expanded', String(abierto))
    })

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMenu()
    })

    document.addEventListener('click', (event) => {
      if (!mobileMenu.classList.contains('hidden') && !mobileMenu.contains(event.target)) {
        closeMenu()
      }
    })
  }

  /* 2. Tabs de clasificación -------------------------------------------- */
  const tabButtons = document.querySelectorAll('[data-tab]')

  const ACTIVE_TAB = ['border-accent-yellow', 'text-primary', 'font-bold']
  const INACTIVE_TAB = ['border-transparent', 'text-on-surface-variant']

  tabButtons.forEach((button) => {
    button.addEventListener('click', () => {
      const target = button.dataset.tab

      tabButtons.forEach((other) => {
        const activa = other === button
        other.classList.remove(...(activa ? INACTIVE_TAB : ACTIVE_TAB))
        other.classList.add(...(activa ? ACTIVE_TAB : INACTIVE_TAB))
        other.setAttribute('aria-selected', String(activa))
      })

      document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
        panel.classList.toggle('hidden', panel.dataset.tabPanel !== target)
      })
    })
  })

  /* 3. Filtros del fixture (fecha + divisional) -------------------------- */
  const filtroFecha = document.querySelector('[data-filtro-fecha]')
  const filtroDivisional = document.querySelector('[data-filtro-divisional]')

  const aplicarFiltros = () => {
    const fecha = filtroFecha?.value ?? ''
    const divisional = filtroDivisional?.value ?? ''

    document.querySelectorAll('[data-partido]').forEach((card) => {
      const coincideFecha = !fecha || card.dataset.fecha === fecha
      const coincideDivisional = !divisional || card.dataset.divisional === divisional
      card.classList.toggle('hidden', !(coincideFecha && coincideDivisional))
    })

    document.querySelectorAll('[data-grupo-fecha]').forEach((grupo) => {
      const visibles = grupo.querySelectorAll('[data-partido]:not(.hidden)').length
      grupo.classList.toggle('hidden', visibles === 0)
    })
  }

  filtroFecha?.addEventListener('change', aplicarFiltros)
  filtroDivisional?.addEventListener('change', aplicarFiltros)
  // La última fecha viene preseleccionada desde el HTML: filtrar al cargar.
  if (filtroFecha || filtroDivisional) aplicarFiltros()

  /* 4. Mini tabla de posiciones en la portada (lee datos/datos.js) -------
     Rota entre PRM y PRF cada 4 segundos; el chip junto al título indica
     cuál se está mostrando. */
  const miniPosiciones = document.getElementById('mini-posiciones')

  if (miniPosiciones && typeof DIVISIONALES !== 'undefined') {
    const chip = document.getElementById('mini-posiciones-chip')

    const ROTACION = [
      { codigo: 'PRM', sufijo: 'MASCULINO PRIMERA' },
      { codigo: 'PRF', sufijo: 'FEMENINO PRIMERA' },
    ]
      .map((r) => {
        const clave = Object.keys(DIVISIONALES).find((n) => n.endsWith(r.sufijo))
        return clave ? { ...r, clave } : null
      })
      .filter((r) => r && DIVISIONALES[r.clave]?.ascenso?.length)

    const renderMini = (entrada) => {
      const equipos = DIVISIONALES[entrada.clave].ascenso.slice(0, 4)
      if (chip) chip.textContent = entrada.codigo
      miniPosiciones.innerHTML = equipos
        .map(
          (e, i) => `
        <li class="flex items-center justify-between gap-3 border-b border-white/10 pb-2">
          <span class="flex items-center gap-3">
            <span class="font-stats-number text-stats-number text-accent-yellow">${i + 1}</span>
            <span class="font-bold">${e.equipo}</span>
          </span>
          <span class="font-stats-number text-stats-number">${e.total} pts</span>
        </li>`
        )
        .join('')
    }

    if (ROTACION.length) {
      miniPosiciones.style.transition = 'opacity 0.25s'
      renderMini(ROTACION[0])

      if (ROTACION.length > 1) {
        let indice = 0
        setInterval(() => {
          indice = (indice + 1) % ROTACION.length
          miniPosiciones.style.opacity = '0'
          setTimeout(() => {
            renderMini(ROTACION[indice])
            miniPosiciones.style.opacity = '1'
          }, 250)
        }, 4000)
      }
    }
  }
})()
