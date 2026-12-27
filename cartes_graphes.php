<!-- cartes_graphes.php : fragment inclus par mesgraphes.php -->
<div class="crumbs" id="crumbs" style="padding:10px 0;font-size:14px;"></div>
<div class="graphs-grid" id="graphsGrid"></div>

<script>
let dossierCourant = null; // null = "Mon espace"

//UNE SEULE définition de loadGraphs
async function loadGraphs(dossierId) {
    dossierCourant = (dossierId === null || dossierId === undefined || dossierId === '') ? null : parseInt(dossierId);
    try {
        const url = 'get_graphes.php' + (dossierCourant ? '?dossier=' + dossierCourant : '');
        const response = await fetch(url);
        const data = await response.json();

        // ----- Fil d'Ariane -----
        let crumbs = '<a onclick="loadGraphs(null)" style="cursor:pointer;color:#2563eb;text-decoration:none;">📁 Mon espace</a>';
        if (data.chemin && data.chemin.length) {
            data.chemin.forEach((d, i) => {
                const last = i === data.chemin.length - 1;
                crumbs += ' <span style="color:#94a3b8;">›</span> '
                    + (last
                        ? `<span style="font-weight:600;">📁 ${d.nom}</span>`
                        : `<a onclick="loadGraphs(${d.id})" style="cursor:pointer;color:#2563eb;text-decoration:none;">📁 ${d.nom}</a>`);
            });
        }
        document.getElementById('crumbs').innerHTML = crumbs;

        // ----- Grille -----
        const grid = document.getElementById('graphsGrid');
        grid.innerHTML = '';

        // Cartes dossiers
        (data.dossiers || []).forEach(f => {
            const card = document.createElement('div');
            card.className = 'graph-card';
            card.style.cursor = 'pointer';
            card.title = 'Ouvrir le dossier';
            card.innerHTML = `
                <div class="graph-card-header"><h3>📁 ${f.nom}</h3><p>${f.nb_elements} élément(s)</p></div>
                <div class="graph-card-image"><i class="fas fa-folder fa-3x" style="color:#f59e0b;"></i></div>
                <div class="graph-card-footer">
                    <button class="btn" onclick="event.stopPropagation(); loadGraphs(${f.id});">Ouvrir</button>
                </div>`;
            card.onclick = () => loadGraphs(f.id);
            grid.appendChild(card);
        });

        // Cartes graphes
        (data.graphes || []).forEach(graph => {
            const card = document.createElement('div');
            card.className = 'graph-card';
            card.innerHTML = `
                <div class="graph-card-header"><h3>${graph.titre}</h3><p>${graph.description || ''}</p></div>
                <div class="graph-card-image">
                    ${graph.lien_imagegraph
                        ? `<img src="${cheminVersUrl(graph.lien_imagegraph)}" alt="Graphique"
                               onclick="executerGraphe('${graph.lien_execution}')"
                               style="width:250px;height:auto;cursor:pointer;" title="Cliquer pour exécuter">`
                        : `<i onclick="executerGraphe('${graph.lien_execution}')"
                              class="fas fa-chart-bar fa-3x" style="cursor:pointer;"
                              title="Cliquer pour exécuter"></i>`}
                </div>
                <div class="graph-card-footer">
                    <button class="btn" onclick="executerGraphe('${graph.lien_execution}')">Exécuter</button>
                    <button class="btn btn-outline" onclick="window.open('creer.php?mode=modification&id=${graph.id}','_self')">Modifier</button>
                    <button class="btn btn-danger" onclick="supprimerGraphe(${graph.id})">Supprimer</button>
                </div>`;
            grid.appendChild(card);
        });
    } catch (error) {
        console.error("Erreur chargement graphes :", error);
    }
}

// Fonctions utilitaires (gardez les vôtres, une seule copie)
function cheminVersUrl(chemin) {
    if (!chemin) return null;
    let url = chemin.replace(/\\/g, '/');
    const idx = url.indexOf('htdocs/');
    if (idx !== -1) url = '/' + url.substring(idx + 'htdocs/'.length);
    return url;
}
function executerGraphe(chemin) {
    const url = cheminVersUrl(chemin);
    if (!url) { alert("Aucune page n'est associée à ce graphe."); return; }
    window.open(url, '_self');
}
async function supprimerGraphe(idGraphe) {
    if (!confirm("Êtes-vous sûr de vouloir supprimer ce graphe ?")) return;
    const response = await fetch('supprimer_graphe.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${idGraphe}`
    });
    alert(await response.text());
    loadGraphs(dossierCourant);
}

// Création de dossier dans le dossier courant
async function creerDossier() {
    const nom = prompt('Nom du nouveau dossier :');
    if (!nom || !nom.trim()) return;
    const body = new URLSearchParams({ nom: nom.trim(), parent: dossierCourant ?? '' });
    const res = await fetch('creer_dossier.php', { method: 'POST', body });
    const result = await res.json();
    if (result.success) loadGraphs(dossierCourant);
    else alert("Erreur : " + (result.error || 'création impossible'));
}

// UN SEUL listener de chargement
window.addEventListener('DOMContentLoaded', () => loadGraphs(null));
</script>