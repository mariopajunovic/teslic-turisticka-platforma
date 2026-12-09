import { reactive } from 'vue'

const stanje = reactive({ otvoren: false, naslov: '', tekst: '', potvrdi: '', resolve: null })

export function useAccountConfirm() {
  function confirm({ naslov, tekst, potvrdi }) {
    return new Promise((resolve) => {
      Object.assign(stanje, { otvoren: true, naslov, tekst, potvrdi, resolve })
    })
  }

  function zatvori(rezultat) {
    stanje.resolve?.(rezultat)
    Object.assign(stanje, { otvoren: false, resolve: null })
  }

  return { stanje, confirm, zatvori }
}
