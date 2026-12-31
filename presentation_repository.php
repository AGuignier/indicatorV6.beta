<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

function presentationAnalysisSchemaReady(): bool
{
    $statement = database()->query("SHOW COLUMNS FROM slides LIKE 'id_analyse'");

    return $statement->fetch() !== false;
}

function presentationAnalysisRequireSchema(): void
{
    if (!presentationAnalysisSchemaReady()) {
        throw new RuntimeException('La migration sql/add_presentation_analyses.sql doit être appliquée pour insérer une analyse.');
    }
}

function presentationAnalysisInsert(
    int $userId,
    int $analysisId,
    ?int $presentationId,
    string $presentationName = '',
    int $partie = 1
): array {
    presentationAnalysisRequireSchema();
    if ($analysisId <= 0) {
        throw new InvalidArgumentException('Analyse invalide.');
    }
    if ($presentationId !== null && $presentationId <= 0) {
        throw new InvalidArgumentException('Présentation invalide.');
    }
    $partie = max(1, $partie);
    $pdo = database();
    $created = false;
    $pdo->beginTransaction();

    try {
        $analysis = analyseFindAnalysis($analysisId, $userId);
        if ($presentationId !== null && $presentationId > 0) {
            $presentation = analyseFindPresentation($presentationId, $userId, true);
            $presentationId = (int) $presentation['id'];
            $presentationName = (string) $presentation['nom'];
        } else {
            $created = true;
            $presentationName = trim($presentationName) !== '' ? trim($presentationName) : (string) $analysis['nom'];
            $nameLength = function_exists('mb_strlen') ? mb_strlen($presentationName) : strlen($presentationName);
            if ($nameLength > 255) {
                throw new InvalidArgumentException('Le nom de la présentation ne peut pas dépasser 255 caractères.');
            }
            $statement = $pdo->prepare('INSERT INTO presentations (nom, date_creation) VALUES (:nom, NOW())');
            $statement->execute(['nom' => $presentationName]);
            $presentationId = (int) $pdo->lastInsertId();
            $statement = $pdo->prepare(
                'INSERT INTO utilisateur_presentation (id_utilisateur, id_presentation)
                 VALUES (:idutilisateur, :idpresentation)'
            );
            $statement->execute(['idutilisateur' => $userId, 'idpresentation' => $presentationId]);
        }

        $statement = $pdo->prepare(
            'SELECT COALESCE(MAX(ordre), 0) + 1 AS next_order
             FROM slides WHERE idpresentation = :idpresentation'
        );
        $statement->execute(['idpresentation' => $presentationId]);
        $order = (int) $statement->fetchColumn();
        $html = analyseSanitizeHtml((string) $analysis['contenu_html']);
        $statement = $pdo->prepare(
            "INSERT INTO slides
             (idpresentation, idgraphe, titre, ordre, partie, commentaire, id_analyse, contenu_html)
             VALUES (:idpresentation, NULL, :titre, :ordre, :partie, '', :id_analyse, :contenu_html)"
        );
        $statement->execute([
            'idpresentation' => $presentationId,
            'titre' => (string) $analysis['nom'],
            'ordre' => $order,
            'partie' => $partie,
            'id_analyse' => $analysisId,
            'contenu_html' => $html,
        ]);
        $slideId = (int) $pdo->lastInsertId();
        $pdo->commit();

        return [
            'presentation_id' => $presentationId,
            'presentation_name' => $presentationName,
            'created' => $created,
            'slide_id' => $slideId,
            'analyse' => [
                'id' => (int) $analysis['id'],
                'nom' => (string) $analysis['nom'],
                'contenu_html' => $html,
            ],
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function presentationAnalysisList(int $userId, int $presentationId): array
{
    presentationAnalysisRequireSchema();
    analyseFindPresentation($presentationId, $userId);
    $statement = database()->prepare(
        'SELECT id, titre, ordre, partie, commentaire, id_analyse, contenu_html
         FROM slides
         WHERE idpresentation = :idpresentation AND id_analyse IS NOT NULL
         ORDER BY partie ASC, ordre ASC, id ASC'
    );
    $statement->execute(['idpresentation' => $presentationId]);
    $slides = [];
    foreach ($statement->fetchAll() as $slide) {
        $html = analyseSanitizeHtml((string) $slide['contenu_html']);
        $slides[] = [
            'id' => (int) $slide['id'],
            'titre' => (string) $slide['titre'],
            'ordre' => (int) $slide['ordre'],
            'partie' => (int) $slide['partie'],
            'commentaire' => (string) $slide['commentaire'],
            'id_analyse' => (int) $slide['id_analyse'],
            'contenu_html' => $html,
            'contenu_texte' => analyseHtmlToText($html),
        ];
    }

    return $slides;
}

function presentationAnalysisDelete(int $userId, int $presentationId, int $slideId): void
{
    presentationAnalysisRequireSchema();
    analyseFindPresentation($presentationId, $userId);
    $statement = database()->prepare(
        'DELETE FROM slides
         WHERE id = :id AND idpresentation = :idpresentation AND id_analyse IS NOT NULL'
    );
    $statement->execute(['id' => $slideId, 'idpresentation' => $presentationId]);
    if ($statement->rowCount() !== 1) {
        throw new AnalyseNotFoundException('Slide d’analyse introuvable.');
    }
}
