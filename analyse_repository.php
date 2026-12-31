<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_bootstrap.php';
require_once __DIR__ . '/analyse_html.php';

function analyseValidateInput(array $input): array
{
    $name = trim((string) ($input['nom'] ?? ''));
    $question = trim((string) ($input['question'] ?? ''));
    $data = trim((string) ($input['donnees'] ?? ''));
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);

    if ($name === '') {
        throw new InvalidArgumentException('Le nom de l’analyse est requis.');
    }
    if ($nameLength > 255) {
        throw new InvalidArgumentException('Le nom de l’analyse ne peut pas dépasser 255 caractères.');
    }
    if ($question === '') {
        throw new InvalidArgumentException('Décrivez l’analyse souhaité.');
    }
    if ($data === '') {
        throw new InvalidArgumentException('Ajoutez un jeu de données ou récupérez un flux.');
    }
    if (strlen($data) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Le jeu de données dépasse la taille maximale de 5 Mo.');
    }

    return ['nom' => $name, 'question' => $question, 'donnees' => $data];
}

function analyseFindAnalysis(int $id, int $userId): array
{
    $statement = database()->prepare('SELECT * FROM analyses WHERE id = :id AND idutilisateur = :idutilisateur LIMIT 1');
    $statement->execute(['id' => $id, 'idutilisateur' => $userId]);
    $analysis = $statement->fetch();
    if (!$analysis) {
        throw new AnalyseNotFoundException('Analyse introuvable.');
    }

    return $analysis;
}

function analyseListAnalyses(int $userId): array
{
    $statement = database()->prepare(
        'SELECT id, idutilisateur, nom, question, date_creation, date_modification
         FROM analyses WHERE idutilisateur = :idutilisateur
         ORDER BY date_modification DESC, id DESC'
    );
    $statement->execute(['idutilisateur' => $userId]);

    return $statement->fetchAll();
}

function analyseSaveAnalysis(int $userId, ?int $id, array $data): int
{
    $data['contenu_html'] = analyseSanitizeHtml((string) ($data['contenu_html'] ?? ''));
    $data['resultats'] = (string) ($data['resultats'] ?? '');
    $data['requete'] = (string) ($data['requete'] ?? '');
    $pdo = database();

    if ($id !== null) {
        analyseFindAnalysis($id, $userId);
        $statement = $pdo->prepare(
            'UPDATE analyses SET nom = :nom, question = :question, donnees = :donnees,
             requete = :requete, resultats = :resultats, contenu_html = :contenu_html
             WHERE id = :id AND idutilisateur = :idutilisateur'
        );
        $statement->execute([
            'nom' => $data['nom'],
            'question' => $data['question'],
            'donnees' => $data['donnees'],
            'requete' => $data['requete'],
            'resultats' => $data['resultats'],
            'contenu_html' => $data['contenu_html'],
            'id' => $id,
            'idutilisateur' => $userId,
        ]);

        return $id;
    }

    $statement = $pdo->prepare(
        'INSERT INTO analyses
         (idutilisateur, nom, question, donnees, requete, resultats, contenu_html)
         VALUES (:idutilisateur, :nom, :question, :donnees, :requete, :resultats, :contenu_html)'
    );
    $statement->execute([
        'idutilisateur' => $userId,
        'nom' => $data['nom'],
        'question' => $data['question'],
        'donnees' => $data['donnees'],
        'requete' => $data['requete'],
        'resultats' => $data['resultats'],
        'contenu_html' => $data['contenu_html'],
    ]);

    return (int) $pdo->lastInsertId();
}

function analyseDeleteAnalysis(int $id, int $userId): void
{
    $statement = database()->prepare('DELETE FROM analyses WHERE id = :id AND idutilisateur = :idutilisateur');
    $statement->execute(['id' => $id, 'idutilisateur' => $userId]);
    if ($statement->rowCount() !== 1) {
        throw new AnalyseNotFoundException('Analyse introuvable.');
    }
}

function analyseFindPresentation(int $id, int $userId, bool $forUpdate = false): array
{
    $sql = 'SELECT p.* FROM presentations p
            INNER JOIN utilisateur_presentation up ON up.id_presentation = p.id
            WHERE p.id = :id AND up.id_utilisateur = :idutilisateur LIMIT 1'
            . ($forUpdate ? ' FOR UPDATE' : '');
    $statement = database()->prepare($sql);
    $statement->execute(['id' => $id, 'idutilisateur' => $userId]);
    $presentation = $statement->fetch();
    if (!$presentation) {
        throw new AnalyseNotFoundException('Présentation introuvable.');
    }

    return $presentation;
}
