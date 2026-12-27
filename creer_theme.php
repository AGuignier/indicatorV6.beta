<?php
// Initialisation des variables avec des valeurs par défaut
$theme = [
    'id' => '',
    'nom' => '',
    'pg_titre_police' => 'Arial',
    'pg_titre_taille' => '32',
    'pg_titre_couleur' => '#1e3a5f',
    'pg_soustitre_police' => 'Arial',
    'pg_soustitre_taille' => '20',
    'pg_soustitre_couleur' => '#4a5568',
    'pg_fond_couleur' => '#ffffff',
    'pg_fond_image' => '',
    'sl_bandeau_couleur' => '#1e3a5f',
    'sl_centre_couleur' => '#ffffff',
    'sl_titre_police' => 'Arial',
    'sl_titre_taille' => '26',
    'sl_titre_couleur' => '#ffffff',
    'sl_commentaire_police' => 'Arial',
    'sl_commentaire_taille' => '16',
    'sl_commentaire_couleur' => '#2d3748',
    'sl_pied_police' => 'Arial',
    'sl_pied_taille' => '12',
    'sl_pied_couleur' => '#718096'
];


// Si un ID est fourni dans l'URL, on charge les données depuis la base avec mysqli
if (isset($_GET['id']) && !empty($_GET['id'])) {
    try {
        require_once 'db_connect.php';
        
        if (isset($conn) && $conn instanceof mysqli) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("SELECT * FROM themes WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $theme_charge = $result->fetch_assoc();
                
                if ($theme_charge) {
                    $theme = array_merge($theme, $theme_charge);
                }
                $stmt->close();
            }
        }
    } catch (Exception $e) {
        // Optionnel : gérer l'erreur de connexion ou de requête
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Thèmes</title>
    
    <link rel="stylesheet" href="style2.css" />
    
    <style>
        .main-content {
            box-sizing: border-box;
        }
        .theme-container {
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #eef2f5;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .header-actions h1 {
            color: #1e3a5f;
            margin: 0;
            font-size: 1.8rem;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
        }
        
        .back-button, .save-button {
            width: 150px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.2s, opacity 0.2s;
            box-sizing: border-box;
            text-decoration: none;
        }
        
        .back-button {
            background-color: #e2e8f0;
            color: #4a5568;
        }
        .back-button:hover {
            background-color: #cbd5e0;
        }
        
        .save-button {
            background-color: #2196F3;
            color: white;
        }
        .save-button:hover {
            background-color: #0b7dda;
        }

        h2 { color: #2c3e50; font-size: 1.3rem; margin-top: 30px; padding-bottom: 5px; border-bottom: 1px solid #ddd; }
        
        .form-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #4a5568;
            font-size: 0.9rem;
        }
        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e0;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 0.95rem;
        }
        .color-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        input[type="color"] {
            width: 50px;
            height: 40px;
            border: 1px solid #cbd5e0;
            border-radius: 6px;
            cursor: pointer;
            padding: 0;
            background: none;
        }
        .color-value {
            font-family: monospace;
            font-size: 0.9rem;
            color: #718096;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <?php include 'menu.php'; ?>
</div>

<div class="main-content">
    <div class="theme-container">
        
        <div class="header-actions">
            <h1><?php echo !empty($theme['id']) ? 'Modifier' : 'Créer'; ?> un Thème</h1>
            <div class="action-buttons">
                <button type="button" class="back-button" onclick="window.open('mesthemes.php','_self')">
                    <i class="fas fa-arrow-left"></i> Retour
                </button>
                <button type="button" class="save-button" id="submitBtn">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
            </div>
        </div>
        
        <form id="themeForm">
            <input type="hidden" id="themeId" name="id" value="<?php echo htmlspecialchars($theme['id']); ?>">

            <div class="form-group full-width" style="margin-bottom: 25px;">
                <label for="themeName">Nom du thème</label>
                <input type="text" id="themeName" name="nom" value="<?php echo htmlspecialchars($theme['nom']); ?>" placeholder="Ex: Graphiques Corporatifs 2027" required>
            </div>

            <!-- ================= PAGE DE GARDE ================= -->
            <h2>1. Page de Garde</h2>
            
            <fieldset style="border: none; padding: 0; margin: 0;">
                <legend style="font-weight: bold; color: #4a5568; margin-bottom: 10px;">Titre Principal :</legend>
                <div class="form-section">
                    <div class="form-group">
                        <label>Police</label>
                        <select name="pg_titre_police">
                            <option value="Arial" <?php echo $theme['pg_titre_police'] === 'Arial' ? 'selected' : ''; ?>>Arial</option>
                            <option value="Times New Roman" <?php echo $theme['pg_titre_police'] === 'Times New Roman' ? 'selected' : ''; ?>>Times New Roman</option>
                            <option value="Verdana" <?php echo $theme['pg_titre_police'] === 'Verdana' ? 'selected' : ''; ?>>Verdana</option>
                            <option value="Georgia" <?php echo $theme['pg_titre_police'] === 'Georgia' ? 'selected' : ''; ?>>Georgia</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Taille (px)</label>
                        <input type="number" name="pg_titre_taille" value="<?php echo htmlspecialchars($theme['pg_titre_taille']); ?>" min="10" max="100">
                    </div>
                    <div class="form-group">
                        <label>Couleur</label>
                        <div class="color-container">
                            <input type="color" name="pg_titre_couleur" value="<?php echo htmlspecialchars($theme['pg_titre_couleur']); ?>">
                            <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['pg_titre_couleur'])); ?></span>
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset style="border: none; padding: 0; margin: 0; margin-top: 15px;">
                <legend style="font-weight: bold; color: #4a5568; margin-bottom: 10px;">Sous-Titre :</legend>
                <div class="form-section">
                    <div class="form-group">
                        <label>Police</label>
                        <select name="pg_soustitre_police">
                            <option value="Arial" <?php echo $theme['pg_soustitre_police'] === 'Arial' ? 'selected' : ''; ?>>Arial</option>
                            <option value="Times New Roman" <?php echo $theme['pg_soustitre_police'] === 'Times New Roman' ? 'selected' : ''; ?>>Times New Roman</option>
                            <option value="Verdana" <?php echo $theme['pg_soustitre_police'] === 'Verdana' ? 'selected' : ''; ?>>Verdana</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Taille (px)</label>
                        <input type="number" name="pg_soustitre_taille" value="<?php echo htmlspecialchars($theme['pg_soustitre_taille']); ?>" min="10" max="80">
                    </div>
                    <div class="form-group">
                        <label>Couleur</label>
                        <div class="color-container">
                            <input type="color" name="pg_soustitre_couleur" value="<?php echo htmlspecialchars($theme['pg_soustitre_couleur']); ?>">
                            <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['pg_soustitre_couleur'])); ?></span>
                        </div>
                    </div>
                </div>
            </fieldset>

            <div class="form-section" style="margin-top: 15px;">
                <div class="form-group">
                    <label>Couleur du fond de la page</label>
                    <div class="color-container">
                        <input type="color" name="pg_fond_couleur" value="<?php echo htmlspecialchars($theme['pg_fond_couleur']); ?>">
                        <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['pg_fond_couleur'])); ?></span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Image de fond serveur</label>
                    <select name="pg_fond_image">
                        <option value="" <?php echo $theme['pg_fond_image'] === '' ? 'selected' : ''; ?>>Aucune image</option>
                        <option value="uploads/themes/fond_bleu.jpg" <?php echo $theme['pg_fond_image'] === 'uploads/themes/fond_bleu.jpg' ? 'selected' : ''; ?>>Fond bleu</option>
                        <option value="uploads/themes/fond_moderne.jpg" <?php echo $theme['pg_fond_image'] === 'uploads/themes/fond_moderne.jpg' ? 'selected' : ''; ?>>Fond moderne</option>
                        <option value="uploads/themes/fond_sombre.jpg" <?php echo $theme['pg_fond_image'] === 'uploads/themes/fond_sombre.jpg' ? 'selected' : ''; ?>>Fond sombre</option>
                    </select>
                </div>
            </div>

            <h2>2. Contenu des Slides</h2>
            
            <div class="form-section">
                <div class="form-group">
                    <label>Couleur du bandeau supérieur</label>
                    <div class="color-container">
                        <input type="color" name="sl_bandeau_couleur" value="<?php echo htmlspecialchars($theme['sl_bandeau_couleur']); ?>">
                        <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['sl_bandeau_couleur'])); ?></span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Couleur de la partie centrale</label>
                    <div class="color-container">
                        <input type="color" name="sl_centre_couleur" value="<?php echo htmlspecialchars($theme['sl_centre_couleur']); ?>">
                        <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['sl_centre_couleur'])); ?></span>
                    </div>
                </div>
            </div>

            <fieldset style="border: none; padding: 0; margin: 0; margin-top: 15px;">
                <legend style="font-weight: bold; color: #4a5568; margin-bottom: 10px;">Titre des Slides :</legend>
                <div class="form-section">
                    <div class="form-group">
                        <label>Police</label>
                        <select name="sl_titre_police">
                            <option value="Arial" <?php echo $theme['sl_titre_police'] === 'Arial' ? 'selected' : ''; ?>>Arial</option>
                            <option value="Times New Roman" <?php echo $theme['sl_titre_police'] === 'Times New Roman' ? 'selected' : ''; ?>>Times New Roman</option>
                            <option value="Verdana" <?php echo $theme['sl_titre_police'] === 'Verdana' ? 'selected' : ''; ?>>Verdana</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Taille (px)</label>
                        <input type="number" name="sl_titre_taille" value="<?php echo htmlspecialchars($theme['sl_titre_taille']); ?>" min="10" max="80">
                    </div>
                    <div class="form-group">
                        <label>Couleur</label>
                        <div class="color-container">
                            <input type="color" name="sl_titre_couleur" value="<?php echo htmlspecialchars($theme['sl_titre_couleur']); ?>">
                            <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['sl_titre_couleur'])); ?></span>
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset style="border: none; padding: 0; margin: 0; margin-top: 15px;">
                <legend style="font-weight: bold; color: #4a5568; margin-bottom: 10px;">Commentaires / Corps :</legend>
                <div class="form-section">
                    <div class="form-group">
                        <label>Police</label>
                        <select name="sl_commentaire_police">
                            <option value="Arial" <?php echo $theme['sl_commentaire_police'] === 'Arial' ? 'selected' : ''; ?>>Arial</option>
                            <option value="Times New Roman" <?php echo $theme['sl_commentaire_police'] === 'Times New Roman' ? 'selected' : ''; ?>>Times New Roman</option>
                            <option value="Verdana" <?php echo $theme['sl_commentaire_police'] === 'Verdana' ? 'selected' : ''; ?>>Verdana</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Taille (px)</label>
                        <input type="number" name="sl_commentaire_taille" value="<?php echo htmlspecialchars($theme['sl_commentaire_taille']); ?>" min="8" max="50">
                    </div>
                    <div class="form-group">
                        <label>Couleur</label>
                        <div class="color-container">
                            <input type="color" name="sl_commentaire_couleur" value="<?php echo htmlspecialchars($theme['sl_commentaire_couleur']); ?>">
                            <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['sl_commentaire_couleur'])); ?></span>
                        </div>
                    </div>
                </div>
            </fieldset>

            <fieldset style="border: none; padding: 0; margin: 0; margin-top: 15px;">
                <legend style="font-weight: bold; color: #4a5568; margin-bottom: 10px;">Pied de page :</legend>
                <div class="form-section">
                    <div class="form-group">
                        <label>Police</label>
                        <select name="sl_pied_police">
                            <option value="Arial" <?php echo $theme['sl_pied_police'] === 'Arial' ? 'selected' : ''; ?>>Arial</option>
                            <option value="Times New Roman" <?php echo $theme['sl_pied_police'] === 'Times New Roman' ? 'selected' : ''; ?>>Times New Roman</option>
                            <option value="Verdana" <?php echo $theme['sl_pied_police'] === 'Verdana' ? 'selected' : ''; ?>>Verdana</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Taille (px)</label>
                        <input type="number" name="sl_pied_taille" value="<?php echo htmlspecialchars($theme['sl_pied_taille']); ?>" min="6" max="30">
                    </div>
                    <div class="form-group">
                        <label>Couleur</label>
                        <div class="color-container">
                            <input type="color" name="sl_pied_couleur" value="<?php echo htmlspecialchars($theme['sl_pied_couleur']); ?>">
                            <span class="color-value"><?php echo strtoupper(htmlspecialchars($theme['sl_pied_couleur'])); ?></span>
                        </div>
                    </div>
                </div>
            </fieldset>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('input[type="color"]').forEach(input => {
    input.addEventListener('input', function() {
        this.nextElementSibling.textContent = this.value.toUpperCase();
    });
});

document.getElementById('submitBtn').addEventListener('click', function() {
    const formElement = document.getElementById('themeForm');
    
    if (!formElement.reportValidity()) {
        return;
    }
    
    const formData = new FormData(formElement);
    const data = {};
    
    formData.forEach((value, key) => {
        data[key] = value;
    });

    fetch('save_theme.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(async response => {
        const text = await response.text();
        try {
            const jsonData = JSON.parse(text);
            if (jsonData.success) {
                alert('Thème enregistré avec succès !');
                window.location.href = 'mesthemes.php';
            } else {
                alert('Erreur serveur : ' + jsonData.error);
            }
        } catch(err) {
            alert("Erreur système critique :\n" + text.substring(0, 300));
        }
    })
    .catch(error => {
        console.error(error);
        alert("Erreur réseau : Impossible de joindre save_theme.php");
    });
});
</script>

</body>
</html>
