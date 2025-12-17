document.addEventListener("DOMContentLoaded", () => {
  const kutxa = document.getElementById("burdinola_graf_kutxa");
  if (!kutxa) return;

  const mezua = document.getElementById("burdinola_graf_mezua");
  const mugaSelect = document.getElementById("burdinola_graf_muga");
  const berrituBtn = document.getElementById("burdinola_graf_berritu");

  const canvasTempHeze = document.getElementById("burdinola_graf_temp_heze");
  const canvasSoinua = document.getElementById("burdinola_graf_soinua");
  const canvasMugimendua = document.getElementById("burdinola_graf_mugimendua");

  let grafTempHeze = null;
  let grafSoinua = null;
  let grafMugimendua = null;

  const mezuaJarri = (testua, mota = "info") => {
    mezua.textContent = testua;
    mezua.setAttribute("data-mota", mota);
  };

  const zenbakiEgin = (v) => {
    if (v === null || v === undefined) return null;
    const n = Number(v);
    return Number.isFinite(n) ? n : null;
  };

  const bitEgin = (v) => {
    const n = Number(v);
    if (!Number.isFinite(n)) return 0;
    return n ? 1 : 0;
  };

  const grafikoakSuntsitu = () => {
    if (grafTempHeze) { grafTempHeze.destroy(); grafTempHeze = null; }
    if (grafSoinua) { grafSoinua.destroy(); grafSoinua = null; }
    if (grafMugimendua) { grafMugimendua.destroy(); grafMugimendua = null; }
  };

  const grafikoakMarraztu = (datuak) => {
    grafikoakSuntsitu();

    // DBtik DESC dator; grafikoan zaharrena -> berriena nahiago: alderantziz
    const ordenatuta = [...datuak].reverse();

    const etiketak = ordenatuta.map((r) => String(r.id ?? ""));

    const temp = ordenatuta.map((r) => zenbakiEgin(r.temperatura));
    const heze = ordenatuta.map((r) => zenbakiEgin(r.humedad));
    const soinua = ordenatuta.map((r) => zenbakiEgin(r.sonido));
    const detect = ordenatuta.map((r) => bitEgin(r.detect));
    const pir = ordenatuta.map((r) => bitEgin(r.pir));

    // 1) Tenperatura + Hezetasuna (line)
    grafTempHeze = new Chart(canvasTempHeze, {
      type: "line",
      data: {
        labels: etiketak,
        datasets: [
          { label: "Tenperatura", data: temp, tension: 0.25, pointRadius: 0 },
          { label: "Hezetasuna", data: heze, tension: 0.25, pointRadius: 0 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: "index", intersect: false },
        plugins: { legend: { display: true } },
        scales: {
          x: { ticks: { maxRotation: 0, autoSkip: true } },
          y: { beginAtZero: false },
        },
      },
    });

    // 2) Soinua (bar)
    grafSoinua = new Chart(canvasSoinua, {
      type: "bar",
      data: {
        labels: etiketak,
        datasets: [
          { label: "Soinua", data: soinua },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: true } },
        scales: {
          x: { ticks: { maxRotation: 0, autoSkip: true } },
          y: { beginAtZero: true },
        },
      },
    });

    // 3) Detect + PIR (line stepped)
    grafMugimendua = new Chart(canvasMugimendua, {
      type: "line",
      data: {
        labels: etiketak,
        datasets: [
          { label: "Detect", data: detect, stepped: true, pointRadius: 0 },
          { label: "PIR", data: pir, stepped: true, pointRadius: 0 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: "index", intersect: false },
        plugins: { legend: { display: true } },
        scales: {
          x: { ticks: { maxRotation: 0, autoSkip: true } },
          y: {
            beginAtZero: true,
            suggestedMax: 1,
            ticks: { stepSize: 1 },
          },
        },
      },
    });
  };

  const datuakEskatu = async () => {
    mezuaJarri("Kargatzen...", "info");

    try {
      const muga = Number(mugaSelect?.value || 50);

      const form = new URLSearchParams();
      form.append("action", burdinola_graf.action);
      form.append("nonce", burdinola_graf.nonce);
      form.append("muga", String(muga));

      const erantzuna = await fetch(burdinola_graf.ajax_url, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body: form.toString(),
      });

      const json = await erantzuna.json();

      if (!json.success) {
        mezuaJarri(json.data?.mezua || "Errorea datuak hartzean.", "errorea");
        grafikoakSuntsitu();
        return;
      }

      const datuak = json.data?.datuak || [];
      if (!datuak.length) {
        mezuaJarri("Ez dago daturik oraindik.", "abisua");
        grafikoakSuntsitu();
        return;
      }

      mezuaJarri(`Prest (${datuak.length} erregistro).`, "ongi");
      grafikoakMarraztu(datuak);

    } catch (e) {
      console.error(e);
      mezuaJarri("Ezin izan da zerbitzariarekin konektatu.", "errorea");
      grafikoakSuntsitu();
    }
  };

  berrituBtn?.addEventListener("click", datuakEskatu);
  mugaSelect?.addEventListener("change", datuakEskatu);

  datuakEskatu();
});
