<?php
// export_presentation.php

// 1. Activer l'affichage des erreurs pour le développement
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Active le tampon de sortie pour éviter toute corruption de fichier binaire
ob_start();

// 2. Chargement des dépendances via Composer et connexion à la base
require_once 'vendor/autoload.php';
require_once 'db_connect.php';
require_once 'analyse_repository.php';

use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\IOFactory;
use PhpOffice\PhpPresentation\Style\Alignment;
use PhpOffice\PhpPresentation\Style\Color as StyleColor;
use PhpOffice\PhpPresentation\Slide\Background\Color as BackgroundColor;
use PhpOffice\PhpPresentation\Style\Fill;
use PhpOffice\PhpPresentation\Shape\AutoShape;
use PhpOffice\PhpPresentation\Style\Outline;

// 3. Vérification du paramètre ID de la présentation
if (empty($_GET['presentationId']) && empty($_GET['id'])) {
    ob_end_clean(); // Nettoie le tampon si on doit s'arrêter
    die("ID de présentation manquant.");
}

$presentationId = intval($_GET['presentationId'] ?? $_GET['id'] ?? 0);

// Format d'export : pptx (défaut) ou pdf
$format = strtolower($_GET['format'] ?? 'pptx');
if (!in_array($format, ['pptx', 'pdf'])) {
    $format = 'pptx';
}

$presentationQuery = $conn->prepare("SELECT nom FROM presentations WHERE id = ?");
$presentationQuery->bind_param("i", $presentationId);
$presentationQuery->execute();
$presentationData = $presentationQuery->get_result()->fetch_assoc();
$presentationQuery->close();
if (!$presentationData) {
    ob_end_clean();
    http_response_code(404);
    die("Présentation introuvable.");
}
$presentationName = (string)$presentationData['nom'];

$hasAnalysisColumn = $conn->query("SHOW COLUMNS FROM slides LIKE 'id_analyse'")->num_rows > 0;
$hasAnalysisSlides = false;
if ($hasAnalysisColumn) {
    $analysisQuery = $conn->prepare("SELECT id FROM slides WHERE idpresentation = ? AND id_analyse IS NOT NULL LIMIT 1");
    $analysisQuery->bind_param("i", $presentationId);
    $analysisQuery->execute();
    $hasAnalysisSlides = $analysisQuery->get_result()->num_rows > 0;
    $analysisQuery->close();
}
if ($hasAnalysisSlides) {
    $userId = analyseCurrentUserId();
    if ($userId <= 0) {
        ob_end_clean();
        http_response_code(401);
        die("Authentification requise.");
    }
    try {
        analyseFindPresentation($presentationId, $userId);
    } catch (AnalyseNotFoundException $error) {
        ob_end_clean();
        http_response_code(404);
        die("Présentation introuvable.");
    }
}

// 4. Récupération des informations de style du THÈME ID = 1
$themeQuery = $conn->query("SELECT * FROM themes WHERE id = 1");
if (!$themeQuery || $themeQuery->num_rows === 0) {
    ob_end_clean();
    die("Erreur : Le thème ID = 1 est introuvable en base de données.");
}
$theme = $themeQuery->fetch_assoc();

$policeName        = !empty($theme['police_theme']) ? $theme['police_theme'] : 'Arial';
$titreTaille       = !empty($theme['taille_titre']) ? intval($theme['taille_titre']) : 32;
$titreCouleur      = !empty($theme['couleur_titre']) ? 'FF' . ltrim($theme['couleur_titre'], '#') : 'FFFFFFFF';
$bandeauCouleur    = !empty($theme['couleur_bandeausup']) ? 'FF' . ltrim($theme['couleur_bandeausup'], '#') : 'FF1E3A5F';
$fondPgCouleur  = !empty($theme['couleur_fondSlide']) ? 'FF' . ltrim($theme['couleur_fondSlide'], '#') : 'FFB297F2';
$commentaireTaille = !empty($theme['taille_commentaire']) ? intval($theme['taille_commentaire']) : 14;
$pdpageTaille      = !empty($theme['taille_pdpage']) ? intval($theme['taille_pdpage']) : 10;

// 5. Initialisation du document PowerPoint
$objPHPPresentation = new PhpPresentation();
$objPHPPresentation->removeSlideByIndex(0);

// 6. Récupération ordonnée des structures
$partsQuery = $conn->prepare("SELECT * FROM page_garde WHERE id_presentation = ? ORDER BY partie ASC");
$partsQuery->bind_param("i", $presentationId);
$partsQuery->execute();
$partsResult = $partsQuery->get_result();
$parts = [];
while ($partData = $partsResult->fetch_assoc()) {
    $partData['synthetic'] = false;
    $parts[(int)$partData['partie']] = $partData;
}
$partsQuery->close();

