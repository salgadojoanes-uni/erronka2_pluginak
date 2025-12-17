// Orria kargatzean, datuak automatikoki hartu eta taula betetzen du.
document.addEventListener("DOMContentLoaded", () => {
  const tbody = document.querySelector("#burdinola_sd_taula tbody");
  if (!tbody) return;

  const taulaHustu = () => {
    tbody.innerHTML = "";
  };

  const mezuaErrenkadan = (testua) => {
    taulaHustu();
    const tr = document.createElement("tr");
    const td = document.createElement("td");
    td.colSpan = 6;
    td.textContent = testua;
    tr.appendChild(td);
    tbody.appendChild(tr);
  };

  const errenkadaSortu = (fila) => {
    const tr = document.createElement("tr");

    const zelulak = [
      fila.id,
      fila.temperatura,
      fila.humedad,
      fila.sonido,
      fila.detect,
      fila.pir
    ];

    zelulak.forEach((balioa) => {
      const td = document.createElement("td");
      td.textContent = (balioa ?? "").toString();
      tr.appendChild(td);
    });

    return tr;
  };

  const datuakKargatu = async () => {
    mezuaErrenkadan("Kargatzen...");

    try {
      const form = new URLSearchParams();
      form.append("action", burdinola_sd.action);
      form.append("nonce", burdinola_sd.nonce);

      const erantzuna = await fetch(burdinola_sd.ajax_url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: form.toString(),
      });

      const json = await erantzuna.json();

      if (!json.success) {
        mezuaErrenkadan(json.data?.mezua || "Errorea datuak hartzean.");
        return;
      }

      const datuak = json.data?.datuak || [];
      taulaHustu();

      if (datuak.length === 0) {
        mezuaErrenkadan("Ez dago daturik oraindik.");
        return;
      }

      datuak.forEach((fila) => {
        tbody.appendChild(errenkadaSortu(fila));
      });

    } catch (e) {
      console.error(e);
      mezuaErrenkadan("Ezin izan da zerbitzariarekin konektatu.");
    }
  };

  datuakKargatu();
});
