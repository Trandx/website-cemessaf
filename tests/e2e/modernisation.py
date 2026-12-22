#!/usr/bin/env python3
"""
Tests de bout en bout « modernisation du CMS » (Chromium via Playwright) :
navigation dynamique (barre latérale, historique), formulaires envoyés en arrière-plan
(erreurs sous les champs, saisie conservée, message, double envoi bloqué), menus,
confirmation, médiathèque Vue, test de connexion d'un disque S3 (s'il en existe un),
recherche sans rechargement, déconnexion.

Usage : python tests/e2e/modernisation.py http://127.0.0.1:8000 admin@exemple.cm 'MotDePasse'
Les données modifiées sont restaurées (lien de menu ajouté puis supprimé, chaîne YouTube remise).
"""
import sys
from playwright.sync_api import sync_playwright
B = sys.argv[1].rstrip("/")
EMAIL, PASSWORD = sys.argv[2], sys.argv[3]
errs=[]; fails=[]
def check(c,m):
    print(("  ok   " if c else "  ÉCHEC ")+m)
    if not c: fails.append(m)
with sync_playwright() as p:
    b=p.chromium.launch(); ctx=b.new_context(viewport={"width":1440,"height":900})
    pg=ctx.new_page()
    pg.on("pageerror", lambda e: errs.append(str(e)))
    pg.on("console", lambda m: errs.append(m.text) if m.type=="error" else None)
    pg.goto(B+"/admin/connexion"); pg.fill("#f-email", EMAIL); pg.fill("#f-password", PASSWORD); pg.click("button[type=submit], form button")
    pg.wait_for_load_state("networkidle")
    pg.evaluate("window.__marker = 42")
    # Barre latérale : blocs fermés sur le tableau de bord, accordéon (un seul espace ouvert)
    check(pg.locator("#admin-sidebar details[open]").count() == 0, "tableau de bord : espaces Site web et CMS repliés")
    pg.click("#admin-sidebar details[data-tone=cms] > summary"); pg.wait_for_timeout(150)
    pg.click("#admin-sidebar details[data-tone=site] > summary"); pg.wait_for_timeout(150)
    check(pg.locator("#admin-sidebar details[open]").count() == 1 and pg.locator("#admin-sidebar details[data-tone=site][open]").count() == 1, "accordéon : un seul espace ouvert")
    count = int(pg.locator("#admin-sidebar details[data-tone=site] .wx-nav-count").text_content())
    check(count == pg.locator("#admin-sidebar details[data-tone=site] a.wx-nav-item").count(), f"compteur Site web = nombre de liens ({count})")
    # navigation dynamique via la barre latérale
    pg.click("#admin-sidebar a:has-text('Actualités')"); pg.wait_for_load_state("networkidle"); pg.wait_for_timeout(300)
    check(pg.evaluate("window.__marker") == 42, "lien de la barre latérale : pas de rechargement complet")
    check("/admin/posts" in pg.url or "actualites" in pg.url, f"URL mise à jour ({pg.url})")
    check(pg.locator("#admin-sidebar a[aria-current=page]:has-text('Actualités')").count()==1, "barre latérale : élément actif mis à jour")
    pg.go_back(); pg.wait_for_timeout(600)
    check(pg.evaluate("window.__marker") == 42 and pg.url.rstrip('/').endswith('/admin'), f"retour arrière dynamique ({pg.url})")
    # Paramètres : erreur inline
    pg.goto(B+"/admin/site/parametres/general"); pg.wait_for_load_state("networkidle"); pg.evaluate("window.__marker = 7")
    original = pg.input_value("[name=youtube_channel_url]")
    pg.fill("[name=youtube_channel_url]", "https://evil.test/x")
    pg.click("main button:has-text('Enregistrer')"); pg.wait_for_timeout(800)
    check(pg.evaluate("window.__marker") == 7, "envoi en arrière-plan (pas de rechargement)")
    check(pg.locator("[data-ajax-error]").count() >= 1, "erreur affichée sous le champ")
    check(pg.locator("[name=youtube_channel_url][aria-invalid=true]").count()==1, "champ signalé (aria-invalid)")
    check(pg.input_value("[name=youtube_channel_url]") == "https://evil.test/x", "saisie conservée")
    pg.fill("[name=youtube_channel_url]", original)
    pg.click("main button:has-text('Enregistrer')"); pg.wait_for_timeout(1000)
    check(pg.locator(".wx-toast").count()>=1 and "enregistr" in pg.locator(".wx-toast").first.inner_text().lower(), "message de confirmation immédiat")
    check(pg.locator("[data-ajax-error]").count()==0, "erreurs effacées après succès")
    check(pg.evaluate("window.__marker") == 7, "rafraîchissement partiel après succès")
    # Double envoi bloqué
    n = pg.evaluate("""async () => { let count = 0; const orig = window.fetch; window.fetch = (...a) => { if ((a[1]||{}).method === 'POST') count++; return orig(...a); };
        const f = document.querySelector('main form[method=POST]'); const b = f.querySelector('button:not([type=button])');
        b.click(); b.click(); f.requestSubmit(); await new Promise(r => setTimeout(r, 1200)); window.fetch = orig; return count; }""")
    check(n == 1, f"double envoi bloqué ({n} requête(s))")
    # Menus : ajout puis suppression avec confirmation
    pg.goto(B+"/admin/site/navigation?menu=footer"); pg.wait_for_load_state("networkidle"); pg.evaluate("window.__marker = 9")
    before = pg.locator("main ol[data-sortable] > li[data-sortable-item]").count()
    pg.click("main button:has-text('Ajouter un lien')"); pg.wait_for_timeout(1200)
    after = pg.locator("main ol[data-sortable] > li[data-sortable-item]").count()
    check(after == before+1 and pg.evaluate("window.__marker")==9, f"ajout d'un lien sans rechargement ({before}→{after})")
    last = pg.locator("main ol[data-sortable] > li[data-sortable-item]").last
    last.locator("summary").click() if not last.locator("details").get_attribute("open") is not None else None
    last.locator("button:has-text('Supprimer')").click(); pg.wait_for_timeout(300)
    check(pg.locator("#confirm-dialog[open]").count()==1, "boîte de confirmation")
    pg.click("#confirm-dialog [data-confirm-accept]"); pg.wait_for_timeout(1200)
    check(pg.locator("main ol[data-sortable] > li[data-sortable-item]").count()==before, "suppression appliquée, liste rafraîchie")
    # Médiathèque : montage puis navigation
    pg.goto(B+"/admin/cms/mediatheque"); pg.wait_for_load_state("networkidle"); pg.wait_for_timeout(800)
    check(pg.locator("[data-media-library] .wx-tile, [data-media-library] [role=grid], [data-media-library] input[type=search]").count()>=1, "médiathèque Vue montée")
    pg.click("#admin-sidebar a:has-text('Stockage')"); pg.wait_for_load_state("networkidle"); pg.wait_for_timeout(500)
    # Test de connexion d'un disque S3 déclaré (s'il y en a un)
    tester = pg.locator("main tr button[data-storage-test]")
    if tester.count():
        tester.first.click(); pg.wait_for_timeout(3000)
        res = tester.first.locator("xpath=ancestor::tr").locator("[data-storage-test-result]").inner_text()
        check(res.strip() not in ("", "Test en cours…"), f"test de connexion S3 affiché sans rechargement : {res.strip()[:80]}")
    else:
        print("  (aucun disque S3 déclaré : test de connexion ignoré)")
    # Filtres GET
    pg.goto(B+"/admin/posts"); pg.wait_for_load_state("networkidle"); pg.evaluate("window.__marker = 11")
    sf = pg.locator("main form[method=GET] input[type=search], main form[method=get] input[name=q]")
    if sf.count():
        sf.first.fill("zzzz-introuvable"); sf.first.press("Enter"); pg.wait_for_timeout(900)
        check(pg.evaluate("window.__marker")==11 and "zzzz" in pg.url, f"recherche sans rechargement ({pg.url})")
    else:
        print("  (pas de recherche sur la liste)")
    # Déconnexion : navigation classique vers la page de connexion
    pg.click("header form[action$='deconnexion'] button, header button[title='Se déconnecter']"); pg.wait_for_timeout(1500)
    check("connexion" in pg.url, f"déconnexion ({pg.url})")
    b.close()
errs = [e for e in errs if "422" not in e]  # réponses de validation attendues
check(not errs, f"aucune erreur JavaScript ({errs[:3]})")
print("\nTOUS LES TESTS « MODERNISATION » SONT PASSÉS" if not fails else f"\n{len(fails)} ÉCHEC(S)")
sys.exit(1 if fails else 0)
