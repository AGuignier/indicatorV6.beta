<?php
require 'vendor/autoload.php';

use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\IOFactory;

echo "Génération du PPT en cours...<br>";

// 🎯 Création du PowerPoint
$ppt = new PhpPresentation();

// 📄 Récupérer la slide active
$slide = $ppt->getActiveSlide();

// ✏️ Ajouter un texte simple
$shape = $slide->createRichTextShape()
    ->setHeight(300)
    ->setWidth(700)
    ->setOffsetX(50)
    ->setOffsetY(100);

$shape->createTextRun("Hello 👋 ceci est mon premier PowerPoint généré en PHP !");

// 💾 Chemin de sortie
$filePath = __DIR__ . "/test/mon_premier_ppt.pptx";

// 📦 Sauvegarde
$writer = IOFactory::createWriter($ppt, 'PowerPoint2007');
$writer->save($filePath);

echo "PPT créé avec succès 🎉<br>";
echo "Fichier enregistré ici : test/mon_premier_ppt.pptx";
?>