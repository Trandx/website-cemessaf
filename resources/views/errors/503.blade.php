{{-- Page autonome : ne dépend ni de la base de données ni des données partagées. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Maintenance en cours | CEMESSAF</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center bg-muted p-4">
    <main class="card card-body max-w-xl text-center">
        <img src="/images/logo-cemessaf.svg" alt="CEMESSAF" class="mx-auto size-16">
        <p class="mt-4 font-bold text-primary">Erreur 503</p>
        <h1 class="mt-2 text-h2">Maintenance en cours</h1>
        <p class="mt-4">Le site est momentanément indisponible pour maintenance. Merci de revenir dans quelques minutes.</p>
        <a href="/" class="btn btn-primary mt-5">Revenir à l’accueil</a>
    </main>
</body>
</html>
