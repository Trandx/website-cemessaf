#!/usr/bin/env python3
"""
Tests de bout en bout dans un vrai navigateur (Chromium via Playwright).

Vérifie, sur l'application lancée (php artisan serve) :
  - absence de débordement horizontal sur mobile, tablette et ordinateur ;
  - menu mobile (ouverture, focus, fermeture avec Échap) ;
  - carrousel (flèches, indicateurs, pause) ;
  - visionneuse de la galerie (ouverture, navigation, fermeture) ;
  - lecteur YouTube différé (iframe youtube-nocookie insérée seulement au clic) ;
  - aucune violation de la Content Security Policy dans la console.

Prérequis : pip install playwright && python -m playwright install chromium
Usage     : python tests/e2e/smoke.py http://127.0.0.1:8000
"""
import sys
from playwright.sync_api import sync_playwright

BASE = sys.argv[1].rstrip("/") if len(sys.argv) > 1 else "http://127.0.0.1:8000"
PAGES = ["/", "/le-cemessaf", "/nos-centres", "/nos-centres/douala", "/services", "/services/ophtalmologie",
         "/actualites", "/galerie", "/galerie/ophtalmologie", "/videos", "/contact"]
VIEWPORTS = {"mobile": (360, 740), "tablette": (768, 1024), "ordinateur": (1440, 900)}
failures = []


def check(cond, message):
    print(("  ok   " if cond else "  ÉCHEC ") + message)
    if not cond:
        failures.append(message)


with sync_playwright() as p:
    browser = p.chromium.launch()

    # 1. Responsive : pas de défilement horizontal parasite ---------------------
    for name, (w, h) in VIEWPORTS.items():
        page = browser.new_page(viewport={"width": w, "height": h})
        csp = []
        page.on("console", lambda m: csp.append(m.text) if "Content Security Policy" in m.text else None)
        print(f"[{name} {w}px]")
        for url in PAGES:
            page.goto(BASE + url, wait_until="domcontentloaded")
            overflow = page.evaluate("document.documentElement.scrollWidth - document.documentElement.clientWidth")
            check(overflow <= 1, f"{url} sans débordement horizontal ({overflow}px)")
        check(not csp, "aucune violation CSP" + (f" : {csp[:2]}" if csp else ""))
        page.close()

    # 2. Menu mobile -------------------------------------------------------------
    print("[menu mobile]")
    page = browser.new_page(viewport={"width": 375, "height": 800})
    page.goto(BASE + "/", wait_until="networkidle")
    page.click("[data-menu-open]")
    check(page.locator("#mobile-panel[data-open]").count() == 1, "le menu s'ouvre")
    check(page.evaluate("document.activeElement.closest('#mobile-panel') !== null"), "le focus est placé dans le menu")
    page.keyboard.press("Escape")
    page.wait_for_timeout(350)
    check(page.locator("#mobile-panel[data-open]").count() == 0, "Échap ferme le menu")
    page.close()

    # 3. Carrousel principal -----------------------------------------------------
    print("[carrousel]")
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    page.goto(BASE + "/", wait_until="networkidle")
    carousel = page.locator("[data-carousel]").first
    check(carousel.locator(".carousel-dot").count() >= 2, "indicateurs de position générés")
    first = carousel.locator(".carousel-dot").first.get_attribute("aria-current")
    carousel.locator("[data-carousel-next]").click()
    page.wait_for_timeout(700)
    check(first == "true" and carousel.locator(".carousel-dot").nth(1).get_attribute("aria-current") == "true", "la flèche suivante change d'élément")
    check(carousel.locator(".carousel-slide[inert]").count() >= 1, "les éléments masqués sont inertes (hors tabulation)")
    toggle = carousel.locator("[data-carousel-toggle]")
    toggle.click()
    check("Reprendre" in (toggle.get_attribute("aria-label") or ""), "le bouton pause arrête le défilement automatique")
    page.close()

    # 4. Visionneuse -------------------------------------------------------------
    print("[galerie]")
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    page.goto(BASE + "/galerie/ophtalmologie", wait_until="networkidle")
    page.locator("[data-lightbox]").first.click()
    check(page.locator("dialog.lightbox[open]").count() == 1, "la visionneuse s'ouvre")
    counter = page.locator("[data-lb-counter]").inner_text()
    page.keyboard.press("ArrowRight")
    check(page.locator("[data-lb-counter]").inner_text() != counter, "flèche du clavier : photo suivante")
    page.keyboard.press("Escape")
    check(page.locator("dialog.lightbox[open]").count() == 0, "Échap ferme la visionneuse")
    page.close()

    # 5. Lecteur YouTube ---------------------------------------------------------
    print("[vidéo]")
    page = browser.new_page(viewport={"width": 1280, "height": 900})
    page.goto(BASE + "/videos", wait_until="domcontentloaded")
    if page.locator("[data-yt]").count():
        check(page.locator("iframe[src*='youtube']").count() == 0, "aucun lecteur YouTube chargé avant le clic")
        page.locator("[data-yt] .yt-play").first.click()
        check(page.locator("iframe[src^='https://www.youtube-nocookie.com/embed/']").count() == 1, "le clic insère le lecteur officiel youtube-nocookie")
    else:
        print("  (aucune vidéo publiée : test ignoré)")
    page.close()

    browser.close()

print("\n" + ("TOUS LES TESTS NAVIGATEUR SONT PASSÉS" if not failures else f"{len(failures)} échec(s)"))
sys.exit(1 if failures else 0)