$partSlidesQuery = $conn->prepare("SELECT DISTINCT partie FROM slides WHERE idpresentation = ? ORDER BY partie ASC");
$partSlidesQuery->bind_param("i", $presentationId);
$partSlidesQuery->execute();
$partSlidesResult = $partSlidesQuery->get_result();
while ($partRow = $partSlidesResult->fetch_assoc()) {
    $partNumber = (int)$partRow['partie'];
    if (!isset($parts[$partNumber])) {
        $parts[$partNumber] = [
            'partie' => $partNumber,
            'titre' => $presentationName,
            'sous_titre' => '',
            'auteur' => '',
            'date' => null,
            'image_url' => null,
            'synthetic' => true,
        ];
    }
}
$partSlidesQuery->close();
ksort($parts);

$pageCount = 1;

// Définition de la fonction compagnon
function addFooter($slide, $titrePartie, $numeroPage, $police, $taille) {
    // Pied de page gauche (Titre de la partie)
    $footerLeft = $slide->createRichTextShape()
        ->setHeight(30)
        ->setWidth(500)
        ->setOffsetX(30)
        ->setOffsetY(670); // Placé à 20px du bas (720 - 20 - 30)
    $footerLeft->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    $runLeft = $footerLeft->createTextRun($titrePartie);
    $runLeft->getFont()->setName($police)->setSize($taille)
    ;

    // Pied de page droit (Numéro de page)
    $footerRight = $slide->createRichTextShape()
        ->setHeight(30)
        ->setWidth(200)
        ->setOffsetX(730) // Ajusté pour s'aligner proprement à droite sur une largeur de 960
        ->setOffsetY(670); // Placé à 20px du bas (720 - 20 - 30)
    $footerRight->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    $runRight = $footerRight->createTextRun((string)$numeroPage);
    $runRight->getFont()->setName($police)->setSize($taille);
}

