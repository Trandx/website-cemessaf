#!/usr/bin/env python3
"""
Tests de bout en bout Web-X (Chromium via Playwright) :
  - splash public (logo client) et splash d'administration (Wx) : sortie automatique, une fois par session ;
  - prefers-reduced-motion respecté ;
  - prise de rendez-vous : onglets Appel / WhatsApp / Formulaire (clavier) ;
  - bouton de contact flottant ;
  - personnalisation : aperçu en direct dans l'iframe sans enregistrement ;
  - back-office compact sans débordement ni violation CSP (mobile et ordinateur).

Usage : python tests/e2e/webx.py http://127.0.0.1:8000 admin@exemple.cm 'MotDePasse'
"""
import sys
from playwright.sync_api import sync_playwright

BASE = sys.argv[1].rstrip("/")
EMAIL, PASSWORD = sys.argv[2], sys.argv[3]
failures = []


def check(cond, message):
    print(("  ok   " if cond else "  ÉCHEC ") + message)
    if not cond:
        failures.append(message)


with sync_playwright() as p:
    browser = p.chromium.launch()

    print("[splash public]")
    ctx = browser.new_context(viewport={"width": 1280, "height": 860})
    page = ctx.new_page()
    page.goto(BASE + "/", wait_until="domcontentloaded")
    check(page.locator("#site-splash").count() == 1, "le splash du site s'affiche à la première visite")
    page.wait_for_timeout(3400)
    hidden = page.evaluate("(() => { const s = document.getElementById('site-splash'); return !s || getComputedStyle(s).visibility === 'hidden' || getComputedStyle(s).opacity === '0'; })()")
    check(hidden, "le splash disparaît de lui-même")
    page.goto(BASE + "/services", wait_until="domcontentloaded")
    check(page.evaluate("document.documentElement.classList.contains('splash-seen')"), "pas de splash aux pages suivantes")
    ctx.close()

    ctx = browser.new_context(viewport={"width": 1280, "height": 860}, reduced_motion="reduce")
    page = ctx.new_page()
    page.goto(BASE + "/", wait_until="load")
    page.wait_for_timeout(900)
    gone = page.evaluate("(() => { const s = document.getElementById('site-splash'); return !s || getComputedStyle(s).visibility === 'hidden' || getComputedStyle(s).opacity === '0'; })()")
    check(gone, "mouvement réduit : splash quasi instantané")
    ctx.close()

    print("[rendez-vous et contact]")
    ctx = browser.new_context(viewport={"width": 390, "height": 844})
    page = ctx.new_page()
    csp = []
    page.on("console", lambda m: csp.append(m.text) if "Content Security Policy" in m.text else None)
    page.goto(BASE + "/rendez-vous", wait_until="networkidle")
    tabs = page.locator("[role=tab]")
    check(tabs.count() >= 2, f"{tabs.count()} onglets de prise de rendez-vous")
    tabs.first.focus()
    page.keyboard.press("ArrowRight")
    check(tabs.nth(1).get_attribute("aria-selected") == "true", "navigation au clavier entre les onglets")
    overflow = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
    check(overflow <= 1, f"pas de débordement horizontal sur mobile ({overflow}px)")
    fab = page.locator("[data-contact-toggle]").first
    if fab.count():
        fab.click()
        page.wait_for_timeout(300)
        check(page.locator("#contact-panel:not([hidden]) a[href^='tel:']").count() >= 1, "le bouton de contact affiche les numéros")
        page.keyboard.press("Escape")
    check(not csp, "aucune violation CSP côté public" + (f" : {csp[:2]}" if csp else ""))
    ctx.close()

    print("[administration]")
    ctx = browser.new_context(viewport={"width": 1440, "height": 900})
    page = ctx.new_page()
    csp = []
    page.on("console", lambda m: csp.append(m.text) if "Content Security Policy" in m.text else None)
    page.goto(BASE + "/admin/connexion", wait_until="domcontentloaded")
    check(page.locator("#wx-splash").count() == 1, "splash Web-X à l'ouverture du back-office")
    page.wait_for_timeout(3600)
    check(page.evaluate("(() => { const s = document.getElementById('wx-splash'); return !s || getComputedStyle(s).visibility === 'hidden'; })()"), "le splash Web-X disparaît")
    page.fill("#f-email", EMAIL)
    page.fill("#f-password", PASSWORD)
    page.click("form button.btn-primary")
    page.wait_for_load_state("networkidle")
    check("/admin" in page.url and "connexion" not in page.url, "connexion réussie")
    btn = page.locator("[data-dropdown-button]").first
    btn.click()
    check(page.locator("[data-dropdown-menu]:not([hidden])").count() == 1, "la cloche ouvre le panneau des notifications")
    page.keyboard.press("Escape")

    for url in ["/admin", "/admin/parametres/sections", "/admin/parametres/integrations", "/admin/parametres/integrations/create?plateforme=facebook",
                "/admin/parametres/contacts", "/admin/rendez-vous", "/admin/diffusions", "/admin/posts/create?type=event",
                "/admin/parametres/rendez-vous", "/admin/parametres/notifications", "/admin/parametres/securite", "/admin/notifications", "/admin/page-accueil"]:
        page.goto(BASE + url, wait_until="networkidle")
        overflow = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
        check(page.locator("h1").count() == 1 and overflow <= 1, f"{url} s'affiche sans débordement")

    # Hauteur des contrôles (section 18 : 2,5 rem = 40 px sur écran à pointeur fin).
    page.goto(BASE + "/admin/parametres/contacts/create", wait_until="networkidle")
    h = page.evaluate("Math.round(document.querySelector('input.field').getBoundingClientRect().height)")
    check(38 <= h <= 42, f"champ de saisie compact ({h}px)")

    print("[page d'accueil : ordre des sections]")
    page.goto(BASE + "/admin/page-accueil", wait_until="networkidle")
    labels = lambda: page.eval_on_selector_all("[data-sortable-item]", "els => els.map(e => e.dataset.label)")
    before = labels()
    page.locator("[data-sortable-item]").nth(3).locator("[data-sortable-handle]").drag_to(page.locator("[data-sortable-item]").nth(0), target_position={"x": 40, "y": 4})
    check(labels()[0] == before[3], "glisser-déposer d'une section en tête")
    handle = page.locator("[data-sortable-item]").nth(0).locator("[data-sortable-handle]")
    handle.focus(); page.keyboard.press("ArrowDown")
    check(labels()[1] == before[3], "déplacement au clavier (flèche bas)")
    check(page.locator("[data-sortable-item]").nth(1).locator("[data-sortable-order]").input_value() == "2", "ordre reporté dans le formulaire")
    page.evaluate("window.onbeforeunload = null")

    print("[personnalisation en direct]")
    page.goto(BASE + "/admin/parametres/personnalisation", wait_until="networkidle")
    frame = page.frame_locator("[data-preview-frame]")
    frame.locator("body[data-theme-preview]").wait_for(timeout=8000)
    page.fill("#t-color_primary", "#7a1fa2")
    page.wait_for_timeout(1200)
    applied = page.frames[1].evaluate("getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim()") if len(page.frames) > 1 else ""
    check(applied.lower() == "#7a1fa2", f"l'aperçu applique la couleur sans enregistrer ({applied})")
    page.locator("[data-preview-width='390px']").click()
    page.wait_for_timeout(300)
    w = page.evaluate("Math.round(document.querySelector('[data-preview-frame]').getBoundingClientRect().width)")
    check(w <= 392, f"bascule de l'aperçu en largeur mobile ({w}px)")
    check(not csp, "aucune violation CSP dans l'administration" + (f" : {csp[:2]}" if csp else ""))
    page.evaluate("window.onbeforeunload = null")
    ctx.close()

    print("[administration mobile]")
    ctx = browser.new_context(viewport={"width": 390, "height": 844}, has_touch=True, is_mobile=True)
    page = ctx.new_page()
    page.goto(BASE + "/admin/connexion", wait_until="networkidle")
    page.fill("#f-email", EMAIL); page.fill("#f-password", PASSWORD)
    page.click("form button.btn-primary"); page.wait_for_load_state("networkidle")
    for url in ["/admin", "/admin/rendez-vous", "/admin/parametres/integrations", "/admin/page-accueil"]:
        page.goto(BASE + url, wait_until="networkidle")
        overflow = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
        check(overflow <= 1, f"{url} mobile sans débordement ({overflow}px)")
    h = page.evaluate("Math.round(document.querySelector('.btn').getBoundingClientRect().height)")
    check(h >= 40, f"cibles tactiles conservées sur mobile ({h}px)")
    ctx.close()
    browser.close()

print("\n" + ("TOUS LES TESTS WEB-X SONT PASSÉS" if not failures else f"{len(failures)} échec(s)"))
sys.exit(1 if failures else 0)
