# logomarketing.dk

Statisk site (HTML/CSS/JS) med tre små PHP-filer, der taler med hubben (`supplier-hub`). Forespørgsler, tilbud og ordrer ligger i hubben under "Bookinger og ordrer".
Hostes på Nordicway (cPanel, konto `halsedis` på cp17.nordicway.dk).

- `tools/side-skabelon.html` – **ret her**: alle offentlige sider i én fil
- `tools/byg-sider.py` – kør `python3 tools/byg-sider.py` efter hver rettelse. Den skriver `index.html`,
  `reklametelte/`, `dogtags/`, `merchandise/`, `foreninger/`, `handelsbetingelser/` og `sitemap.xml`
  (hver side med egen titel, beskrivelse og canonical). Ret aldrig i de genererede filer.
- `server/` – PHP mellem siden og hubben: `forespoergsel.php` (formularen, sender mail hvis hubben er nede), `tilbud.php` og `fil.php` (kundens side). `LM_HUB_URL` i miljøet peger på en anden hub ved test
- `admin.html` – arkiv: det gamle CRM i Supabase, indtil det lukkes (kræver login, ingen links til det)
- `t/` – kundens tilbuds- og ordreside (`/t/?k=KODE`)
- `assets/js/config.js` – **teltpriser** (ét sted)
- `supabase/` – det gamle systems databaseskema, patches og edge function `notify-lead` (deployes ikke til webhotellet)

## Deploy
Repo på serveren: `~/repos/logomarketing` → `./deploy.sh` (git pull + rsync til document root).
Uden SSH: cPanel → Git Version Control → Deploy HEAD (bruger `.cpanel.yml`).

Se `FLYTNING.md` for flytningen fra Simply og `OPSÆTNING.md` for Supabase/Resend.