foreach ($parts as $partData) {
    $currentPart = intval($partData['partie']);

    if (empty($partData['synthetic'])) {
    // Page de garde de la partie
    $slideGarde = $objPHPPresentation->createSlide();
    // Application d'un fond bleu clair uni (Solid Fill) sur la page de garde
    // 1. Création d'un rectangle de la taille de la slide (960x720 pixels pour le format standard)
    // Fond de couleur unie (ici rouge)
    $oBkgColor = new BackgroundColor();
    $oBkgColor->setColor(new StyleColor($fondPgCouleur));
// ou : $oBkgColor->setColor(new StyleColor('FF5733'));
    $slideGarde->setBackground($oBkgColor);
    
    $txTitre = $slideGarde->createRichTextShape()->setHeight(100)->setWidth(800)->setOffsetX(75)->setOffsetY(180);
    $txTitre->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $textRunTitre = $txTitre->createTextRun($partData['titre']);
    $textRunTitre->getFont()->setName($policeName)->setSize($titreTaille)->setBold(true)->setColor(new StyleColor($titreCouleur)); 
    

    $txSousTitre = $slideGarde->createRichTextShape()->setHeight(80)->setWidth(800)->setOffsetX(75)->setOffsetY(290);
    $txSousTitre->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $textRunSub = $txSousTitre->createTextRun($partData['sous_titre']);
    $textRunSub->getFont()->setName($policeName)->setSize($titreTaille - 8)->setColor(new StyleColor($titreCouleur))//
    ;

    $auteurDateText = "Rédigé par : " . $partData['auteur'];
    if (!empty($partData['date'])) {
        $auteurDateText .= " — Le " . date('d/m/Y', strtotime($partData['date']));
    }
    
    $txMeta = $slideGarde->createRichTextShape()->setHeight(50)->setWidth(800)->setOffsetX(75)->setOffsetY(400);
    $txMeta->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $textRunMeta = $txMeta->createTextRun($auteurDateText);
    $textRunMeta->getFont()->setName($policeName)->setSize(14)->setColor(new StyleColor($titreCouleur));


    addFooter($slideGarde, $partData['titre'], $pageCount++, $policeName, $pdpageTaille);
    }

    // Récupération des slides associées
    $slidesQuery = $conn->prepare("
        SELECT s.*, g.lien_imagegraph, s.commentaire 
        FROM slides s
        LEFT JOIN graphes g ON s.idgraphe = g.id
        WHERE s.idpresentation = ? AND s.partie = ?
        ORDER BY s.ordre ASC
    ");
    $slidesQuery->bind_param("ii", $presentationId, $currentPart);
    $slidesQuery->execute();
    $slidesResult = $slidesQuery->get_result();

    while ($slideData = $slidesResult->fetch_assoc()) {
        $currentSlide = $objPHPPresentation->createSlide();
     
// --- Page d'accueil (gardez la couleur du titre dans une variable) ---
$couleurTitreAccueil = new StyleColor('FFFFFF'); // ex. blanc

//bandeau
$rect = new AutoShape();
$rectWidth  = 920;
$rectHeight = 50;



$rect->setType(AutoShape::TYPE_RECTANGLE)
     ->setWidthAndHeight($rectWidth, $rectHeight)
     ->setOffsetX (20)
     ->setOffsetY(10);
 

// fond du bandeau
$rect->getOutline()->setWidth(0); // pas de bordure
$rect->getFill()
     ->setFillType(Fill::FILL_SOLID)
     ->setStartColor(new StyleColor($fondPgCouleur));

$currentSlide->addShape($rect);

//Titre
$txSlideTitre = $currentSlide->createRichTextShape()
    ->setHeight(50)
    ->setWidth(800)
    ->setOffsetX(30)
    ->setOffsetY(10);

        // Fond de couleur (le "background" de la zone de titre)
$txSlideTitre->setFill(new Fill([
    'type'  => Fill::FILL_SOLID,
    'color' => new StyleColor('FF1F4E79'), // ex. bleu foncé
]));

$txSlideTitre->getActiveParagraph()->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_LEFT);

$textRunSlideTitre = $txSlideTitre->createTextRun($slideData['titre']);
$textRunSlideTitre->getFont()
    ->setName($policeName)
    ->setSize(24)
    ->setBold(true)
    ->setColor($couleurTitreAccueil); 

if ($hasAnalysisColumn && !empty($slideData['id_analyse'])) {
            $analysisHtml = trim((string)($slideData['contenu_html'] ?? ''));
            $analysisHtml = $analysisHtml !== '' ? analyseSanitizeHtml($analysisHtml) : '<p>Analyse sans contenu.</p>';
            $analysisText = trim(analyseHtmlToText($analysisHtml));
            if (trim((string)($slideData['commentaire'] ?? '')) !== '') {
                $analysisText .= "\nCommentaires : " . (string)$slideData['commentaire'];
            }
            $txAnalyse = $currentSlide->createRichTextShape()
                ->setHeight(350)
                ->setWidth(890)
                ->setOffsetX(30)
                ->setOffsetY(100);
            $txAnalyse->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $analysisLines = $analysisText !== '' ? explode("\n", $analysisText) : ['Analyse sans contenu.'];
            foreach ($analysisLines as $index => $line) {
                $paragraph = $index === 0 ? $txAnalyse->getActiveParagraph() : $txAnalyse->createParagraph();
                $paragraph->createTextRun($line)->getFont()->setName($policeName)->setSize($commentaireTaille);
            }
            addFooter($currentSlide, $partData['titre'], $pageCount++, $policeName, $pdpageTaille);
            continue;
        }

//image du graphique
        if (!empty($slideData['lien_imagegraph']) && file_exists($slideData['lien_imagegraph'])) {
            $imageGraphe = $currentSlide->createDrawingShape();
            $imageGraphe->setName('Graphique ' . $slideData['id'])
                ->setPath($slideData['lien_imagegraph'])
                ->setHeight(350)->setOffsetX(175)->setOffsetY(100);
        } else {
            $txMissing = $currentSlide->createRichTextShape()->setHeight(50)->setWidth(500)->setOffsetX(225)->setOffsetY(200);
            $txMissing->getActiveParagraph()->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $txMissing->createTextRun("[ Graphique non disponible ou chemin incorrect ]")->getFont()->setName($policeName)
            //->setColor(new Color('FFFF0000'))
            ;
        }
// commentaire

// 1) Le cadre arrondi (arrière-plan)

$boxComm = new AutoShape();
$boxComm->setType(AutoShape::TYPE_ROUNDED_RECTANGLE)
    ->setOffsetX(30)
    ->setOffsetY(485)
    ->setWidthAndHeight(890, 145);

// fond très léger + bordure grise (adaptez les couleurs)
$boxComm->getFill()
    ->setFillType(Fill::FILL_SOLID)
    ->setStartColor(new StyleColor('FFF2F2F2'));
$boxComm->getOutline()
    ->setWidth(1)
    ->setFill(new Fill([
        'type'  => Fill::FILL_SOLID,
        'color' => new StyleColor('FF999999'),
    ]));

$currentSlide->addShape($boxComm);

        // 2) Le texte par-dessus (mêmes coordonnées, avec marges internes)
$txComm = $currentSlide->createRichTextShape()
    ->setHeight(145)
    ->setWidth(890)
    ->setOffsetX(30)
    ->setOffsetY(485);

// petites marges internes pour ne pas coller au bord du cadre
$txComm->setInsetLeft(15)->setInsetRight(15)
       ->setInsetTop(10)->setInsetBottom(5);

$txComm->getActiveParagraph()->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_LEFT);

// 3) Le label "Commentaires :" en gras, puis le texte
$textRunLabel = $txComm->createTextRun('Commentaires : ');
$textRunLabel->getFont()
    ->setName($policeName)
    ->setSize($commentaireTaille)
    ->setBold(true)
    ->setColor(new StyleColor('FF1F4E79')); // ex. même couleur que vos titres

$textRunComm = $txComm->createTextRun($slideData['commentaire']);
$textRunComm->getFont()
    ->setName($policeName)
    ->setSize($commentaireTaille);


//pied de pahe
        addFooter($currentSlide, $partData['titre'], $pageCount++, $policeName, $pdpageTaille);
    }

    $slidesQuery->close();
}

