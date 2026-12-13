// swipe.js : glisser les cartes à droite (adopter) ou à gauche (passer).
// JavaScript pur : événements "pointer" (souris + tactile), fetch() vers api/swipe.php, confettis en canvas.

const zone = document.getElementById('zone-swipe');

if (zone) {
    const jeton = zone.dataset.csrf;
    const SEUIL = 110;            // distance en pixels pour valider un swipe
    let carte = null;             // carte en cours de glissement
    let departX = 0, departY = 0, dx = 0, dy = 0;
    let occupe = false;           // évite deux swipes en même temps

    // La carte du dessus est le dernier élément .carte-bug de la zone
    function carteDuDessus() {
        const cartes = zone.querySelectorAll('.carte-bug');
        return cartes.length ? cartes[cartes.length - 1] : null;
    }

    // Déplace la carte et fait apparaître le tampon ADOPTÉ ou NOPE
    function positionner(c, x, y) {
        c.style.transform = `translate(${x}px, ${y}px) rotate(${x / 12}deg)`;
        c.querySelector('.tampon-like').style.opacity = Math.max(0, Math.min(1, x / SEUIL));
        c.querySelector('.tampon-nope').style.opacity = Math.max(0, Math.min(1, -x / SEUIL));
    }

    zone.addEventListener('pointerdown', (ev) => {
        const c = ev.target.closest('.carte-bug');
        if (!c || c !== carteDuDessus() || occupe) return;
        carte = c;
        departX = ev.clientX;
        departY = ev.clientY;
        dx = dy = 0;
        carte.classList.add('en-mouvement');
        carte.setPointerCapture(ev.pointerId);
    });

    zone.addEventListener('pointermove', (ev) => {
        if (!carte) return;
        dx = ev.clientX - departX;
        dy = ev.clientY - departY;
        positionner(carte, dx, dy);
    });

    zone.addEventListener('pointerup', () => {
        if (!carte) return;
        const c = carte;
        carte = null;
        c.classList.remove('en-mouvement');
        if (dx > SEUIL) envoyer(c, 'like');
        else if (dx < -SEUIL) envoyer(c, 'nope');
        else {                              // pas assez loin : la carte revient au centre
            positionner(c, 0, 0);
            c.style.transform = '';
        }
    });

    // Boutons et flèches du clavier
    function swipeAuto(choix) {
        const c = carteDuDessus();
        if (c && !occupe) envoyer(c, choix);
    }
    document.getElementById('bouton-like').addEventListener('click', () => swipeAuto('like'));
    document.getElementById('bouton-nope').addEventListener('click', () => swipeAuto('nope'));
    document.addEventListener('keydown', (ev) => {
        if (!document.getElementById('fenetre-match').hidden) return;
        if (ev.key === 'ArrowRight') swipeAuto('like');
        if (ev.key === 'ArrowLeft') swipeAuto('nope');
    });

    // Fait partir la carte hors de l'écran puis prévient le serveur
    async function envoyer(c, choix) {
        occupe = true;
        const sens = choix === 'like' ? 1 : -1;
        positionner(c, sens * window.innerWidth, dy + 60);
        c.style.opacity = '0';

        const donnees = new FormData();
        donnees.append('bug_id', c.dataset.id);
        donnees.append('choix', choix);
        donnees.append('csrf', jeton);

        try {
            const rep = await fetch('api/swipe.php', { method: 'POST', body: donnees });
            const json = await rep.json();
            if (json.match) afficherMatch(json.nom);
            else if (json.refus) afficherRefus(json.refus);
            else if (json.erreur) afficherRefus('Erreur : ' + json.erreur);
        } catch (e) {
            afficherRefus('Le serveur a planté. Ironique, pour un site de bugs.');
        }
        setTimeout(() => { c.remove(); occupe = false; }, 350);
    }

    // Bulle "le bug a refusé"
    let minuteur = null;
    function afficherRefus(texte) {
        const bulle = document.getElementById('bulle-refus');
        bulle.textContent = '💔 ' + texte;
        bulle.hidden = false;
        clearTimeout(minuteur);
        minuteur = setTimeout(() => { bulle.hidden = true; }, 3500);
    }

    // Fenêtre "C'est un match" + pluie de confettis
    function afficherMatch(nom) {
        const fenetre = document.getElementById('fenetre-match');
        document.getElementById('match-texte').textContent = nom + ' a accepté de vivre dans votre code.';
        fenetre.hidden = false;
        lancerConfettis(document.getElementById('confettis'));
    }
    document.getElementById('fermer-match').addEventListener('click', () => {
        document.getElementById('fenetre-match').hidden = true;
    });
}

// ---------- Confettis dessinés à la main dans un <canvas> ----------
function lancerConfettis(canvas) {
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    const symboles = ['🐛', '🐞', '💥', '❤️', '🔥'];
    const couleurs = ['#fff', '#ffe066', '#2ecc71', '#74b9ff', '#a29bfe'];
    const morceaux = [];
    for (let i = 0; i < 160; i++) {
        morceaux.push({
            x: canvas.width / 2, y: canvas.height / 2,
            vx: (Math.random() - 0.5) * 18, vy: Math.random() * -18 - 4,
            angle: Math.random() * 6, vitesseAngle: (Math.random() - 0.5) * 0.3,
            taille: 6 + Math.random() * 10,
            couleur: couleurs[i % couleurs.length],
            symbole: i % 6 === 0 ? symboles[i % symboles.length] : null,
        });
    }
    let images = 0;
    function dessiner() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        for (const m of morceaux) {
            m.vy += 0.4;                // gravité
            m.vx *= 0.99;               // frottement de l'air
            m.x += m.vx;
            m.y += m.vy;
            m.angle += m.vitesseAngle;
            ctx.save();
            ctx.translate(m.x, m.y);
            ctx.rotate(m.angle);
            if (m.symbole) {
                ctx.font = (m.taille * 2.5) + 'px serif';
                ctx.fillText(m.symbole, 0, 0);
            } else {
                ctx.fillStyle = m.couleur;
                ctx.fillRect(-m.taille / 2, -m.taille / 4, m.taille, m.taille / 2);
            }
            ctx.restore();
        }
        if (++images < 220) requestAnimationFrame(dessiner);
        else ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
    dessiner();
}
