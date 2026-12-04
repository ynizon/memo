<x-calendar-layout>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <div class="mt-4 row" style="margin:0">
            <div class="col-9">
                <div class="" style="font-size:30px">
                    <ul style="list-style: none">
                        @foreach ($events as $event)
                            <li style="color:{{$event['color']}}">{{ $event['dt'] }} - {{$event['summary']}}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-3" style="color:#ffffff">
                <div class="" style="font-size:40px">
                    {{date("d-m H:i")}}
                    <br/>
                    {{$meteo['daily']['weather_code'][0]}} {{$meteo['daily']['temperature_2m_min'][0]}}° / {{$meteo['daily']['temperature_2m_max'][0]}}°
                </div>
                <br/>

                <ul style="font-size:22px;list-style: none">
                @for($k=1;$k<7; $k++)
                    <li>
                        {{$meteo['daily']['weather_code'][$k]}} {{$meteo['daily']['time'][$k]}} {{$meteo['daily']['temperature_2m_min'][$k]}}° / {{$meteo['daily']['temperature_2m_max'][$k]}}°
                    </li>
                @endfor
                </ul>
            </div>
        </div>
</main>

<script>
    window.addEventListener('DOMContentLoaded', () => {

        // Fonction pour activer le plein écran
        const triggerFullScreen = () => {
            const docElm = document.documentElement;

            // Gestion des compatibilités navigateurs (Safari, Chrome, Firefox)
            if (docElm.requestFullscreen) {
                docElm.requestFullscreen();
            } else if (docElm.webkitRequestFullscreen) { /* Safari */
                docElm.webkitRequestFullscreen();
            } else if (docElm.msRequestFullscreen) { /* IE11 / Edge ancien */
                docElm.msRequestFullscreen();
            }

            // Une fois le plein écran activé, on supprime l'écouteur pour ne pas le déclencher à chaque clic
            document.removeEventListener('click', triggerFullScreen);
        };

        // On écoute le premier clic sur le document
        document.addEventListener('click', triggerFullScreen);
    });

    document.addEventListener('DOMContentLoaded', () => {
        // 1. Gestion du plein écran au premier clic (gardé de l'étape précédente)
        const triggerFullScreen = () => {
            const docElm = document.documentElement;
            if (docElm.requestFullscreen) docElm.requestFullscreen();
            else if (docElm.webkitRequestFullscreen) docElm.webkitRequestFullscreen();

            document.removeEventListener('click', triggerFullScreen);
        };
        document.addEventListener('click', triggerFullScreen);

        // 2. Logique de rafraîchissement automatique et sauvegarde
        const UNE_HEURE = 60 * 60 * 1000; // 3 600 000 millisecondes
        const storageKey = 'last_valid_calendar_html';

        // Si on est hors ligne au démarrage, on tente de restaurer ce qu'on a
        if (!navigator.onLine && localStorage.getItem(storageKey)) {
            document.body.innerHTML = localStorage.getItem(storageKey);
        }

        function refreshData() {
            // On recharge l'URL actuelle en arrière-plan
            fetch(window.location.href)
                .then(response => {
                    if (!response.ok) throw new Error('Serveur indisponible');
                    return response.text();
                })
                .then(html => {
                    // On extrait le contenu du body reçu pour mettre à jour la page actuelle
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newBody = doc.body.innerHTML;

                    // 1. On met à jour l'affichage actuel
                    document.body.innerHTML = newBody;

                    // 2. On sauvegarde cette version valide en cache local
                    localStorage.setItem(storageKey, newBody);

                    // Comme on a écrasé le body, on réattache l'écouteur du plein écran si nécessaire
                    document.addEventListener('click', triggerFullScreen);
                })
                .catch(error => {
                    console.log("Erreur de rafraîchissement (Réseau/Serveur down). Conservation de l'ancienne page.", error);
                    // En cas d'erreur (404, 500, coupure internet), on ne fait rien !
                    // La page actuelle reste affichée intacte à l'écran.
                });
        }

        // Lancer le rafraîchissement toutes les heures
        setInterval(refreshData, UNE_HEURE);
    });
</script>
</x-calendar-layout>