$conn->close();

// ==========================================
// EXPORT PPTX (fichier temporaire) puis PDF si demandé
// ==========================================
$fileName = "presentation_" . $presentationId . "_" . date('Ymd_His') . ".pptx";

if (ob_get_length()) {
    ob_end_clean();
}

// 1) Écriture du PPTX dans un fichier temporaire (indispensable pour la conversion PDF)
$tmpDir  = sys_get_temp_dir();
$pptxPath = $tmpDir . DIRECTORY_SEPARATOR . $fileName;

$oWriter = IOFactory::createWriter($objPHPPresentation, 'PowerPoint2007');
$oWriter->save($pptxPath);

/**
 * Conversion PPTX -> PDF
 * Essai 1 : LibreOffice (headless). Essai 2 : PowerPoint via COM (Windows).
 */
function convertPptxToPdf($pptxPath, $pdfPath) {
    $outDir = dirname($pdfPath);
    // Profil dédié pour éviter l'échec sous le compte Apache
    $profileDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lo_profile';
    if (!is_dir($profileDir)) {
        mkdir($profileDir, 0777, true);
    }
    $profileUri = 'file:///' . str_replace('\\', '/', $profileDir);

    $sofficeCandidates = [
        'C:\\Program Files\\LibreOffice\\program\\soffice.com',
        'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.com',
        'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
        'soffice',
    ];

    foreach ($sofficeCandidates as $soffice) {
        if ($soffice !== 'soffice' && !file_exists($soffice)) {
            continue;
        }
        $cmd = '"' . $soffice . '" --headless -env:UserInstallation=' . $profileUri
             . ' --convert-to pdf --outdir "' . $outDir . '" "' . $pptxPath . '" 2>&1';

        $output = shell_exec($cmd);

        // Journal de diagnostic dans un fichier temporaire
        file_put_contents(sys_get_temp_dir() . '/lo_debug.log',
            date('H:i:s') . " CMD: $cmd\nSORTIE: " . ($output ?? '(vide)') . "\n\n", FILE_APPEND);

        if (file_exists($pdfPath)) {
            return true;
        }
        // petit délai : soffice.exe peut rendre la main avant la fin
        usleep(2000000); // 2 s
        clearstatcache();
        if (file_exists($pdfPath)) {
            return true;
        }
    }
   
    return false;
}

// 2) Envoi du fichier au navigateur
if ($format === 'pdf') {
    $pdfName = preg_replace('/\.pptx$/', '.pdf', $fileName);
    $pdfPath = $tmpDir . DIRECTORY_SEPARATOR . $pdfName;

    if (!convertPptxToPdf($pptxPath, $pdfPath)) {
        http_response_code(500);
        die("Conversion PDF impossible : installez LibreOffice (gratuit) ou PowerPoint sur le serveur. chemin : ".$pptxPath);
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment;filename="' . $pdfName . '"');
    header('Content-Length: ' . filesize($pdfPath));
    header('Cache-Control: max-age=0');
    readfile($pdfPath);
    unlink($pdfPath);
    unlink($pptxPath);
    exit;
}

// Format PPTX (défaut)
header('Content-Type: application/vnd.openxmlformats-officedocument.presentationml.presentation');
header('Content-Disposition: attachment;filename="' . $fileName . '"');
header('Content-Length: ' . filesize($pptxPath));
header('Cache-Control: max-age=0');
readfile($pptxPath);
unlink($pptxPath);
exit;