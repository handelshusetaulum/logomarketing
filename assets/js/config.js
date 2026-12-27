// ============================================================
//  Teltpriser (ekskl. moms) – ret her, så slår det igennem på
//  sitet, i formularen, og i det tilbud, hubben laver ud fra den.
//  Hubben gemmer variant-nummeret (0–5).
// ============================================================
window.LM_TENT = {
  variants: [
    { id: 0, short: "Kun tag",   name: "Kun tag" },
    { id: 1, short: "Bagvæg",    name: "Tag + bagvæg" },
    { id: 2, short: "+ 2 halve", name: "Bagvæg + 2 halve sidevægge" },
    { id: 3, short: "+ 3 halve", name: "Bagvæg + 3 halve vægge", hidden: true }, // findes ikke hos fabrikken – skjult, id bevaret
    { id: 4, short: "3 vægge",   name: "3 hele vægge (bag + 2 sider)" },
    { id: 5, short: "Lukket",    name: "Lukket – alle 4 vægge" }
  ],
  prices: {
    "3x3": [4999, 4999, 6799, 6999, 7299, 7999],
    "3x6": [7999, 8999, 9999, 10499, 10999, 11999]
  },
  // Varianter, der ikke sælges i en størrelse. Prisen bliver stående af hensyn til gamle forespørgsler i admin.
  notSold: { "3x3": [0] },
  sold: function (size, v) { return (this.notSold[size] || []).indexOf(+v) === -1; },
  price: function (size, v) { var P = this.prices[size] || this.prices["3x3"]; var i = Math.max(0, Math.min(5, +v || 0)); return P[i]; },
  label: function (v) { var x = this.variants[Math.max(0, Math.min(5, +v || 0))]; return x ? x.name : ""; }
};
