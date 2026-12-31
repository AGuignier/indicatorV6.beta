<?php
declare(strict_types=1);

function fluxTimezone(): DateTimeZone
{
    $timezone = getenv('APP_TIMEZONE') ?: 'UTC';

    return new DateTimeZone($timezone);
}

function fluxNow(): DateTimeImmutable
{
    return new DateTimeImmutable('now', fluxTimezone());
}

function fluxNextCollection(array $flux, DateTimeImmutable $after): ?DateTimeImmutable
{
    if (in_array($flux['type'] ?? '', ['manuel', ''], true)) {
        return null;
    }

    $frequency = $flux['frequence'] ?? '';
    $time = (string) ($flux['heure_collecte'] ?? '00:00:00');
    $parts = array_map('intval', explode(':', $time));
    $hour = $parts[0] ?? 0;
    $minute = $parts[1] ?? 0;
    $second = $parts[2] ?? 0;
    $timezone = $after->getTimezone();

    if ($frequency === 'jour') {
        $candidate = $after->setTime($hour, $minute, $second);
        return $candidate > $after ? $candidate : $candidate->modify('+1 day');
    }

    if ($frequency === 'semaine') {
        $targetDay = (int) ($flux['jour_semaine'] ?? 0);
        if ($targetDay < 1 || $targetDay > 7) {
            throw new InvalidArgumentException('Le jour de collecte hebdomadaire est invalide.');
        }
        $days = ($targetDay - (int) $after->format('N') + 7) % 7;
        $candidate = $after->modify("+{$days} days")->setTime($hour, $minute, $second);
        return $candidate > $after ? $candidate : $candidate->modify('+7 days');
    }

    $intervals = ['mois' => 1, '2_mois' => 2, '3_mois' => 3, '4_mois' => 4, '6_mois' => 6, 'annee' => 12];
    if (!isset($intervals[$frequency])) {
        throw new InvalidArgumentException('La fréquence de collecte est invalide.');
    }

    $interval = $intervals[$frequency];
    $day = (int) ($flux['jour_mois'] ?? 0);
    $anchorMonth = (int) ($flux['mois_reference'] ?? $after->format('n'));
    if ($day < 1 || $day > 31 || $anchorMonth < 1 || $anchorMonth > 12) {
        throw new InvalidArgumentException('Le jour ou le mois de collecte est invalide.');
    }

    $cursor = $after->modify('first day of this month')->setTime(0, 0, 0);
    for ($index = 0; $index < 1200; $index++) {
        $year = (int) $cursor->format('Y');
        $month = (int) $cursor->format('n');
        $monthOffset = ($month - $anchorMonth + 12) % 12;
        if ($monthOffset % $interval === 0 && checkdate($month, $day, $year)) {
            $candidate = $cursor->setDate($year, $month, $day)->setTime($hour, $minute, $second);
            if ($candidate > $after) {
                return $candidate->setTimezone($timezone);
            }
        }
        $cursor = $cursor->modify('+1 month');
    }

    throw new InvalidArgumentException('Aucune prochaine collecte ne peut être calculée avec ce jour du mois.');
}

function fluxScheduleDescription(array $flux): string
{
    if (($flux['type'] ?? '') === 'manuel') {
        return 'Ajout manuel des versions';
    }

    $description = fluxFrequencyLabel($flux['frequence'] ?? null);
    $days = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche'];
    $months = [1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril', 5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août', 9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre'];
    if (($flux['frequence'] ?? '') === 'semaine') {
        $description .= ' · ' . ($days[(int) $flux['jour_semaine']] ?? '');
    } elseif (in_array($flux['frequence'] ?? '', ['mois', '2_mois', '3_mois', '4_mois', '6_mois', 'annee'], true)) {
        $description .= ' · jour ' . (int) $flux['jour_mois'];
        if (($flux['frequence'] ?? '') !== 'mois') {
            $description .= ' · référence ' . ($months[(int) $flux['mois_reference']] ?? '');
        }
    }
    $description .= ' · ' . substr((string) $flux['heure_collecte'], 0, 5);

    return $description;
}
