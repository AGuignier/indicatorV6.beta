<?php



$chaine = <<<HTML
<!DOCTYPE html>
<!-- saved from url=(0041)http://localhost/indicatorV0/mistral2.php -->
<html lang="fr"><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8"><title>Résultat</title>
   
</head><body>

    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualisation des données de lecture</title>
    <script src="./Résultat1_files/chart.js.téléchargement"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .chart-container {
            position: relative;
            height: 500px;
            width: 100%;
        }
        .data-table {
            margin-top: 20px;
            border-collapse: collapse;
            width: 100%;
        }
        .data-table th, .data-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }
        .data-table th {
            background-color: #f2f2f2;
        }
    </style>


    <h1>Analyse des lectures par mois et année</h1>

    <div class="chart-container">
        <canvas id="graphique" width="1851" height="625" style="display: block; box-sizing: border-box; height: 500px; width: 1480.8px;"></canvas>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>Mois</th>
                <th>Année</th>
                <th>Nombre de documents (nb)</th>
                <th>% Lecture</th>
            </tr>
        </thead>
        <tbody id="data-table-body">
            <!-- Les données seront affichées ici -->
        <tr>
                <td>1</td>
                <td>2025</td>
                <td>9</td>
                <td>10%</td>
            </tr><tr>
                <td>2</td>
                <td>2025</td>
                <td>9</td>
                <td>20%</td>
            </tr><tr>
                <td>3</td>
                <td>2025</td>
                <td>18</td>
                <td>30%</td>
            </tr><tr>
                <td>4</td>
                <td>2025</td>
                <td>2</td>
                <td>40%</td>
            </tr><tr>
                <td>5</td>
                <td>2025</td>
                <td>1</td>
                <td>50%</td>
            </tr><tr>
                <td>6</td>
                <td>2025</td>
                <td>9</td>
                <td>30%</td>
            </tr><tr>
                <td>7</td>
                <td>2025</td>
                <td>13</td>
                <td>10%</td>
            </tr><tr>
                <td>8</td>
                <td>2025</td>
                <td>15</td>
                <td>40%</td>
            </tr><tr>
                <td>9</td>
                <td>2025</td>
                <td>4</td>
                <td>40%</td>
            </tr><tr>
                <td>10</td>
                <td>2025</td>
                <td>16</td>
                <td>49%</td>
            </tr><tr>
                <td>11</td>
                <td>2025</td>
                <td>13</td>
                <td>49%</td>
            </tr><tr>
                <td>12</td>
                <td>2025</td>
                <td>7</td>
                <td>49%</td>
            </tr></tbody>
    </table>

    <script>
        // Données initiales
        const data = [
            { mois: 1, annee: 2025, nb: 9, lecture: 10 },
            { mois: 2, annee: 2025, nb: 9, lecture: 20 },
            { mois: 3, annee: 2025, nb: 18, lecture: 30 },
            { mois: 4, annee: 2025, nb: 2, lecture: 40 },
            { mois: 5, annee: 2025, nb: 1, lecture: 50 },
            { mois: 6, annee: 2025, nb: 9, lecture: 30 },
            { mois: 7, annee: 2025, nb: 13, lecture: 10 },
            { mois: 8, annee: 2025, nb: 15, lecture: 40 },
            { mois: 9, annee: 2025, nb: 4, lecture: 40 },
            { mois: 10, annee: 2025, nb: 16, lecture: 49 },
            { mois: 11, annee: 2025, nb: 13, lecture: 49 },
            { mois: 12, annee: 2025, nb: 7, lecture: 49 }
        ];

        // Préparation des données pour Chart.js
        const moisLabels = data.map(item => `Mois ${item.mois}`);
        const nbValues = data.map(item => item.nb);
        const lectureValues = data.map(item => item.lecture);

        // Création du tableau HTML
        const tableBody = document.getElementById('data-table-body');
        data.forEach(item => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${item.mois}</td>
                <td>${item.annee}</td>
                <td>${item.nb}</td>
                <td>${item.lecture}%</td>
            `;
            tableBody.appendChild(row);
        });

        // Configuration du graphique
        const ctx = document.getElementById('graphique').getContext('2d');

        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: moisLabels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Nombre de documents',
                        data: nbValues,
                        backgroundColor: 'rgba(54, 162, 235, 0.7)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    },
                    {
                        type: 'line',
                        label: '% Lecture',
                        data: lectureValues,
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: false,
                        pointRadius: 5,
                        pointBackgroundColor: 'rgba(255, 99, 132, 1)'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Valeurs'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Mois'
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                if (context.parsed.y !== null) {
                                    label += context.parsed.y;
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });
    </script>


```

Ce code HTML complet :

1. Utilise Chart.js (chargé depuis CDN) pour créer le graphique
2. Affiche un histogramme avec :
   - Des barres bleues pour le nombre de documents (nb)
   - Une ligne rouge pour le % de lecture
3. Affiche également une table avec les données brutes
4. N'affiche aucun avertissement JavaScript
5. Est responsive et s'adapte à la taille de l'écran
6. Utilise des couleurs distinctes pour chaque série de données

Le graphique montre clairement :
- Les valeurs absolues (nombre de documents) en barres
- Les valeurs relatives (% de lecture) en ligne
- Les deux séries sont alignées sur les mêmes mois

Vous pouvez copier ce code dans un fichier avec l'extension .html et l'ouvrir directement dans un navigateur.
</body></html>");
HTML;


$texte = "```";
$partie_gauche = stristr($chaine, $texte, true);

echo $partie_gauche; // Affiche "Bonjour, "


?>