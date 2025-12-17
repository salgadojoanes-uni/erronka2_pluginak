document.addEventListener("DOMContentLoaded", () => {
  const tbody = document.querySelector("#burdinola_langileak_taula tbody");
  const form = document.querySelector("#burdinola_langileak_form");

  // Mezua erakusteko
  let salida = document.querySelector("#burdinola_langileak_mezua");
  if (!salida && form) {
    salida = document.createElement("p");
    salida.id = "burdinola_langileak_mezua";
    salida.className = "burdinola-mezua";
    salida.setAttribute("aria-live", "polite");
    form.appendChild(salida);
  }

  const setSalida = (html) => {
    if (salida) salida.innerHTML = html || "";
  };

  const taulaHustu = () => {
    if (tbody) tbody.innerHTML = "";
  };

  const taulaMezua = (testua) => {
    if (!tbody) return;
    taulaHustu();
    const tr = document.createElement("tr");
    const td = document.createElement("td");
    td.colSpan = 7;
    td.textContent = testua;
    tr.appendChild(td);
    tbody.appendChild(tr);
  };

  const errenkadaSortu = (fila) => {
    const tr = document.createElement("tr");
    const zelulak = [
      fila.id,
      fila.nombre,
      fila.apellidos,
      fila.dni,
      fila.telefono,
      fila.departamento,
      fila.fecha_alta,
    ];

    zelulak.forEach((balioa) => {
      const td = document.createElement("td");
      td.textContent = (balioa ?? "").toString();
      tr.appendChild(td);
    });

    return tr;
  };

  // AJAX POST helper (EZ du jasotakoa log-eatzen)
  const ajaxPost = async (params) => {
    const res = await fetch(burdinola_langileak.ajax_url, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: params.toString(),
    });

    return await res.json();
  };

  // ====== TAULA KARGATU ======
  const langileakKargatu = async () => {
    if (!tbody) return;

    taulaMezua("Kargatzen...");
    setSalida("");

    try {
      const params = new URLSearchParams();
      params.append("action", burdinola_langileak.action_get);
      params.append("nonce", burdinola_langileak.nonce);

      // (Aukeran) taula-karga request-a ere ikus dadin:
      console.log("BIDALTZEN (taula):", {
        action: burdinola_langileak.action_get,
        nonce: burdinola_langileak.nonce,
      });

      const json = await ajaxPost(params);

      if (json.success) {
        const datuak = json.data?.datuak || [];
        taulaHustu();

        if (datuak.length === 0) {
          taulaMezua("Ez dago langilerik oraindik.");
          return;
        }

        datuak.forEach((fila) => tbody.appendChild(errenkadaSortu(fila)));
      } else {
        taulaMezua(json.data?.mezua || "Error en la búsqueda.");
      }
    } catch (err) {
      console.error("ERROR EN AJAX:", err);
      taulaMezua("Error de comunicación.");
    }
  };

  // ====== FORM BIDALI (GEHITU) ======
  const langileaGehitu = async (ev) => {
    ev.preventDefault();
    if (!form) return;

    setSalida("Bidaltzen...");

    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    try {
      const fd = new FormData(form);

      // Formularioan idatzitakoa
      const bidaltzekoDatuak = {
        action: burdinola_langileak.action_add,
        nonce: burdinola_langileak.nonce,
        nombre: (fd.get("nombre") || "").toString().trim(),
        apellidos: (fd.get("apellidos") || "").toString().trim(),
        dni: (fd.get("dni") || "").toString().trim(),
        telefono: (fd.get("telefono") || "").toString().trim(),
        departamento: (fd.get("departamento") || "").toString().trim(),
        fecha_alta: (fd.get("fecha_alta") || "").toString().trim(),
      };

      // HAU: bidaltzen den “JSON”-a consolean
      console.log("JSON BIDALIA (formularioa):", bidaltzekoDatuak);

      // Request-aren body-a
      const params = new URLSearchParams();
      Object.entries(bidaltzekoDatuak).forEach(([k, v]) => params.append(k, v));

      const json = await ajaxPost(params);

      if (json.success) {
        setSalida(json.data?.mezua || "Langilea gehituta. Orria berriz kargatzen...");
        window.location.reload();
      } else {
        setSalida(json.data?.mezua || "Error en la búsqueda.");
        if (btn) btn.disabled = false;
      }
    } catch (err) {
      console.error("ERROR EN AJAX:", err);
      setSalida("Error de comunicación.");
      if (btn) btn.disabled = false;
    }
  };

  // Hasiera
  langileakKargatu();
  if (form) form.addEventListener("submit", langileaGehitu);
});
