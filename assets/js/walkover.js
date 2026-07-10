/**
 * LIVOSUR — administración de penalizaciones por walkover.
 * Divisional → equipos en cascada desde el seed (datos/datos.js);
 * guardado vía POST JSON a php/walkover.php (requiere clave).
 */
;(() => {
  'use strict'

  const form = document.getElementById('wo-form')
  if (!form) return

  const selDivisional = document.getElementById('wo-divisional')
  const selEquipo = document.getElementById('wo-equipo')
  const aviso = document.getElementById('wo-aviso')
  const lista = document.getElementById('wo-lista')

  const AVISO_OK = 'bg-secondary-fixed border-secondary text-on-secondary-fixed'
  const AVISO_ERROR = 'bg-error-container border-error text-on-error-container'

  function mostrarAviso(tipo, texto) {
    aviso.className = 'mb-6 rounded-xl border p-4 font-bold ' + (tipo === 'ok' ? AVISO_OK : AVISO_ERROR)
    aviso.textContent = texto
  }

  function poblarDivisionales() {
    Object.keys(DIVISIONALES).forEach((nombre) => {
      const opt = document.createElement('option')
      opt.value = nombre
      opt.textContent = nombre
      selDivisional.appendChild(opt)
    })
    poblarEquipos()
  }

  function poblarEquipos() {
    const data = DIVISIONALES[selDivisional.value]
    selEquipo.innerHTML = ''
    if (!data) return
    const equipos = [...(data.ascenso ?? []), ...(data.descenso ?? []), ...(data.regular ?? [])].map((e) => e.equipo)
    equipos.forEach((nombre) => {
      const opt = document.createElement('option')
      opt.value = nombre
      opt.textContent = nombre
      selEquipo.appendChild(opt)
    })
  }

  function cargarLista() {
    fetch('php/walkover.php?action=list')
      .then((r) => (r.ok ? r.json() : null))
      .then((d) => {
        if (!d || !d.ok || !d.rows || !d.rows.length) return
        lista.innerHTML = d.rows
          .map(
            (r) => `
          <tr class="hover:bg-surface-container-low transition-colors">
            <td class="px-4 py-3 text-sm text-on-surface-variant">${r.divisional}</td>
            <td class="px-4 py-3 font-bold text-on-surface">${r.equipo}</td>
            <td class="px-4 py-3 text-center text-error font-bold">${r.valor}</td>
            <td class="px-4 py-3 text-sm text-on-surface-variant">${r.timestamp || ''}</td>
          </tr>`
          )
          .join('')
      })
      .catch(() => {})
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault()

    const cuerpo = {
      divisional: selDivisional.value,
      equipo: selEquipo.value,
      valor: parseInt(document.getElementById('wo-valor').value, 10),
      clave: document.getElementById('wo-clave').value,
    }

    fetch('php/walkover.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(cuerpo),
    })
      .then((r) => r.json().then((d) => ({ ok: r.ok, d })))
      .then(({ ok, d }) => {
        if (ok && d.ok) {
          mostrarAviso('ok', `Guardado: ${d.equipo} (${d.valor}) en ${d.divisional}.`)
          cargarLista()
        } else {
          mostrarAviso('error', d.error || 'No se pudo guardar.')
        }
      })
      .catch(() => mostrarAviso('error', 'Sin conexión con el servidor (esta función requiere el hosting con PHP).'))
  })

  selDivisional.addEventListener('change', poblarEquipos)

  if (typeof DIVISIONALES !== 'undefined') poblarDivisionales()
  cargarLista()
})()
